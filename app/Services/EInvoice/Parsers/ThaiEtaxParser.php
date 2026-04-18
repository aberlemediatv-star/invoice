<?php

namespace App\Services\EInvoice\Parsers;

use App\Enums\EInvoiceFormat;
use App\Services\EInvoice\EInvoiceAnalysisResult;
use DOMDocument;
use DOMXPath;
use Throwable;

/**
 * Thai e-Tax Invoice (ETDA) — PDF/A-3 + embedded XML extraction pipeline placeholder.
 */
class ThaiEtaxParser
{
    public function parsePdf(string $pdfBinary): ?array
    {
        return null;
    }

    public function parseXml(string $xmlBinary): ?EInvoiceAnalysisResult
    {
        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $old = libxml_use_internal_errors(true);
            $ok = $dom->loadXML($xmlBinary, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_NOCDATA);
            libxml_clear_errors();
            libxml_use_internal_errors($old);

            if (! $ok || ! $dom->documentElement) {
                return null;
            }

            $rootName = strtolower($dom->documentElement->localName ?? '');
            $rootNs = strtolower($dom->documentElement->namespaceURI ?? '');
            $looksThai = str_contains($rootNs, 'etda')
                || str_contains($rootNs, 'rd.go.th')
                || str_contains($rootNs, 'efiling')
                || str_contains($rootName, 'taxinvoice');
            if (! $looksThai) {
                return null;
            }

            $xp = new DOMXPath($dom);
            $invoiceNo = $this->firstText($xp, [
                "//*[local-name()='TaxInvoiceNumber']",
                "//*[local-name()='InvoiceNumber']",
                "//*[local-name()='DocumentNumber']",
                "//*[local-name()='ID']",
            ]);
            $issueDate = $this->normalizeDate($this->firstText($xp, [
                "//*[local-name()='IssueDate']",
                "//*[local-name()='TaxInvoiceDate']",
                "//*[local-name()='CreateDate']",
                "//*[local-name()='Date']",
            ]));
            $sellerName = $this->firstText($xp, [
                "//*[local-name()='SellerName']",
                "//*[local-name()='SellerCompanyName']",
                "//*[local-name()='SupplierName']",
                "//*[local-name()='Name']",
            ]);

            $amount = $this->toFloat($this->firstText($xp, [
                "//*[local-name()='GrandTotalAmount']",
                "//*[local-name()='TotalAmount']",
                "//*[local-name()='AmountDue']",
            ]));
            $currency = $this->firstText($xp, [
                "//*[local-name()='DocumentCurrencyCode']",
                "//*[local-name()='CurrencyCode']",
                "//*[local-name()='Currency']",
            ]) ?? 'THB';

            if ($invoiceNo === null && $issueDate === null && $sellerName === null && $amount === null) {
                return null;
            }

            return new EInvoiceAnalysisResult(
                recognized: true,
                format: EInvoiceFormat::ThaiEtax,
                invoiceNumber: $invoiceNo,
                issueDate: $issueDate,
                currency: $currency,
                amount: $amount,
                sellerName: $sellerName,
            );
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  list<string>  $queries
     */
    private function firstText(DOMXPath $xp, array $queries): ?string
    {
        foreach ($queries as $q) {
            $nodes = $xp->query($q);
            if (! $nodes || $nodes->length === 0) {
                continue;
            }
            $v = trim((string) $nodes->item(0)?->textContent);
            if ($v !== '') {
                return $v;
            }
        }

        return null;
    }

    private function normalizeDate(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $v = trim($value);
        if ($v === '') {
            return null;
        }
        if (preg_match('/^\d{8}$/', $v) === 1) {
            return substr($v, 0, 4).'-'.substr($v, 4, 2).'-'.substr($v, 6, 2);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $v) === 1) {
            return substr($v, 0, 10);
        }

        return null;
    }

    private function toFloat(?string $value): ?float
    {
        if ($value === null) {
            return null;
        }
        $v = trim($value);
        if ($v === '') {
            return null;
        }
        $v = str_replace(["\xc2\xa0", ' '], '', $v);
        if (preg_match('/^\d{1,3}(\.\d{3})*(,\d+)?$/', $v) === 1) {
            $v = str_replace('.', '', $v);
            $v = str_replace(',', '.', $v);
        } else {
            $v = str_replace(',', '.', $v);
        }

        return is_numeric($v) ? (float) $v : null;
    }
}
