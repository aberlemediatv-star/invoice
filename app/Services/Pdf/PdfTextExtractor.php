<?php

namespace App\Services\Pdf;

use Smalot\PdfParser\Parser;
use Throwable;

class PdfTextExtractor
{
    public function extractText(string $pdfBinary): string
    {
        try {
            $parser = new Parser;
            $pdf = $parser->parseContent($pdfBinary);

            return $pdf->getText();
        } catch (Throwable) {
            return '';
        }
    }
}
