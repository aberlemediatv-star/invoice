<?php

namespace App\Services\EInvoice\Parsers;

use App\Enums\EInvoiceFormat;
use App\Services\EInvoice\EInvoiceAnalysisResult;
use DOMDocument;
use DOMXPath;
use Throwable;

/**
 * Detects EU EN16931 CIUS variants across UBL/CII payloads.
 */
class EuCiusXmlParser
{
    /**
     * @var array<string, list<string>>
     */
    private const COUNTRY_TOKENS = [
        'AT' => ['at', 'ebinterface', 'austrian'],
        'BE' => ['be', 'mercurius', 'belgium'],
        'BG' => ['bg', 'bulgaria'],
        'HR' => ['hr', 'croatia'],
        'CY' => ['cy', 'cyprus'],
        'CZ' => ['cz', 'czech'],
        'DK' => ['dk', 'oioubl', 'denmark'],
        'EE' => ['ee', 'estonia'],
        'FI' => ['fi', 'setu', 'finland'],
        'FR' => ['fr', 'factur-x', 'france'],
        'DE' => ['de', 'xrechnung', 'leitweg', 'germany'],
        'GR' => ['gr', 'greece'],
        'HU' => ['hu', 'hungary'],
        'IE' => ['ie', 'ireland'],
        'IT' => ['it', 'fatturapa', 'italy'],
        'LV' => ['lv', 'latvia'],
        'LT' => ['lt', 'lithuania'],
        'LU' => ['lu', 'luxembourg'],
        'MT' => ['mt', 'malta'],
        'NL' => ['nl', 'nlcius', 'ncius', 'simplerinvoicing', 'netherlands'],
        'PL' => ['pl', 'poland', 'ksef'],
        'PT' => ['pt', 'portugal'],
        'RO' => ['ro', 'cius-ro', 'efactura', 'anaf', 'romania'],
        'SK' => ['sk', 'slovakia'],
        'SI' => ['si', 'slovenia'],
        'ES' => ['es', 'facturae', 'spain'],
        'SE' => ['se', 'svefaktura', 'sweden'],
    ];

    /**
     * Basic importer-level checks per EU CIUS. These are not full legal validators,
     * but ensure country-specific critical fields are present.
     *
     * @var array<string, list<string>>
     */
    private const COUNTRY_REQUIRED_FIELDS = [
        'DE' => ['invoice_number', 'issue_date', 'currency', 'amount', 'seller_name', 'buyer_reference'],
        'FR' => ['invoice_number', 'issue_date', 'currency', 'amount', 'seller_name', 'vat_identifier'],
        'IT' => ['invoice_number', 'issue_date', 'currency', 'amount', 'seller_name', 'vat_identifier'],
        'NL' => ['invoice_number', 'issue_date', 'currency', 'amount', 'seller_name'],
        'BE' => ['invoice_number', 'issue_date', 'currency', 'amount', 'seller_name'],
        'ES' => ['invoice_number', 'issue_date', 'currency', 'amount', 'seller_name'],
        'PL' => ['invoice_number', 'issue_date', 'currency', 'amount', 'seller_name'],
        'RO' => ['invoice_number', 'issue_date', 'currency', 'amount', 'seller_name', 'vat_identifier'],
    ];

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
            $isUbl = $rootName === 'invoice' && str_contains($rootNs, 'ubl');
            $isCii = $rootName === 'crossindustryinvoice';
            if (! $isUbl && ! $isCii) {
                return null;
            }

            $xp = new DOMXPath($dom);
            $customizationId = strtolower($this->firstText($xp, [
                "//*[local-name()='CustomizationID']",
            ]) ?? '');
            $profileId = strtolower($this->firstText($xp, [
                "//*[local-name()='ProfileID']",
            ]) ?? '');
            $guidelineId = strtolower($this->firstText($xp, [
                "//*[local-name()='GuidelineSpecifiedDocumentContextParameter']/*[local-name()='ID']",
            ]) ?? '');
            $signal = trim($customizationId.' '.$profileId.' '.$guidelineId);

            $looksEu = str_contains($signal, 'en16931')
                || str_contains($signal, 'peppol')
                || str_contains($signal, 'factur-x')
                || str_contains($signal, 'xrechnung')
                || str_contains($signal, 'eu')
                || $this->detectCountry($signal) !== null;
            if (! $looksEu) {
                return null;
            }

