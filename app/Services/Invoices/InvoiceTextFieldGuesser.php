<?php

namespace App\Services\Invoices;

use Carbon\CarbonImmutable;

/**
 * Heuristic extraction of invoice fields from plain text (PDF text layer or pasted OCR).
 * Results should always be reviewed by a human.
 */
class InvoiceTextFieldGuesser
{
    private const COMPANY_SUFFIXES = '(?:GmbH|mbH|AG|SE|KG|OHG|e\.?\s*K\.?|UG|Ltd\.?|LLC|Inc\.?|Corp\.?|Co\.?\s*KG|S\.?A\.?|S\.?L\.?|B\.?V\.?|N\.?V\.?|S\.?r\.?l\.?|Pty|PLC|Sdn\.?\s*Bhd|Pte\.?\s*Ltd|A\.?S\.?|ApS|AB|Oy|Sp\.\s*z\s*o\.?\s*o\.?|d\.?\s*o\.?\s*o\.?|k\.?\s*s\.?)';
    private const SUPPORTED_CURRENCY_CODES = [
        'AED', 'ARS', 'AUD', 'BGN', 'BHD', 'BRL', 'CAD', 'CHF', 'CLP', 'CNY',
        'COP', 'CZK', 'DKK', 'EGP', 'EUR', 'GBP', 'GEL', 'HKD', 'HUF', 'IDR',
        'ILS', 'INR', 'ISK', 'JPY', 'KES', 'KRW', 'KWD', 'KZT', 'MAD', 'MXN',
        'MYR', 'NGN', 'NOK', 'NZD', 'OMR', 'PEN', 'PHP', 'PKR', 'PLN', 'QAR',
        'RON', 'RUB', 'SAR', 'SEK', 'SGD', 'THB', 'TRY', 'TWD', 'UAH', 'USD',
        'UYU', 'VND', 'ZAR',
    ];

    private const CURRENCY_SYMBOL_MAP = [
        'US$' => 'USD',
        'C$' => 'CAD',
        'A$' => 'AUD',
        'NZ$' => 'NZD',
        'HK$' => 'HKD',
        'S$' => 'SGD',
        'R$' => 'BRL',
        '€' => 'EUR',
        '£' => 'GBP',
        '₹' => 'INR',
        '₩' => 'KRW',
        '₽' => 'RUB',
        '₺' => 'TRY',
        '₫' => 'VND',
        '₴' => 'UAH',
        '₦' => 'NGN',
        '₪' => 'ILS',
        '₱' => 'PHP',
        '฿' => 'THB',
        'CHF' => 'CHF',
        '$' => 'USD',
        '¥' => 'JPY',
    ];

    /**
     * @return array{
     *   supplier_name: ?string,
     *   invoice_number: ?string,
     *   issued_at: ?string,
     *   amount: ?float,
     *   currency_code: ?string
     * }
     */
    public function guess(string $text): array
    {
        $original = trim($text);
        $flat = trim(preg_replace('/[ \t]+/u', ' ', $original) ?? '');
        $out = [
            'supplier_name' => null,
            'invoice_number' => null,
            'issued_at' => null,
            'amount' => null,
            'currency_code' => null,
        ];

        if ($flat === '') {
            return $out;
        }

        $out['invoice_number'] = $this->guessInvoiceNumber($flat);
        $out['issued_at'] = $this->guessIssueDate($flat, $original);
        [$out['amount'], $out['currency_code']] = $this->guessAmountAndCurrency($flat);
        $out['supplier_name'] = $this->guessSupplier($original, $out['invoice_number']);

        return $out;
    }

