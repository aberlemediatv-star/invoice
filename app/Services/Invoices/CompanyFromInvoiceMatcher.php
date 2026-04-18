<?php

namespace App\Services\Invoices;

use App\Models\Company;
use Illuminate\Support\Collection;

/**
 * Matches invoice PDF text against known company names (substring, normalized).
 * Favours the longest company name that appears in the document to reduce false positives from short tokens.
 */
class CompanyFromInvoiceMatcher
{
    /**
     * @param  Collection<int, Company>  $companies
     */
    public function matchCompany(?string $invoiceText, Collection $companies): ?Company
    {
        if ($invoiceText === null || $invoiceText === '' || $companies->isEmpty()) {
            return null;
        }

        $haystack = $this->normalize($invoiceText);
        $best = null;
        $bestScore = 0;

        foreach ($companies as $company) {
            $needle = $this->normalize($company->name);
            if (mb_strlen($needle) < 4) {
                continue;
            }

            if (str_contains($haystack, $needle)) {
                $score = mb_strlen($needle);
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best = $company;
                }
            }
        }

        return $best;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower($value, 'UTF-8');
        $value = preg_replace('/[\s\x{00A0}\x{200B}]+/u', ' ', $value) ?? $value;

        return trim($value);
    }
}
