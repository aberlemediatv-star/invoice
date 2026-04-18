<?php

namespace App\Services\EInvoice;

use App\Enums\EInvoiceFormat;
use App\Services\EInvoice\Parsers\EuCiusXmlParser;
use App\Services\EInvoice\Parsers\GenericXmlInvoiceParser;
use App\Services\EInvoice\Parsers\JpPintParser;
use App\Services\EInvoice\Parsers\ThaiEtaxParser;
use App\Services\EInvoice\Parsers\ZatcaXmlParser;
use horstoeko\zugferd\exception\ZugferdNoPdfAttachmentFoundException;
use horstoeko\zugferd\ZugferdDocumentPdfReaderExt;
use horstoeko\zugferd\ZugferdDocumentReader;
use Throwable;

/**
 * Detects and reads ZUGFeRD / Factur-X embedded XML in PDF; falls back to "unrecognized".
 */
class EInvoiceAnalyzer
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

    public function __construct(
        private readonly GenericXmlInvoiceParser $genericXmlParser,
        private readonly ThaiEtaxParser $thaiEtaxParser,
        private readonly ZatcaXmlParser $zatcaXmlParser,
        private readonly JpPintParser $jpPintParser,
        private readonly EuCiusXmlParser $euCiusXmlParser,
    ) {}

    public function analyzePdfBinary(string $pdfBinary): EInvoiceAnalysisResult
    {
        try {
            $pdfReader = ZugferdDocumentPdfReaderExt::readAndGuessFromContent($pdfBinary);
            $reader = $pdfReader->resolveInvoiceDocumentReader();

            $documentNo = $documentTypeCode = $documentCurrency = $documentName = $documentLanguage = null;
            $documentTaxCurrency = null;
            $documentDate = null;
            $effectiveSpecifiedPeriod = null;

            $reader->getDocumentInformation(
                $documentNo,
                $documentTypeCode,
                $documentDate,
                $documentCurrency,
                $documentTaxCurrency,
                $documentName,
                $documentLanguage,
                $effectiveSpecifiedPeriod
            );

            $sellerName = $sellerIds = $sellerDescription = null;
            $reader->getDocumentSeller($sellerName, $sellerIds, $sellerDescription);

            $grandTotal = $duePayable = $lineTotal = $chargeTotal = $allowanceTotal = $taxBasis = $taxTotal = $rounding = $prepaid = null;
            $reader->getDocumentSummation($grandTotal, $duePayable, $lineTotal, $chargeTotal, $allowanceTotal, $taxBasis, $taxTotal, $rounding, $prepaid);
            $amount = $duePayable ?? $grandTotal;

            return $this->normalizeResultCurrency(new EInvoiceAnalysisResult(
                recognized: true,
                format: EInvoiceFormat::Zugferd,
                invoiceNumber: $documentNo,
                issueDate: $documentDate?->format('Y-m-d'),
                currency: $documentCurrency ?? $documentTaxCurrency,
                amount: $amount !== null ? (float) $amount : null,
                sellerName: $sellerName,
                meta: [
                    'profile' => $reader->getProfileDefinitionParameter('name'),
                ],
            ));
        } catch (ZugferdNoPdfAttachmentFoundException) {
            return new EInvoiceAnalysisResult(recognized: false);
        } catch (Throwable $e) {
            return new EInvoiceAnalysisResult(
                recognized: false,
                meta: ['error' => $e->getMessage()]
            );
        }
    }

    /**
     * @throws Throwable
     */
    public function analyzeXmlBinary(string $xmlBinary): EInvoiceAnalysisResult
    {
        $thai = $this->thaiEtaxParser->parseXml($xmlBinary);
        if ($thai !== null) {
            return $this->normalizeResultCurrency($thai, $xmlBinary);
        }

        $zatca = $this->zatcaXmlParser->parseXml($xmlBinary);
        if ($zatca !== null) {
            return $this->normalizeResultCurrency($zatca, $xmlBinary);
        }

        $jpPint = $this->jpPintParser->parseXml($xmlBinary);
        if ($jpPint !== null) {
            return $this->normalizeResultCurrency($jpPint, $xmlBinary);
        }

        $euCius = $this->euCiusXmlParser->parseXml($xmlBinary);
        if ($euCius !== null) {
            return $this->normalizeResultCurrency($euCius, $xmlBinary);
        }

        $generic = $this->genericXmlParser->parse($xmlBinary);
        if ($generic !== null) {
            return $this->normalizeResultCurrency($generic, $xmlBinary);
        }

        $reader = ZugferdDocumentReader::readAndGuessFromContent($xmlBinary);

        $reader->getDocumentInformation(
            $documentNo,
            $documentTypeCode,
            $documentDate,
            $documentCurrency,
            $documentTaxCurrency,
            $documentName,
            $documentLanguage,
            $effectiveSpecifiedPeriod
        );

        $sellerName = $sellerIds = $sellerDescription = null;
        $reader->getDocumentSeller($sellerName, $sellerIds, $sellerDescription);

        $grandTotal = $duePayable = $lineTotal = $chargeTotal = $allowanceTotal = $taxBasis = $taxTotal = $rounding = $prepaid = null;
        $reader->getDocumentSummation($grandTotal, $duePayable, $lineTotal, $chargeTotal, $allowanceTotal, $taxBasis, $taxTotal, $rounding, $prepaid);
        $amount = $duePayable ?? $grandTotal;

        return $this->normalizeResultCurrency(new EInvoiceAnalysisResult(
            recognized: true,
            format: EInvoiceFormat::XRechnung,
            invoiceNumber: $documentNo,
            issueDate: $documentDate?->format('Y-m-d'),
            currency: $documentCurrency,
            amount: $amount !== null ? (float) $amount : null,
            sellerName: $sellerName,
            meta: ['profile' => $reader->getProfileDefinitionParameter('name')],
        ), $xmlBinary);
    }

    private function normalizeResultCurrency(EInvoiceAnalysisResult $result, ?string $rawText = null): EInvoiceAnalysisResult
    {
        $normalized = $this->normalizeCurrency($result->currency);
        $detectedFromText = null;
        if ($normalized === null && $rawText !== null) {
            $detectedFromText = $this->detectCurrencyFromText($rawText);
            $normalized = $this->normalizeCurrency($detectedFromText);
        }

        $meta = $result->meta;
        if ($normalized !== null && $normalized !== $result->currency) {
            $meta['currency_normalized'] = $normalized;
        }
        if ($detectedFromText !== null) {
            $meta['currency_detected_from_text'] = $detectedFromText;
        }

        return new EInvoiceAnalysisResult(
            recognized: $result->recognized,
            format: $result->format,
            invoiceNumber: $result->invoiceNumber,
            issueDate: $result->issueDate,
            currency: $normalized,
            amount: $result->amount,
            sellerName: $result->sellerName,
            meta: $meta,
        );
    }

    private function normalizeCurrency(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $v = strtoupper(trim($value));
        if ($v !== '' && preg_match('/^[A-Z]{3}$/', $v) === 1) {
            return $v;
        }

        return $this->detectCurrencyFromText($value);
    }

    private function detectCurrencyFromText(string $text): ?string
    {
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