    private function guessInvoiceNumber(string $text): ?string
    {
        $patterns = [
            '/Rechnung\s+Nr\.?\s*[:\s#]*([A-Z0-9][A-Z0-9\/\-_.]{2,48})/iu',
            '/(?:Rechnungsnr\.?|Rechnungsnummer|Beleg-?Nr\.?|Belegnummer)\s*[:\s#]*([A-Z0-9][A-Z0-9\/\-_.]{2,48})/iu',
            '/(?:Invoice\s*(?:No\.?|Number|Num|#|ID)|Bill\s*(?:No\.?|Number)|Credit\s*Note\s*(?:No\.?|#))\s*[:\s#]*([A-Z0-9][A-Z0-9\/\-_.]{2,48})/iu',
            '/(?:Gutschrift|Stornorechnung|Proforma)\s*(?:Nr\.?|Nummer)?\s*[:\s#]*([A-Z0-9][A-Z0-9\/\-_.]{2,48})/iu',
            '/(?:Document|Dokument|Beleg)\s*(?:Nr\.?|No\.?|Number)?\s*[:\s#]*([A-Z0-9][A-Z0-9\/\-_.]{2,48})/iu',
            '/(?:Vertrag|Vertrags|Contract)\s*(?:Nr\.?|No\.?|Number|Nummer)?\s*[:\s#]*([A-Z0-9][A-Z0-9\/\-_.]{2,48})/iu',
            '/(?:Auftrags?|Order)\s*(?:Nr\.?|No\.?|Number|Nummer)?\s*[:\s#]*([A-Z0-9][A-Z0-9\/\-_.]{2,48})/iu',
            '/\b(?:INV|RE|RN|RG|GS|CN)[-#]([A-Z0-9][A-Z0-9\-_.]{2,40})/iu',
            '/(?:Nr\.|No\.)\s*([A-Z0-9][A-Z0-9\/\-_.]{3,40})/iu',
        ];
        foreach ($patterns as $p) {
            if (preg_match($p, $text, $m)) {
                $num = trim($m[1], " \t\n\r\0\x0B.");

                if (strlen($num) >= 3) {
                    return $num;
                }
            }
        }

        return null;
    }

    private function guessIssueDate(string $flat, string $original): ?string
    {
        $labeled = $this->guessLabeledDate($flat);
        if ($labeled !== null) {
            return $labeled;
        }

        $textMonth = $this->guessDateWithTextMonth($flat);
        if ($textMonth !== null) {
            return $textMonth;
        }

        return $this->guessBestDateFromAll($flat);
    }

    private function guessLabeledDate(string $text): ?string
    {
        $labelPatterns = [
            '/(?:Rechnungsdatum|Belegdatum|Invoice\s*date|Date\s*of\s*invoice|Bill\s*date|Datum\s*der\s*Rechnung|Ausstellungsdatum)[:\s]*(\d{1,2})[.\/](\d{1,2})[.\/](\d{4})/iu',
            '/(?:Rechnungsdatum|Belegdatum|Invoice\s*date|Date\s*of\s*invoice|Bill\s*date|Datum\s*der\s*Rechnung|Ausstellungsdatum)[:\s]*(\d{4})-(\d{2})-(\d{2})/iu',
        ];

        foreach ($labelPatterns as $p) {
            if (preg_match($p, $text, $m)) {
                if (str_contains($p, '(\d{4})-')) {
                    $y = (int) $m[1];
                    $mo = (int) $m[2];
                    $d = (int) $m[3];
                } else {
                    $d = (int) $m[1];
                    $mo = (int) $m[2];
                    $y = (int) $m[3];
                }
                if ($this->isPlausibleYmd($y, $mo, $d)) {
                    try {
                        return CarbonImmutable::createFromDate($y, $mo, $d)->toDateString();
                    } catch (\Throwable) {
                    }
                }
            }
        }

        return null;
    }

    private const MONTHS_DE = [
        'januar' => 1, 'februar' => 2, 'märz' => 3, 'maerz' => 3, 'april' => 4,
        'mai' => 5, 'juni' => 6, 'juli' => 7, 'august' => 8, 'september' => 9,
        'oktober' => 10, 'november' => 11, 'dezember' => 12,
        'jan' => 1, 'feb' => 2, 'mär' => 3, 'mar' => 3, 'apr' => 4,
        'jun' => 6, 'jul' => 7, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'nov' => 11, 'dez' => 12,
    ];

    private const MONTHS_EN = [
        'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4,
        'may' => 5, 'june' => 6, 'july' => 7, 'august' => 8, 'september' => 9,
        'october' => 10, 'november' => 11, 'december' => 12,
        'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4,
        'jun' => 6, 'jul' => 7, 'aug' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12,
    ];

