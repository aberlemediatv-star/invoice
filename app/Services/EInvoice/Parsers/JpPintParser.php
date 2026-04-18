<?php

namespace App\Services\EInvoice\Parsers;

use App\Enums\EInvoiceFormat;
use App\Services\EInvoice\EInvoiceAnalysisResult;
use DOMDocument;
use DOMXPath;
use Throwable;

class JpPintParser
{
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

            $root = $dom->documentElement;
            $rootName = strtolower($root->localName ?? '');
            $rootNs = strtolower($root->namespaceURI ?? '');
            if ($rootName !== 'invoice' || ! str_contains($rootNs, 'ubl')) {
                return null;
            }

            $xp = new DOMXPath($dom);
            $customizationId = strtolower($this->firstText($xp, [
                "//*[local-name()='CustomizationID']",
            ]) ?? '');
            $profileId = strtolower($this->firstText($xp, [
                "//*[local-name()='ProfileID']",
            ]) ?? '');
            $looksJpPint = (str_contains($customizationId, 'pint') && str_contains($customizationId, 'jp'))
                || str_contains($customizationId, 'jp-pint')
                || (str_contains($profileId, 'pint') && str_contains($profileId, 'jp'))
                || str_contains($profileId, 'jp-pint');
            if (! $looksJpPint) {
                return null;
            }

            $invoiceNumber = $this->firstText($xp, [
                "//*[local-name()='Invoice']/*[local-name()='ID']",
            ]);
            $issueDate = $this->normalizeDate($this->firstText($xp, [
                "//*[local-name()='Invoice']/*[local-name()='IssueDate']",
            ]));
            [$currency, $amount] = $this->amountAndCurrency($xp, [
                "//*[local-name()='LegalMonetaryTotal']/*[local-name()='PayableAmount']",
                "//*[local-name()='LegalMonetaryTotal']/*[local-name()='TaxInclusiveAmount']",
            ]);
            $sellerName = $this->firstText($xp, [
                "//*[local-name()='AccountingSupplierParty']//*[local-name()='PartyName']/*[local-name()='Name']",
                "//*[local-name()='AccountingSupplierParty']//*[local-name()='RegistrationName']",
            ]);

            return new EInvoiceAnalysisResult(
                recognized: true,
                format: EInvoiceFormat::JpPint,
                invoiceNumber: $invoiceNumber,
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

    /**
     * @param  list<string>  $queries
     * @return array{0: ?string, 1: ?float}
     */
    private function amountAndCurrency(DOMXPath $xp, array $queries): array
    {
        foreach ($queries as $q) {
            $nodes = $xp->query($q);
            if (! $nodes || $nodes->length === 0) {
                continue;
            }
            $n = $nodes->item(0);
            if (! $n) {
                continue;
            }
            $amount = $this->toFloat(trim((string) $n->textContent));
            $currency = null;
            if ($n->attributes) {
                foreach (['currencyID', 'currencyid', 'currency', 'CurrencyCode'] as $attr) {
                    $a = $n->attributes->getNamedItem($attr);
                    if ($a && trim($a->nodeValue) !== '') {
                        $currency = trim($a->nodeValue);
                        break;
                    }
                }
            }
            if ($amount !== null || $currency !== null) {
                return [$currency, $amount];
            }
        }

        return [null, null];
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