            [$invoiceNumber, $issueDate, $currency, $amount, $sellerName] = $isUbl
                ? $this->extractUbl($xp)
                : $this->extractCii($xp);
            $currency = $this->normalizeCurrency($currency);
            $country = $this->detectCountry($signal);
            $buyerReference = $this->firstText($xp, [
                "//*[local-name()='BuyerReference']",
                "//*[local-name()='BuyerReferenceID']",
            ]);
            $sellerVatIdentifier = $this->firstText($xp, [
                "//*[local-name()='AccountingSupplierParty']//*[local-name()='PartyTaxScheme']/*[local-name()='CompanyID']",
                "//*[local-name()='SellerTradeParty']//*[local-name()='SpecifiedTaxRegistration']/*[local-name()='ID']",
                "//*[local-name()='AccountingSupplierParty']//*[local-name()='CompanyID']",
                "//*[local-name()='SellerTradeParty']//*[local-name()='ID']",
                "//*[local-name()='TaxRegistrationID']",
            ]);
            $buyerVatIdentifier = $this->firstText($xp, [
                "//*[local-name()='AccountingCustomerParty']//*[local-name()='PartyTaxScheme']/*[local-name()='CompanyID']",
                "//*[local-name()='BuyerTradeParty']//*[local-name()='SpecifiedTaxRegistration']/*[local-name()='ID']",
                "//*[local-name()='AccountingCustomerParty']//*[local-name()='CompanyID']",
                "//*[local-name()='BuyerTradeParty']//*[local-name()='ID']",
            ]);
            $dueDate = $this->normalizeDate($this->firstText($xp, [
                "//*[local-name()='PaymentMeans']/*[local-name()='PaymentDueDate']",
                "//*[local-name()='DueDate']",
                "//*[local-name()='SpecifiedTradePaymentTerms']/*[local-name()='DueDateDateTime']//*[local-name()='DateTimeString']",
            ]));
            $validation = $this->validateCountryFields(
                $country,
                [
                    'invoice_number' => $invoiceNumber,
                    'issue_date' => $issueDate,
                    'currency' => $currency,
                    'amount' => $amount,
                    'seller_name' => $sellerName,
                    'buyer_reference' => $buyerReference,
                    'vat_identifier' => $sellerVatIdentifier,
                ]
            );
            $complianceTier = $this->complianceTier($validation['valid'], $validation['missing_fields']);
            $qualityScore = $this->qualityScore(
                [
                    'invoice_number' => $invoiceNumber,
                    'issue_date' => $issueDate,
                    'currency' => $currency,
                    'amount' => $amount,
                    'seller_name' => $sellerName,
                    'buyer_reference' => $buyerReference,
                    'seller_vat_identifier' => $sellerVatIdentifier,
                    'buyer_vat_identifier' => $buyerVatIdentifier,
                    'due_at' => $dueDate,
                ],
                $validation['required_fields'],
                $validation['missing_fields']
            );
            $detectedStandard = $this->detectStandard($signal);

            return new EInvoiceAnalysisResult(
                recognized: true,
                format: $isUbl ? EInvoiceFormat::PeppolUbl : EInvoiceFormat::Cii,
                invoiceNumber: $invoiceNumber,
                issueDate: $issueDate,
                currency: $currency,
                amount: $amount,
                sellerName: $sellerName,
                meta: [
                    'region' => 'eu',
                    'country' => $country,
                    'profile_id' => $profileId !== '' ? $profileId : null,
                    'customization_id' => $customizationId !== '' ? $customizationId : null,
                    'country_validation' => $validation,
                    'due_at' => $dueDate,
                    'compliance' => [
                        'tier' => $complianceTier,
                        'quality_score' => $qualityScore,
                        'detected_standard' => $detectedStandard,
                        'buyer_reference' => $buyerReference,
                        'seller_vat_identifier' => $sellerVatIdentifier,
                        'buyer_vat_identifier' => $buyerVatIdentifier,
                    ],
                ],
            );
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array{0:?string,1:?string,2:?string,3:?float,4:?string}
     */
    private function extractUbl(DOMXPath $xp): array
    {
        $invoiceNumber = $this->firstText($xp, [
            "//*[local-name()='Invoice']/*[local-name()='ID']",
        ]);
        $issueDate = $this->normalizeDate($this->firstText($xp, [
            "//*[local-name()='Invoice']/*[local-name()='IssueDate']",
        ]));
        [$currency, $amount] = $this->amountAndCurrency($xp, [
            "//*[local-name()='LegalMonetaryTotal']/*[local-name()='PayableAmount']",
            "//*[local-name()='LegalMonetaryTotal']/*[local-name()='TaxInclusiveAmount']",
            "//*[local-name()='LegalMonetaryTotal']/*[local-name()='LineExtensionAmount']",
        ]);
        $sellerName = $this->firstText($xp, [
            "//*[local-name()='AccountingSupplierParty']//*[local-name()='PartyName']/*[local-name()='Name']",
            "//*[local-name()='AccountingSupplierParty']//*[local-name()='RegistrationName']",
        ]);

        return [$invoiceNumber, $issueDate, $currency, $amount, $sellerName];
    }