    private function guessDateWithTextMonth(string $text): ?string
    {
        $months = array_merge(self::MONTHS_DE, self::MONTHS_EN);
        $monthNames = implode('|', array_keys($months));

        if (preg_match('/\b(\d{1,2})[\.\s]+('.$monthNames.')[\.\s,]+(\d{4})\b/iu', $text, $m)) {
            $d = (int) $m[1];
            $mo = $months[mb_strtolower($m[2])] ?? null;
            $y = (int) $m[3];
            if ($mo && $this->isPlausibleYmd($y, $mo, $d)) {
                try {
                    return CarbonImmutable::createFromDate($y, $mo, $d)->toDateString();
                } catch (\Throwable) {
                }
            }
        }

        if (preg_match('/\b('.$monthNames.')\s+(\d{1,2}),?\s+(\d{4})\b/iu', $text, $m)) {
            $mo = $months[mb_strtolower($m[1])] ?? null;
            $d = (int) $m[2];
            $y = (int) $m[3];
            if ($mo && $this->isPlausibleYmd($y, $mo, $d)) {
                try {
                    return CarbonImmutable::createFromDate($y, $mo, $d)->toDateString();
                } catch (\Throwable) {
                }
            }
        }

        return null;
    }

    private function guessBestDateFromAll(string $text): ?string
    {
        $candidates = [];

        if (preg_match_all('/\b(\d{1,2})[.\/](\d{1,2})[.\/](\d{4})\b/', $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $d = (int) $m[1];
                $mo = (int) $m[2];
                $y = (int) $m[3];
                if ($this->isPlausibleYmd($y, $mo, $d)) {
                    try {
                        $candidates[] = CarbonImmutable::createFromDate($y, $mo, $d)->toDateString();
                    } catch (\Throwable) {
                    }
                }
            }
        }

        if (preg_match_all('/\b(\d{4})-(\d{2})-(\d{2})\b/', $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $y = (int) $m[1];
                $mo = (int) $m[2];
                $d = (int) $m[3];
                if ($this->isPlausibleYmd($y, $mo, $d)) {
                    try {
                        $candidates[] = CarbonImmutable::createFromDate($y, $mo, $d)->toDateString();
                    } catch (\Throwable) {
                    }
                }
            }
        }

        if ($candidates === []) {
            return null;
        }

        $now = CarbonImmutable::now();
        usort($candidates, function (string $a, string $b) use ($now): int {
            return abs(CarbonImmutable::parse($a)->diffInDays($now)) <=> abs(CarbonImmutable::parse($b)->diffInDays($now));
        });

        return $candidates[0];
    }

    private function isPlausibleYmd(int $y, int $m, int $d): bool
    {
        if ($y < 2000 || $y > (int) date('Y') + 1) {
            return false;
        }

        return checkdate($m, $d, $y);
    }

    /**
     * @return array{0: ?float, 1: ?string}
     */
    private function guessAmountAndCurrency(string $text): array
    {
        $currency = $this->guessCurrencyCode($text);

        $amount = $this->guessLabeledAmount($text, $currency);
        if ($amount !== null) {
            return [$amount, $currency];
        }

        $amount = $this->guessSymbolPrefixedAmount($text, $currency);
        if ($amount !== null) {
            return [$amount, $currency];
        }

        $amount = $this->guessFallbackAmount($text, $currency);

        return [$amount, $currency];
    }

    private function guessCurrencyCode(string $text): ?string
    {
        $currRe = $this->currencyCodeRegex();
        $amountRe = $this->amountRegex();
        if (preg_match('/\b('.$currRe.')\b\s*-?\s*(?:US\$|C\$|A\$|NZ\$|HK\$|S\$|R\$|€|\$|£|¥|₹|₩|₽|₺|₫|₴|₦|₪|₱|฿)?\s*'.$amountRe.'/iu', $text, $m)) {
            return strtoupper($m[1]);
        }
        if (preg_match('/(?:US\$|C\$|A\$|NZ\$|HK\$|S\$|R\$|€|\$|£|¥|₹|₩|₽|₺|₫|₴|₦|₪|₱|฿)\s*-?\s*'.$amountRe.'\s*\b('.$currRe.')\b/iu', $text, $m)) {
            return strtoupper($m[1]);
        }

        if (preg_match('/\b('.$currRe.')\b/i', $text, $m)) {
            return strtoupper($m[1]);
        }

        foreach (self::CURRENCY_SYMBOL_MAP as $sym => $code) {
            if (mb_strpos($text, $sym) !== false) {
                if ($sym === '¥' && preg_match('/\b(CNY|RMB|YUAN)\b/i', $text)) {
                    return 'CNY';
                }

                return $code;
            }
        }

        return null;
    }

    /**
     * Matches monetary amounts in both DE (1.234,56) and US (1,234.56) formats.
     * Order: DE thousands first (greedy), then US thousands, then simple decimal.
     */
    private function amountRegex(): string
    {
        return '(?:\d{1,3}(?:[.,\'\s]\d{3})+(?:[.,]\d{1,4})?|\d+(?:[.,]\d{1,4})?)';
    }

