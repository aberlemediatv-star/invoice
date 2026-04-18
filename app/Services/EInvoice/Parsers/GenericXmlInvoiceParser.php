<?php

namespace App\Services\EInvoice\Parsers;

use App\Enums\EInvoiceFormat;
use App\Services\EInvoice\EInvoiceAnalysisResult;
use DOMDocument;
use DOMXPath;
use Throwable;

/**
 * Best-effort XML parser for common global invoice standards.
 *
 * Supports explicit mappings for:
 * - UBL / Peppol BIS Billing
 * - UN/CEFACT CII (incl. Factur-X / ZUGFeRD XML payloads)
 * - Italy FatturaPA
 * - Mexico CFDI
 *
 * Falls back to generic field extraction for vendor-specific XML.
 */
class GenericXmlInvoiceParser
{
    /**
     * @var array<string, string>
     */
    private const CURRENCY_SYMBOL_MAP = [
        '€' => 'EUR',
        '$' => 'USD',
        '£' => 'GBP',
        '¥' => 'JPY',
        '￥' => 'JPY',
        '฿' => 'THB',
        '₹' => 'INR',
        '₽' => 'RUB',
        '₺' => 'TRY',
        '₩' => 'KRW',
    ];

    public function parse(string $xmlBinary): ?EInvoiceAnalysisResult
    {
        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $dom->preserveWhiteSpace = false;
            $dom->formatOutput = false;

            $old = libxml_use_internal_errors(true);
            $ok = $dom->loadXML($xmlBinary, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_NOCDATA);
            libxml_clear_errors();
            libxml_use_internal_errors($old);

            if (! $ok || ! $dom->documentElement) {
                return null;
            }

            $xp = new DOMXPath($dom);
            $root = $dom->documentElement;
            $rootName = strtolower($root->localName ?? '');
            $rootNs = strtolower($root->namespaceURI ?? '');

            if ($rootName === 'invoice' && str_contains($rootNs, 'ubl')) {
                return $this->parseUbl($xp);
            }

            if ($rootName === 'crossindustryinvoice') {
                return $this->parseCii($xp);
            }

            if ($rootName === 'fatturaelettronica') {
                return $this->parseFatturaPa($xp);
            }

            if ($rootName === 'comprobante' && str_contains($rootNs, 'sat.gob.mx')) {
                return $this->parseCfdi($xp);
            }

            return $this->parseGeneric($xp);
        } catch (Throwable) {
            return null;
        }
    }

    private function parseUbl(DOMXPath $xp): EInvoiceAnalysisResult
    {
        $invoiceNumber = $this->firstText($xp, [
            "//*[local-name()='Invoice']/*[local-name()='ID']",
            "//*[local-name()='CustomizationID']",
        ]);
        $issueDate = $this->normalizeDate($this->firstText($xp, [
            "//*[local-name()='Invoice']/*[local-name()='IssueDate']",
        ]));
        $sellerName = $this->firstText($xp, [
            "//*[local-name()='AccountingSupplierParty']//*[local-name()='PartyName']/*[local-name()='Name']",
            "//*[local-name()='AccountingSupplierParty']//*[local-name()='RegistrationName']",
            "//*[local-name()='SupplierParty']//*[local-name()='PartyName']/*[local-name()='Name']",
        ]);
        [$currency, $amount] = $this->amountAndCurrency($xp, [
            "//*[local-name()='LegalMonetaryTotal']/*[local-name()='PayableAmount']",
            "//*[local-name()='LegalMonetaryTotal']/*[local-name()='TaxInclusiveAmount']",
            "//*[local-name()='LegalMonetaryTotal']/*[local-name()='LineExtensionAmount']",
        ]);
        $currency = $this->normalizeCurrency($currency)
            ?? $this->normalizeCurrency($this->firstText($xp, [
                "//*[local-name()='DocumentCurrencyCode']",
                "//*[local-name()='InvoiceCurrencyCode']",
                "//*[local-name()='TaxCurrencyCode']",
            ]));

        return new EInvoiceAnalysisResult(
            recognized: true,
            format: EInvoiceFormat::PeppolUbl,
            invoiceNumber: $invoiceNumber,
            issueDate: $issueDate,
            currency: $currency,
            amount: $amount,
            sellerName: $sellerName,
        );
    }

    private function parseCii(DOMXPath $xp): EInvoiceAnalysisResult
    {
        $invoiceNumber = $this->firstText($xp, [
            "//*[local-name()='ExchangedDocument']/*[local-name()='ID']",
        ]);
        $issueDate = $this->normalizeDate($this->firstText($xp, [
            "//*[local-name()='ExchangedDocument']//*[local-name()='DateTimeString']",
            "//*[local-name()='IssueDateTime']//*[local-name()='DateTimeString']",
        ]));
        $sellerName = $this->firstText($xp, [
            "//*[local-name()='SellerTradeParty']/*[local-name()='Name']",
        ]);
        [$currency, $amount] = $this->amountAndCurrency($xp, [
            "//*[local-name()='SpecifiedTradeSettlementHeaderMonetarySummation']/*[local-name()='DuePayableAmount']",
            "//*[local-name()='SpecifiedTradeSettlementHeaderMonetarySummation']/*[local-name()='GrandTotalAmount']",
            "//*[local-name()='SpecifiedTradeSettlementHeaderMonetarySummation']/*[local-name()='TaxBasisTotalAmount']",
        ]);
        $currency = $this->normalizeCurrency($currency)
            ?? $this->normalizeCurrency($this->firstText($xp, [
                "//*[local-name()='InvoiceCurrencyCode']",
                "//*[local-name()='TaxCurrencyCode']",
                "//*[local-name()='DocumentCurrencyCode']",
            ]));

        return new EInvoiceAnalysisResult(
            recognized: true,
            format: EInvoiceFormat::Cii,
            invoiceNumber: $invoiceNumber,
            issueDate: $issueDate,
            currency: $currency,
            amount: $amount,
            sellerName: $sellerName,
        );
    }

    private function parseFatturaPa(DOMXPath $xp): EInvoiceAnalysisResult
    {
        $invoiceNumber = $this->firstText($xp, [
            "//*[local-name()='DatiGeneraliDocumento']/*[local-name()='Numero']",
        ]);
        $issueDate = $this->normalizeDate($this->firstText($xp, [
            "//*[local-name()='DatiGeneraliDocumento']/*[local-name()='Data']",
        ]));
        $currency = $this->normalizeCurrency($this->firstText($xp, [
            "//*[local-name()='DatiGeneraliDocumento']/*[local-name()='Divisa']",
        ]));
        $amount = $this->toFloat($this->firstText($xp, [
            "//*[local-name()='DatiGeneraliDocumento']/*[local-name()='ImportoTotaleDocumento']",
        ]));
        $sellerName = $this->firstText($xp, [
            "//*[local-name()='CedentePrestatore']//*[local-name()='Denominazione']",
            "//*[local-name()='CedentePrestatore']//*[local-name()='Nome']",
        ]);

        return new EInvoiceAnalysisResult(
            recognized: true,
            format: EInvoiceFormat::FatturaPa,
            invoiceNumber: $invoiceNumber,
            issueDate: $issueDate,
            currency: $currency,
            amount: $amount,
            sellerName: $sellerName,
        );
    }

    private function parseCfdi(DOMXPath $xp): EInvoiceAnalysisResult
    {
        $serie = $this->firstAttr($xp, "//*[local-name()='Comprobante']", 'Serie');
        $folio = $this->firstAttr($xp, "//*[local-name()='Comprobante']", 'Folio');
        $invoiceNumber = trim(($serie ?? '').($folio ?? '')) ?: ($folio ?? $serie);
        $issueDate = $this->normalizeDate($this->firstAttr($xp, "//*[local-name()='Comprobante']", 'Fecha'));
        $currency = $this->normalizeCurrency($this->firstAttr($xp, "//*[local-name()='Comprobante']", 'Moneda'));
        $amount = $this->toFloat($this->firstAttr($xp, "//*[local-name()='Comprobante']", 'Total'));
        $sellerName = $this->firstAttr($xp, "//*[local-name()='Emisor']", 'Nombre');

        return new EInvoiceAnalysisResult(
            recognized: true,
            format: EInvoiceFormat::Cfdi,
            invoiceNumber: $invoiceNumber,
            issueDate: $issueDate,
            currency: $currency,
            amount: $amount,
            sellerName: $sellerName,
        );
    }

    private function parseGeneric(DOMXPath $xp): ?EInvoiceAnalysisResult
    {
        $invoiceNumber = $this->firstText($xp, [
            "//*[local-name()='InvoiceNumber']",
            "//*[local-name()='DocumentNumber']",
            "//*[local-name()='ID']",
            "//*[local-name()='Number']",
        ]);
        $issueDate = $this->normalizeDate($this->firstText($xp, [
            "//*[local-name()='IssueDate']",
            "//*[local-name()='InvoiceDate']",
            "//*[local-name()='Date']",
        ]));
        [$currency, $amount] = $this->amountAndCurrency($xp, [
            "//*[local-name()='PayableAmount']",
            "//*[local-name()='GrandTotalAmount']",
            "//*[local-name()='TotalAmount']",
            "//*[local-name()='AmountDue']",
            "//*[local-name()='Total']",
        ]);
        $currency = $this->normalizeCurrency($currency)
            ?? $this->normalizeCurrency($this->firstText($xp, [
                "//*[local-name()='DocumentCurrencyCode']",
                "//*[local-name()='InvoiceCurrencyCode']",
                "//*[local-name()='CurrencyCode']",
                "//*[local-name()='Currency']",
                "//*[local-name()='Moneda']",
            ]));
        $sellerName = $this->firstText($xp, [
            "//*[local-name()='SellerName']",
            "//*[local-name()='SupplierName']",
            "//*[local-name()='VendorName']",
            "//*[local-name()='Name']",
        ]);

        if ($invoiceNumber === null && $issueDate === null && $amount === null && $sellerName === null) {
            return null;
        }

        return new EInvoiceAnalysisResult(
            recognized: true,
            format: EInvoiceFormat::None,
            invoiceNumber: $invoiceNumber,
            issueDate: $issueDate,
            currency: $currency,
            amount: $amount,
            sellerName: $sellerName,
            meta: ['parser' => 'generic_xml'],
        );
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
            $rawAmount = trim((string) $n->textContent);
            $amount = $this->toFloat($rawAmount);
            $currency = null;
            if ($n->attributes) {
                foreach (['currencyID', 'currencyid', 'currency', 'CurrencyCode'] as $attr) {
                    $a = $n->attributes->getNamedItem($attr);
                    if ($a && trim($a->nodeValue) !== '') {
                        $currency = $this->normalizeCurrency(trim($a->nodeValue));
                        break;
                    }
                }
            }
            if ($currency === null) {
                $currency = $this->detectCurrencyFromText($rawAmount);
            }
            if ($amount !== null || $currency !== null) {
                return [$currency, $amount];
            }
        }

        return [null, null];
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

    private function firstAttr(DOMXPath $xp, string $query, string $attrName): ?string
    {
        $nodes = $xp->query($query);
        if (! $nodes || $nodes->length === 0) {
            return null;
        }
        $n = $nodes->item(0);
        if (! $n || ! $n->attributes) {
            return null;
        }
        $a = $n->attributes->getNamedItem($attrName);
        if (! $a) {
            return null;
        }
        $v = trim((string) $a->nodeValue);

        return $v !== '' ? $v : null;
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
        foreach (array_keys(self::CURRENCY_SYMBOL_MAP) as $symbol) {
            $v = str_replace($symbol, '', $v);
        }
        $v = preg_replace('/^[A-Za-z]{3}(?=\d)/', '', $v) ?? $v;
        $v = preg_replace('/(?<=\d)[A-Za-z]{3}$/', '', $v) ?? $v;
        if (preg_match('/^\d{1,3}(\.\d{3})*(,\d+)?$/', $v) === 1) {
            $v = str_replace('.', '', $v);
            $v = str_replace(',', '.', $v);
        } else {
            $v = str_replace(',', '.', $v);
        }

        return is_numeric($v) ? (float) $v : null;
    }

    private function normalizeCurrency(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $v = strtoupper(trim($value));
        if ($v === '' || preg_match('/^[A-Z]{3}$/', $v) !== 1) {
            return $this->detectCurrencyFromText($value);
        }

        return $v;
    }

    private function detectCurrencyFromText(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }
        foreach (self::CURRENCY_SYMBOL_MAP as $symbol => $code) {
            if (str_contains($text, $symbol)) {
                return $code;
            }
        }
        if (preg_match('/\b(EUR|USD|GBP|CHF|JPY|CNY|AUD|CAD|NZD|SEK|NOK|DKK|PLN|CZK|HUF|RON|BGN|TRY|SAR|AED|INR|THB|MXN|BRL|ZAR|SGD|HKD|MYR|IDR|PHP|KRW)\b/i', $text, $m) === 1) {
            return strtoupper($m[1]);
        }

        return null;
    }
}