    /**
     * @return array{0:?string,1:?string,2:?string,3:?float,4:?string}
     */
    private function extractCii(DOMXPath $xp): array
    {
        $invoiceNumber = $this->firstText($xp, [
            "//*[local-name()='ExchangedDocument']/*[local-name()='ID']",
        ]);
        $issueDate = $this->normalizeDate($this->firstText($xp, [
            "//*[local-name()='ExchangedDocument']//*[local-name()='DateTimeString']",
            "//*[local-name()='IssueDateTime']//*[local-name()='DateTimeString']",
        ]));
        [$currency, $amount] = $this->amountAndCurrency($xp, [
            "//*[local-name()='SpecifiedTradeSettlementHeaderMonetarySummation']/*[local-name()='DuePayableAmount']",
            "//*[local-name()='SpecifiedTradeSettlementHeaderMonetarySummation']/*[local-name()='GrandTotalAmount']",
        ]);
        $sellerName = $this->firstText($xp, [
            "//*[local-name()='SellerTradeParty']/*[local-name()='Name']",
        ]);

        return [$invoiceNumber, $issueDate, $currency, $amount, $sellerName];
    }

    private function detectCountry(string $signal): ?string
    {
        foreach (self::COUNTRY_TOKENS as $country => $tokens) {
            foreach ($tokens as $token) {
                if ($token !== '' && str_contains($signal, $token)) {
                    return $country;
                }
            }
        }

        return null;
    }

    private function detectStandard(string $signal): string
    {
        if (str_contains($signal, 'xrechnung')) {
            return 'xrechnung';
        }
        if (str_contains($signal, 'factur-x')) {
            return 'factur-x';
        }
        if (str_contains($signal, 'nlcius') || str_contains($signal, 'ncius')) {
            return 'nlcius';
        }
        if (str_contains($signal, 'peppol')) {
            return 'peppol-bis';
        }
        if (str_contains($signal, 'en16931')) {
            return 'en16931';
        }

        return 'eu-cius';
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array{country:?string,valid:bool,required_fields:list<string>,missing_fields:list<string>}
     */
    private function validateCountryFields(?string $country, array $values): array
    {
        $required = self::COUNTRY_REQUIRED_FIELDS[$country ?? ''] ?? ['invoice_number', 'issue_date', 'currency', 'amount', 'seller_name'];
        $missing = [];
        foreach ($required as $field) {
            $value = $values[$field] ?? null;
            $emptyString = is_string($value) && trim($value) === '';
            if ($value === null || $emptyString) {
                $missing[] = $field;
            }
        }

        return [
            'country' => $country,
            'valid' => $missing === [],
            'required_fields' => $required,
            'missing_fields' => $missing,
        ];
    }

    /**
     * @param  list<string>  $missingFields
     */
    private function complianceTier(bool $valid, array $missingFields): string
    {
        if ($valid) {
            return 'pass';
        }
        if (count($missingFields) <= 2) {
            return 'warn';
        }

        return 'fail';
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  list<string>  $requiredFields
     * @param  list<string>  $missingFields
     */
    private function qualityScore(array $values, array $requiredFields, array $missingFields): int
    {
        $coreFields = ['invoice_number', 'issue_date', 'currency', 'amount', 'seller_name'];
        $presentCore = 0;
        foreach ($coreFields as $field) {
            $value = $values[$field] ?? null;
            $emptyString = is_string($value) && trim($value) === '';
            if ($value !== null && ! $emptyString) {
                $presentCore++;
            }
        }
        $coreRatio = $presentCore / max(count($coreFields), 1);

        $requiredCount = max(count($requiredFields), 1);
        $completenessRatio = ($requiredCount - count($missingFields)) / $requiredCount;
        $score = (int) round(($coreRatio * 70) + ($completenessRatio * 30));

        return max(0, min(100, $score));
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

    private function normalizeCurrency(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $v = strtoupper(trim($value));
        if ($v === '' || preg_match('/^[A-Z]{3}$/', $v) !== 1) {
            return null;
        }

        return $v;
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