    private function currencyCodeRegex(): string
    {
        return implode('|', self::SUPPORTED_CURRENCY_CODES);
    }

    private function guessLabeledAmount(string $text, ?string &$currency): ?float
    {
        $tiers = [
            [
                'Bruttobetrag', 'Gesamtbetrag', 'Endbetrag', 'Rechnungsbetrag',
                'Zahlbetrag', 'Zu\s*zahlen',
                'Total\s*amount', 'Amount\s*due', 'Balance\s*due', 'Grand\s*total',
                'Total\s*incl\.?\s*(?:VAT|tax|MwSt)', 'Total\s*TTC',
                'Kaufpreis', 'Verkaufspreis', 'Purchase\s*price',
            ],
            [
                'Brutto', 'Gesamt', 'Summe', 'Preis', 'Price', 'Betrag',
            ],
            [
                '(?<!Sub)Total',
            ],
        ];

        $amountRe = $this->amountRegex();
        $currRe = '(?:'.$this->currencyCodeRegex().')';
        $symRe = '(?:US\$|C\$|A\$|NZ\$|HK\$|S\$|R\$|€|\$|£|¥|₹|₩|₽|₺|₫|₴|₦|₪|₱|฿)';

        foreach ($tiers as $labels) {
            $labelGroup = implode('|', $labels);

            $p = '/(?:'.$labelGroup.')[^\d\n]{0,40}(?:(?<code_pre>'.$currRe.')\s*)?(?:(?<sym_pre>'.$symRe.')\s*)?(?<amount>'.$amountRe.')\s*(?:(?<sym_post>'.$symRe.')\s*)?(?<code_post>'.$currRe.')?/iu';
            if (preg_match($p, $text, $m)) {
                $val = $this->parseAmount($m['amount']);
                if ($val !== null) {
                    if ($currency === null) {
                        $currency = ! empty($m['code_post']) ? strtoupper($m['code_post']) : null;
                        $currency ??= ! empty($m['code_pre']) ? strtoupper($m['code_pre']) : null;
                        $currency ??= ! empty($m['sym_post']) ? (self::CURRENCY_SYMBOL_MAP[$m['sym_post']] ?? null) : null;
                        $currency ??= ! empty($m['sym_pre']) ? (self::CURRENCY_SYMBOL_MAP[$m['sym_pre']] ?? null) : null;
                    }

                    return $val;
                }
            }
        }

        return null;
    }

    private function guessSymbolPrefixedAmount(string $text, ?string &$currency): ?float
    {
        $amountRe = $this->amountRegex();
        $symRe = '(US\$|C\$|A\$|NZ\$|HK\$|S\$|R\$|€|\$|£|¥|₹|₩|₽|₺|₫|₴|₦|₪|₱|฿)';

        if (preg_match('/'.$symRe.'\s*-?\s*(?<amount>'.$amountRe.')/u', $text, $m)) {
            $currency ??= self::CURRENCY_SYMBOL_MAP[$m[1]] ?? null;

            return $this->parseAmount($m['amount']);
        }

        if (preg_match('/(?<amount>'.$amountRe.')\s*'.$symRe.'/u', $text, $m)) {
            $currency ??= self::CURRENCY_SYMBOL_MAP[$m[2]] ?? null;

            return $this->parseAmount($m['amount']);
        }

        return null;
    }

    private function guessFallbackAmount(string $text, ?string &$currency): ?float
    {
        $amountRe = $this->amountRegex();
        $currRe = '(?:'.$this->currencyCodeRegex().')';

        if (preg_match_all('/\b(?<code>'.$currRe.')\b\s*(?<amount>'.$amountRe.')/iu', $text, $all, PREG_SET_ORDER)) {
            $best = null;
            $bestVal = 0.0;
            foreach ($all as $row) {
                $v = $this->parseAmount($row['amount']);
                if ($v !== null && $v > $bestVal) {
                    $bestVal = $v;
                    $best = [$v, strtoupper($row['code'])];
                }
            }
            if ($best !== null) {
                $currency ??= $best[1];

                return $best[0];
            }
        }

        if (preg_match_all('/(?<amount>'.$amountRe.')\s*\b(?<code>'.$currRe.')\b/iu', $text, $all, PREG_SET_ORDER)) {
            $best = null;
            $bestVal = 0.0;
            foreach ($all as $row) {
                $v = $this->parseAmount($row['amount']);
                if ($v !== null && $v > $bestVal) {
                    $bestVal = $v;
                    $best = [$v, strtoupper($row['code'])];
                }
            }
            if ($best !== null) {
                $currency ??= $best[1];

                return $best[0];
            }
        }

        return null;
    }

