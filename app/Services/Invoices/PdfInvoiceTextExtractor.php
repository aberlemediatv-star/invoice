<?php

namespace App\Services\Invoices;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Smalot\PdfParser\Parser;
use Throwable;

class PdfInvoiceTextExtractor
{
    private const JUNK_PATTERNS = [
        '/^Powered\s+by\s+TCPDF\b.*/i',
        '/^Created\s+(?:with|by)\s+(?:TCPDF|FPDF|mPDF|wkhtmltopdf|DomPDF|Prince|iText|PDFlib|ReportLab|WeasyPrint|Chromium|Puppeteer)\b.*/i',
        '/^\(www\.tcpdf\.org\)$/i',
        '/^www\.tcpdf\.org$/i',
        '/^Generated\s+(?:by|with)\s+.{0,60}$/i',
        '/^This\s+document\s+was\s+created\s+with\b.*/i',
        '/^PDF-XChange\b.*/i',
        '/^Adobe\s+(?:Acrobat|InDesign|Illustrator)\b.*/i',
        '/^Microsoft\s+(?:Print\s+to\s+PDF|Word)\b.*/i',
        '/^Page\s+\d+\s*(?:of|\/|von)\s*\d+$/i',
        '/^Seite\s+\d+\s*(?:of|\/|von)\s*\d+$/i',
    ];

    /**
     * Extract text from PDF: tries the embedded text layer first, falls back to Tesseract OCR.
     *
     * @param  string  $pdfBinary  Raw PDF bytes
     * @param  bool  $forceOcr  Skip text-layer and go straight to OCR
     * @param  int|null  $maxOcrPages  Cap pages for OCR (e.g. 1 for first page only); null uses config
     */
    public function extractText(string $pdfBinary, bool $forceOcr = false, ?int $maxOcrPages = null): ?string
    {
        if ($pdfBinary === '') {
            return null;
        }

        if (! $forceOcr) {
            $text = $this->extractFromTextLayer($pdfBinary);
            if ($text !== null && $this->looksUseful($text)) {
                return $text;
            }
        }

        if ($this->ocrAvailable()) {
            $ocrText = $this->extractWithOcr($pdfBinary, $maxOcrPages);
            if ($ocrText !== null) {
                return $ocrText;
            }
        }

        return null;
    }

    /**
     * Fast path used in upload flows: parse only embedded PDF text layer, never OCR.
     */
    public function extractTextLayerOnly(string $pdfBinary): ?string
    {
        if ($pdfBinary === '') {
            return null;
        }

        $text = $this->extractFromTextLayer($pdfBinary);
        if ($text !== null && $this->looksUseful($text)) {
            return $text;
        }

        return null;
    }

    /**
     * Is Tesseract OCR installed and enabled?
     */
    public function ocrAvailable(): bool
    {
        if (config('services.ocr.enabled') === false) {
            return false;
        }

        $bin = $this->tesseractBinary();

        try {
            $result = Process::timeout(5)->run([$bin, '--version']);

            return $result->successful();
        } catch (Throwable) {
            return false;
        }
    }

    private function extractFromTextLayer(string $pdfBinary): ?string
    {
        try {
            $parser = new Parser;
            $pdf = $parser->parseContent($pdfBinary);
            $text = $pdf->getText();
            $text = is_string($text) ? trim($text) : '';

            return $text !== '' ? $this->cleanText($text) : null;
        } catch (Throwable $e) {
            Log::notice('PDF text-layer extraction failed', ['message' => $e->getMessage()]);

            return null;
        }
    }

    private function looksUseful(string $text): bool
    {
        $words = preg_split('/\s+/u', $text);

        return is_array($words) && count($words) >= 5;
    }

    private function extractWithOcr(string $pdfBinary, ?int $maxOcrPages = null): ?string
    {
        $tmpDir = sys_get_temp_dir().'/ocr_'.bin2hex(random_bytes(8));
        @mkdir($tmpDir, 0700, true);
        $pdfPath = $tmpDir.'/input.pdf';

        try {
            file_put_contents($pdfPath, $pdfBinary);

            $images = $this->pdfToImages($pdfPath, $tmpDir, $maxOcrPages);
            if ($images === []) {
                Log::notice('OCR: pdftoppm produced no images');

                return null;
            }

            $langs = $this->ocrLanguages();
            $allText = [];

            foreach ($images as $imgPath) {
                $preprocessed = $this->preprocessImage($imgPath);
                $ocrText = $this->ocrImageBest($preprocessed ?? $imgPath, $langs);
                if ($ocrText !== null && $ocrText !== '') {
                    $allText[] = $ocrText;
                }
            }

            if ($allText === []) {
                return null;
            }

            $combined = implode("\n\n", $allText);
            $cleaned = $this->cleanText($combined);

            return $cleaned !== null ? $this->cleanOcrNoise($cleaned) : null;
        } catch (Throwable $e) {
            Log::warning('OCR failed', ['message' => $e->getMessage()]);

            return null;
        } finally {
            $this->removeDir($tmpDir);
        }
    }

    /**
     * @return list<string>
     */
    private function pdfToImages(string $pdfPath, string $outDir, ?int $maxPagesOverride = null): array
    {
        $pdftoppm = $this->pdftoppmBinary();
        $configured = (int) (config('services.ocr.max_pages') ?: 5);
        $maxPages = $maxPagesOverride !== null ? max(1, $maxPagesOverride) : max(1, $configured);
        $dpi = (int) (config('services.ocr.dpi') ?: 300);

        $result = Process::timeout(120)->run([
            $pdftoppm,
            '-gray',
            '-r', (string) $dpi,
            '-f', '1',
            '-l', (string) $maxPages,
            $pdfPath,
            $outDir.'/page',
        ]);

        if (! $result->successful()) {
            Log::notice('pdftoppm failed', ['stderr' => $result->errorOutput()]);

            return [];
        }

        $images = array_merge(
            glob($outDir.'/page-*.pgm') ?: [],
            glob($outDir.'/page-*.png') ?: [],
        );
        sort($images);

        return $images;
    }

