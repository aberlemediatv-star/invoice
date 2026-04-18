<?php

namespace App\Services\Pdf;

use Illuminate\Support\Facades\Process;
use Smalot\PdfParser\Parser;
use Throwable;

/**
 * Extract page ranges from a PDF using the qpdf CLI (common on Linux/macOS servers).
 */
class PdfPageSplitService
{
    public function qpdfBinary(): string
    {
        return (string) (config('services.pdf.qpdf_bin') ?: 'qpdf');
    }

    public function qpdfAvailable(): bool
    {
        try {
            $r = Process::timeout(5)->run([$this->qpdfBinary(), '--version']);

            return $r->successful();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Count pages via Smalot (no external binary required).
     */
    public function pageCount(string $pdfBinary): int
    {
        if ($pdfBinary === '') {
            return 0;
        }

        try {
            $parser = new Parser;
            $pdf = $parser->parseContent($pdfBinary);
            $pages = $pdf->getPages();

            return max(1, count($pages));
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * Extract inclusive page range (1-based) into a new PDF blob.
     */
    public function extractRange(string $pdfBinary, int $fromPage, int $toPage): ?string
    {
        if (! $this->qpdfAvailable() || $pdfBinary === '' || $fromPage < 1 || $toPage < $fromPage) {
            return null;
        }

        $tmpDir = sys_get_temp_dir().'/pdf_split_'.bin2hex(random_bytes(6));
        @mkdir($tmpDir, 0700, true);
        $in = $tmpDir.'/in.pdf';
        $out = $tmpDir.'/out.pdf';

        try {
            file_put_contents($in, $pdfBinary);

            $result = Process::timeout(120)->run([
                $this->qpdfBinary(),
                '--empty',
                '--pages',
                $in,
                $fromPage.'-'.$toPage,
                '--',
                $out,
            ]);

            if (! $result->successful() || ! is_readable($out)) {
                return null;
            }

            $blob = file_get_contents($out);

            return is_string($blob) && $blob !== '' ? $blob : null;
        } catch (Throwable) {
            return null;
        } finally {
            $this->removeDir($tmpDir);
        }
    }

    /**
     * Parse "1-2,4,5-7" into [[1,2],[4,4],[5,7]].
     *
     * @return list<array{0: int, 1: int}>
     */
    public function parseRanges(string $spec): array
    {
        $spec = trim($spec);
        if ($spec === '') {
            return [];
        }

        $out = [];
        foreach (explode(',', $spec) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            if (str_contains($part, '-')) {
                [$a, $b] = array_map('intval', explode('-', $part, 2));
                if ($a >= 1 && $b >= $a) {
                    $out[] = [$a, $b];
                }
            } else {
                $n = (int) $part;
                if ($n >= 1) {
                    $out[] = [$n, $n];
                }
            }
        }

        return $out;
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
            $p = $dir.'/'.$f;
            if (is_file($p)) {
                @unlink($p);
            }
        }
        @rmdir($dir);
    }
}