    private function parseAmount(string $raw): ?float
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        $normalized = str_replace(["\xc2\xa0", ' '], '', $raw);
        $normalized = str_replace("'", '', $normalized);

        $lastComma = strrpos($normalized, ',');
        $lastDot = strrpos($normalized, '.');

        if ($lastComma !== false && $lastDot !== false) {
            if ($lastComma > $lastDot) {
                $normalized = str_replace('.', '', $normalized);
                $normalized = str_replace(',', '.', $normalized);
            } else {
                $normalized = str_replace(',', '', $normalized);
            }
        } elseif ($lastComma !== false) {
            $parts = explode(',', $normalized);
            $tail = end($parts);
            if ($tail !== false && strlen($tail) >= 1 && strlen($tail) <= 4) {
                $normalized = str_replace(',', '.', $normalized);
            } else {
                $normalized = str_replace(',', '', $normalized);
            }
        } elseif ($lastDot !== false) {
            $parts = explode('.', $normalized);
            $tail = end($parts);
            if ($tail === false || strlen($tail) > 4) {
                $normalized = str_replace('.', '', $normalized);
            }
        }

        if (! is_numeric($normalized)) {
            return null;
        }

        return round((float) $normalized, 4);
    }

    private function guessSupplier(string $original, ?string $invoiceNumber): ?string
    {
        $lines = preg_split('/\r\n|\r|\n/u', $original) ?: [];

        $suffixPattern = '/'.self::COMPANY_SUFFIXES.'/iu';
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || mb_strlen($line) > 120 || mb_strlen($line) < 3) {
                continue;
            }
            if ($this->isGarbageLine($line)) {
                continue;
            }
            if (preg_match($suffixPattern, $line)) {
                $cleaned = preg_replace('/[,|·•–—]?\s*(www\..+|https?:\/\/.+|Tel\.?.+|Fax.+|E-?Mail.+)$/iu', '', $line);

                return trim($cleaned ?? $line);
            }
        }

        $skipPatterns = [
            '/^(Rechnung|Invoice|Datum|Date|Seite|Page|www\.|http|Steuer|Tax|USt|VAT|IBAN|BIC|Konto|Bank|Zahlbar|Payment|Liefer|Ship|Bestell|Order|Pos\.?\s|Menge|Qty|Beschreibung|Zwischensumme|Subtotal|Powered\s+by|Created\s+(?:with|by)|Generated\s+(?:by|with)|TCPDF|mPDF|wkhtmltopdf|DomPDF|Adobe|Microsoft)/iu',
            '/^\d+[\s.,]/',
            '/^[\s\d.,€$£¥%]+$/',
            '/^\(www\./i',
            '/^[§$]\s*\d/',
        ];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || mb_strlen($line) > 120 || mb_strlen($line) < 3) {
                continue;
            }
            if ($this->isGarbageLine($line)) {
                continue;
            }
            if ($invoiceNumber !== null && str_contains($line, $invoiceNumber)) {
                continue;
            }

            $skip = false;
            foreach ($skipPatterns as $sp) {
                if (preg_match($sp, $line)) {
                    $skip = true;

                    break;
                }
            }
            if ($skip) {
                continue;
            }

            return $line;
        }

        return null;
    }

    /**
     * Detect OCR garbage lines that contain too many non-alphanumeric characters,
     * stray single characters, or are otherwise not meaningful text.
     */
    private function isGarbageLine(string $line): bool
    {
        $alphaNum = preg_replace('/[^a-zA-Z0-9äöüÄÖÜßéèêàáâùûîïôñçþðæø]/u', '', $line) ?? '';
        $totalLen = mb_strlen(preg_replace('/\s+/u', '', $line) ?? '');
        if ($totalLen > 0 && $totalLen >= 4 && mb_strlen($alphaNum) / $totalLen < 0.4) {
            return true;
        }

        $words = preg_split('/\s+/', trim($line));
        if ($words === false) {
            return false;
        }
        $singleCharCount = 0;
        foreach ($words as $w) {
            if (mb_strlen($w) <= 1 && ! is_numeric($w)) {
                $singleCharCount++;
            }
        }
        if (count($words) >= 3 && $singleCharCount / count($words) > 0.5) {
            return true;
        }

        return false;
    }
}
