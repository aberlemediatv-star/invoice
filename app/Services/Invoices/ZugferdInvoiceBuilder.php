<?php

namespace App\Services\Invoices;

use App\Models\Company;
use App\Models\Customer;
use DateTime;
use horstoeko\zugferd\ZugferdDocumentBuilder;
use horstoeko\zugferd\ZugferdDocumentPdfBuilder;
use horstoeko\zugferd\ZugferdProfiles;

class ZugferdInvoiceBuilder
{
    /**
     * Build a ZugferdDocumentBuilder from the given invoice data.
     *
     * @param  array{
     *   invoice_number: string,
     *   issued_at: string,
     *   due_at: ?string,
     *   currency_code: string,
     *   buyer_reference: ?string,
     *   customer_name: string,
     *   customer_tax_id: ?string,
     *   customer_country_code: ?string,
     *   customer_address: array,
     *   lines: array<int, array{description: string, quantity: float, unit_price: float, tax_rate_percent: float, tax_category: string, line_total: float}>,
     * }  $payload
     * @param  array<int, array{rate: float, category: string, base: float, amount: float}>  $taxSummary
     */
    public function build(
        Company $company,
        array $payload,
        array $lines,
        array $taxSummary,
        float $netAmount,
        float $taxAmount,
        float $grossAmount,
        string $legislation,
        ?Customer $customer = null,
    ): ZugferdDocumentBuilder {
        $profileId = $this->resolveProfile($legislation);
        $currency = strtoupper($payload['currency_code']);

        $doc = ZugferdDocumentBuilder::createNew($profileId);
        $doc->setDocumentInformation(
            $payload['invoice_number'],
            '380',
            new DateTime($payload['issued_at']),
            $currency,
        );

        if (! empty($payload['buyer_reference'])) {
            $doc->setDocumentBuyerReference($payload['buyer_reference']);
        }

        $doc->setDocumentSeller(
            $company->legal_name ?: $company->name,
        );
        $doc->setDocumentSellerAddress(
            $company->address_line1 ?? '',
            $company->address_line2 ?? '',
            '',
            $company->postal_code ?? '',
            $company->city ?? '',
            $company->country_code ?? 'DE',
        );

        if ($company->vat_id) {
            $doc->addDocumentSellerTaxRegistration('VA', $company->vat_id);
        }
        if ($company->tax_number) {
            $doc->addDocumentSellerTaxRegistration('FC', $company->tax_number);
        }
        if ($company->registration_number) {
            $doc->setDocumentSellerLegalOrganisation($company->registration_number, '0002', $company->legal_name ?: $company->name);
        }
        if ($company->billing_email) {
            $doc->setDocumentSellerCommunication('EM', $company->billing_email);
        }

        $buyerName = $payload['customer_name'];
        $doc->setDocumentBuyer($buyerName);

        $addr = $payload['customer_address'];
        $buyerCountry = $customer?->country_code
            ?? ($payload['customer_country_code'] ?? ($addr['country'] ?? 'DE'));
        $doc->setDocumentBuyerAddress(
            $addr['line1'] ?? '',
            $addr['line2'] ?? '',
            '',
            $addr['postal_code'] ?? '',
            $addr['city'] ?? '',
            $buyerCountry ?: 'DE',
        );

        $buyerTaxId = $payload['customer_tax_id'] ?? ($customer?->tax_id ?? '');
        if ($buyerTaxId !== '' && $buyerTaxId !== null) {
            $doc->addDocumentBuyerTaxRegistration('VA', $buyerTaxId);
        }

        $doc->setDocumentBuyerLegalOrganisation(null, null, $buyerName);

        if ($company->iban) {
            $doc->addDocumentPaymentMeanToCreditTransfer($company->iban, null, null, $company->bic);
        }

        $dueDate = $payload['due_at'] ?: $payload['issued_at'];
        $doc->addDocumentPaymentTerm('', new DateTime($dueDate));

        foreach ($taxSummary as $tax) {
            $doc->addDocumentTax(
                $tax['category'],
                'VAT',
                $tax['base'],
                $tax['amount'],
                $tax['rate'],
            );
        }

        $doc->setDocumentSummation(
            $grossAmount,
            $grossAmount,
            $netAmount,
            0.0,
            0.0,
            $netAmount,
            $taxAmount,
        );

        foreach ($lines as $i => $line) {
            $doc->addNewPosition((string) ($i + 1));
            $doc->setDocumentPositionProductDetails($line['description']);
            $doc->setDocumentPositionNetPrice($line['unit_price']);
            $doc->setDocumentPositionQuantity($line['quantity'], 'C62');
            $doc->addDocumentPositionTax($line['tax_category'], 'VAT', $line['tax_rate_percent']);
            $doc->setDocumentPositionLineSummation($line['line_total']);
        }

        return $doc;
    }

    /**
     * Generate a Factur-X / ZUGFeRD PDF/A-3 hybrid from an existing PDF and the document builder.
     */
    public function buildHybridPdf(ZugferdDocumentBuilder $doc, string $pdfBinary): string
    {
        $pdfBuilder = ZugferdDocumentPdfBuilder::fromPdfString($doc, $pdfBinary);
        $pdfBuilder->generateDocument();

        return $pdfBuilder->downloadString();
    }

    public function getXmlContent(ZugferdDocumentBuilder $doc): string
    {
        return $doc->getContent();
    }

    private function resolveProfile(string $legislation): int
    {
        return match ($legislation) {
            'xrechnung' => ZugferdProfiles::PROFILE_XRECHNUNG_3,
            'zugferd' => ZugferdProfiles::PROFILE_EN16931,
            default => ZugferdProfiles::PROFILE_EN16931,
        };
    }

    /**
     * Whether this legislation can be built via horstoeko/zugferd (CII/EN16931).
     */
    public static function supportsZugferdBuilder(string $legislation): bool
    {
        return in_array($legislation, [
            'xrechnung', 'zugferd', 'cii',
            'peppol-ubl', 'efaktura-no', 'svefaktura', 'peppolbe', 'nlcius',
            'peppolat', 'peppolsg', 'peppolau', 'peppoluk', 'jp-pint',
        ], true);
    }
}