    /**
     * Run Python Pillow preprocessing (grayscale → contrast → sharpen → binarize → denoise).
     * Returns the preprocessed image path, or null if the script is unavailable.
     */
    private function preprocessImage(string $imagePath): ?string
    {
        $script = base_path('scripts/ocr-preprocess.py');
        if (! file_exists($script)) {
            return null;
        }

        $outPath = $imagePath.'.prep.png';
        $result = Process::timeout(30)->run(['python3', $script, $imagePath, $outPath]);

        if ($result->successful() && file_exists($outPath)) {
            return $outPath;
        }

        Log::notice('OCR preprocess failed', ['stderr' => $result->errorOutput()]);

        return null;
    }

    /**
     * Run Tesseract with one or two page-segmentation modes and keep the richer result.
     * PSM 6 = uniform block; PSM 3 = fully automatic — scans often benefit from trying both.
     */
    private function ocrImageBest(string $imagePath, string $langs): ?string
    {
        $modes = (bool) (config('services.ocr.dual_psm') ?? true) ? ['6', '3'] : ['6'];
        $best = null;
        $bestScore = -1;

        foreach ($modes as $psm) {
            $text = $this->ocrImageWithPsm($imagePath, $langs, $psm);
            if ($text === null || $text === '') {
                continue;
            }
            $score = $this->ocrTextScore($text);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $text;
            }
        }

        return $best;
    }

    private function ocrTextScore(string $text): int
    {
        $trim = trim($text);
        if ($trim === '') {
            return 0;
        }
        $words = preg_split('/\s+/u', $trim) ?: [];
        $wc = count(array_filter($words, static fn (string $w): bool => $w !== ''));
        $letters = strlen(preg_replace('/[^a-zA-ZäöüÄÖÜßàáâãåæçèéêëìíîïñòóôõøùúûýÿ]/u', '', $trim) ?: '');

        return $wc * 15 + min($letters, 8000);
    }

    private function ocrImageWithPsm(string $imagePath, string $langs, string $psm): ?string
    {
        $bin = $this->tesseractBinary();
        $outBase = $imagePath.'_psm'.$psm;

        $result = Process::timeout(60)->run([
            $bin,
            $imagePath,
            $outBase,
            '-l', $langs,
            '--oem', '3',
            '--psm', $psm,
        ]);

        if (! $result->successful()) {
            Log::notice('Tesseract failed', ['psm' => $psm, 'stderr' => $result->errorOutput()]);

            return null;
        }

        $txtFile = $outBase.'.txt';
        if (! file_exists($txtFile)) {
            return null;
        }

        $text = trim(file_get_contents($txtFile) ?: '');
        @unlink($txtFile);

        return $text !== '' ? $text : null;
    }

    private function ocrLanguages(): string
    {
        $langs = config('services.ocr.languages');
        if (is_string($langs) && $langs !== '') {
            return $langs;
        }

        return 'deu+eng';
    }

    private function tesseractBinary(): string
    {
        return config('services.ocr.tesseract_bin') ?: 'tesseract';
    }

    private function pdftoppmBinary(): string
    {
        return config('services.ocr.pdftoppm_bin') ?: 'pdftoppm';
    }

    private function cleanText(string $text): ?string
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $cleaned = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                $cleaned[] = '';

                continue;
            }

            $isJunk = false;
            foreach (self::JUNK_PATTERNS as $pattern) {
                if (preg_match($pattern, $trimmed)) {
                    $isJunk = true;

                    break;
                }
            }

            if (! $isJunk) {
                $cleaned[] = $trimmed;
            }
        }

        $result = trim(implode("\n", $cleaned));
        $result = preg_replace('/\n{3,}/', "\n\n", $result) ?? $result;

        return $result !== '' ? $result : null;
    }

    /**
     * Remove OCR noise: stray single characters, pipes, excessive punctuation,
     * and other artifacts typical of low-quality scans.
     */
    private function cleanOcrNoise(string $text): ?string
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $cleaned = [];

        foreach ($lines as $line) {
            $t = trim($line);
            if ($t === '') {
                $cleaned[] = '';

                continue;
            }

            $t = preg_replace('/(?<!\S)[|lI!¦\[\]{}]{1,3}(?!\S)/', '', $t) ?? $t;

            $t = preg_replace('/\s{2,}/', ' ', trim($t)) ?? $t;

            $stripped = preg_replace('/[\s\p{P}\p{S}]/u', '', $t) ?? '';
            if (mb_strlen($stripped) < 2) {
                continue;
            }

            $alphaNum = preg_replace('/[^a-zA-Z0-9äöüÄÖÜß]/u', '', $t) ?? '';
            $totalLen = mb_strlen(trim($t));
            if ($totalLen > 0 && mb_strlen($alphaNum) / $totalLen < 0.3) {
                continue;
            }

            $cleaned[] = trim($t);
        }

        $result = trim(implode("\n", $cleaned));
        $result = preg_replace('/\n{3,}/', "\n\n", $result) ?? $result;

        return $result !== '' ? $result : null;
    }

    private function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            $path = $dir.'/'.$f;
            is_dir($path) ? $this->removeDir($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
