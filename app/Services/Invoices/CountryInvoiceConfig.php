<?php

namespace App\Services\Invoices;

/**
 * Country-aware configuration for invoice generation.
 *
 * Covers tax terminology, default rates, legal footnotes, tax ID labels,
 * and default e-invoice legislation per country.
 */
class CountryInvoiceConfig
{
    /**
     * All supported legislation profiles with metadata.
     *
     * @return array<string, array{label: string, region: string, format: string, description: string}>
     */
    public static function legislations(): array
    {
        return [
            // ── Europe (EN 16931 / Peppol / CII) ────────────────────────
            'peppol-ubl' => ['label' => 'Peppol BIS 3.0 (UBL)', 'region' => 'EU / International', 'format' => 'ubl', 'description' => 'Pan-European e-invoicing via Peppol network'],
            'xrechnung' => ['label' => 'XRechnung 3.0', 'region' => 'Germany', 'format' => 'cii', 'description' => 'German B2G mandatory format'],
            'zugferd' => ['label' => 'ZUGFeRD / Factur-X', 'region' => 'Germany / France', 'format' => 'cii', 'description' => 'Hybrid PDF/A-3 with embedded XML'],
            'cii' => ['label' => 'EN 16931 (CII)', 'region' => 'EU', 'format' => 'cii', 'description' => 'Cross Industry Invoice (UN/CEFACT)'],
            'fatturapa' => ['label' => 'FatturaPA (SDI)', 'region' => 'Italy', 'format' => 'xml', 'description' => 'Italian mandatory e-invoicing via SDI'],
            'facturae' => ['label' => 'Facturae 3.2', 'region' => 'Spain', 'format' => 'xml', 'description' => 'Spanish B2G e-invoice format'],
            'efaktura-no' => ['label' => 'EHF / eFaktura', 'region' => 'Norway', 'format' => 'ubl', 'description' => 'Norwegian Peppol BIS billing'],
            'svefaktura' => ['label' => 'Svefaktura', 'region' => 'Sweden', 'format' => 'ubl', 'description' => 'Swedish Peppol BIS billing'],
            'peppolbe' => ['label' => 'Peppol BE', 'region' => 'Belgium', 'format' => 'ubl', 'description' => 'Belgian Peppol BIS billing'],
            'nlcius' => ['label' => 'SI-UBL / NLCIUS', 'region' => 'Netherlands', 'format' => 'ubl', 'description' => 'Dutch CIUS for Peppol'],
            'peppolat' => ['label' => 'Peppol AT (ebInterface)', 'region' => 'Austria', 'format' => 'ubl', 'description' => 'Austrian Peppol e-invoicing'],
            'ksef' => ['label' => 'KSeF', 'region' => 'Poland', 'format' => 'xml', 'description' => 'Polish National e-Invoice System'],
            'peppolsg' => ['label' => 'Peppol SG', 'region' => 'Singapore', 'format' => 'ubl', 'description' => 'Singapore Peppol e-invoicing'],
            'peppolau' => ['label' => 'Peppol AU/NZ', 'region' => 'Australia / New Zealand', 'format' => 'ubl', 'description' => 'A-NZ Peppol BIS billing'],

            // ── Americas ────────────────────────────────────────────────
            'cfdi' => ['label' => 'CFDI 4.0', 'region' => 'Mexico', 'format' => 'xml', 'description' => 'Mexican Comprobante Fiscal Digital'],
            'nfe' => ['label' => 'NF-e / NFS-e', 'region' => 'Brazil', 'format' => 'xml', 'description' => 'Brazilian Nota Fiscal Eletrônica'],
            'us-pdf' => ['label' => 'US Invoice (PDF)', 'region' => 'United States', 'format' => 'pdf', 'description' => 'Standard US invoice, no mandatory e-invoice'],
            'ca-pdf' => ['label' => 'Canada Invoice (PDF)', 'region' => 'Canada', 'format' => 'pdf', 'description' => 'Standard Canadian invoice with GST/HST'],

            // ── Middle East / Africa ────────────────────────────────────
            'zatca' => ['label' => 'ZATCA (FATOORAH)', 'region' => 'Saudi Arabia', 'format' => 'xml', 'description' => 'Saudi e-invoicing mandate'],
            'efatura-tr' => ['label' => 'e-Fatura', 'region' => 'Turkey', 'format' => 'ubl', 'description' => 'Turkish mandatory e-invoice (UBL-TR)'],
            'sa-efiling' => ['label' => 'South Africa (PDF)', 'region' => 'South Africa', 'format' => 'pdf', 'description' => 'SA invoice with VAT'],
            'ke-tims' => ['label' => 'KRA TIMS', 'region' => 'Kenya', 'format' => 'xml', 'description' => 'Kenya Tax Invoice Management System'],

            // ── Asia-Pacific ────────────────────────────────────────────
            'gst-in' => ['label' => 'GST e-Invoice', 'region' => 'India', 'format' => 'json', 'description' => 'Indian GST e-invoice via IRP/NIC'],
            'jp-pint' => ['label' => 'JP-PINT', 'region' => 'Japan', 'format' => 'ubl', 'description' => 'Japan Peppol e-invoice'],
            'kr-etax' => ['label' => 'e-Tax Invoice', 'region' => 'South Korea', 'format' => 'xml', 'description' => 'Korean e-Tax invoice via NTS'],
            'thai-etax' => ['label' => 'e-Tax Invoice', 'region' => 'Thailand', 'format' => 'xml', 'description' => 'Thai Revenue Dept e-Tax Invoice'],
            'myinvois' => ['label' => 'MyInvois', 'region' => 'Malaysia', 'format' => 'xml', 'description' => 'Malaysian LHDN e-Invoice'],
            'efaktur-id' => ['label' => 'e-Faktur', 'region' => 'Indonesia', 'format' => 'xml', 'description' => 'Indonesian DJP e-Faktur'],
            'cn-fapiao' => ['label' => 'Fapiao', 'region' => 'China', 'format' => 'xml', 'description' => 'Chinese Golden Tax System'],
            'ph-eis' => ['label' => 'BIR EIS', 'region' => 'Philippines', 'format' => 'xml', 'description' => 'Philippine BIR e-invoicing'],
            'vn-einvoice' => ['label' => 'e-Invoice', 'region' => 'Vietnam', 'format' => 'xml', 'description' => 'Vietnamese e-invoice mandate'],
            'au-pdf' => ['label' => 'Australia Invoice (PDF)', 'region' => 'Australia', 'format' => 'pdf', 'description' => 'Standard Australian tax invoice with GST'],
            'nz-pdf' => ['label' => 'NZ Invoice (PDF)', 'region' => 'New Zealand', 'format' => 'pdf', 'description' => 'NZ tax invoice with GST'],

            // ── UK ──────────────────────────────────────────────────────
            'uk-pdf' => ['label' => 'UK Invoice (PDF)', 'region' => 'United Kingdom', 'format' => 'pdf', 'description' => 'Post-Brexit UK VAT invoice'],
            'peppoluk' => ['label' => 'Peppol UK', 'region' => 'United Kingdom', 'format' => 'ubl', 'description' => 'UK Peppol BIS billing'],

            // ── Other ───────────────────────────────────────────────────
            'pdf-only' => ['label' => 'PDF only (no e-invoice)', 'region' => 'Universal', 'format' => 'pdf', 'description' => 'Standard PDF invoice, any jurisdiction'],
        ];
    }

    /**
     * All legislation keys as a flat array for validation.
     *
     * @return string[]
     */
    public static function legislationKeys(): array
    {
        return array_keys(self::legislations());
    }

    /**
     * Country-specific tax configuration.
     *
     * @return array<string, array{tax_label: string, tax_id_label: string, default_rate: float, legal_footnotes: string[]}>
     */
    public static function countryTaxConfig(string $countryCode): array
    {
        $cc = strtoupper($countryCode);

        return match ($cc) {
            // EU countries
            'DE' => ['tax_label' => 'USt./MwSt.', 'tax_id_label' => 'USt-IdNr.', 'default_rate' => 19.0, 'legal_footnotes' => []],
            'AT' => ['tax_label' => 'USt.', 'tax_id_label' => 'UID-Nr.', 'default_rate' => 20.0, 'legal_footnotes' => []],
            'CH' => ['tax_label' => 'MWST', 'tax_id_label' => 'MWST-Nr.', 'default_rate' => 8.1, 'legal_footnotes' => []],
            'FR' => ['tax_label' => 'TVA', 'tax_id_label' => 'N° TVA', 'default_rate' => 20.0, 'legal_footnotes' => []],
            'IT' => ['tax_label' => 'IVA', 'tax_id_label' => 'P.IVA', 'default_rate' => 22.0, 'legal_footnotes' => []],
            'ES' => ['tax_label' => 'IVA', 'tax_id_label' => 'NIF/CIF', 'default_rate' => 21.0, 'legal_footnotes' => []],
            'PT' => ['tax_label' => 'IVA', 'tax_id_label' => 'NIF', 'default_rate' => 23.0, 'legal_footnotes' => []],
            'NL' => ['tax_label' => 'BTW', 'tax_id_label' => 'BTW-nr.', 'default_rate' => 21.0, 'legal_footnotes' => []],
            'BE' => ['tax_label' => 'BTW/TVA', 'tax_id_label' => 'BTW-nr.', 'default_rate' => 21.0, 'legal_footnotes' => []],
            'PL' => ['tax_label' => 'VAT', 'tax_id_label' => 'NIP', 'default_rate' => 23.0, 'legal_footnotes' => []],
            'SE' => ['tax_label' => 'Moms', 'tax_id_label' => 'Momsreg.nr.', 'default_rate' => 25.0, 'legal_footnotes' => []],
            'NO' => ['tax_label' => 'MVA', 'tax_id_label' => 'MVA-nr.', 'default_rate' => 25.0, 'legal_footnotes' => []],
            'DK' => ['tax_label' => 'Moms', 'tax_id_label' => 'CVR-nr.', 'default_rate' => 25.0, 'legal_footnotes' => []],
            'FI' => ['tax_label' => 'ALV', 'tax_id_label' => 'ALV-nro', 'default_rate' => 25.5, 'legal_footnotes' => []],
            'GR' => ['tax_label' => 'ΦΠΑ', 'tax_id_label' => 'ΑΦΜ', 'default_rate' => 24.0, 'legal_footnotes' => []],
            'IE' => ['tax_label' => 'VAT', 'tax_id_label' => 'VAT Reg. No.', 'default_rate' => 23.0, 'legal_footnotes' => []],
            'CZ' => ['tax_label' => 'DPH', 'tax_id_label' => 'DIČ', 'default_rate' => 21.0, 'legal_footnotes' => []],
            'HU' => ['tax_label' => 'ÁFA', 'tax_id_label' => 'Adószám', 'default_rate' => 27.0, 'legal_footnotes' => []],
            'RO' => ['tax_label' => 'TVA', 'tax_id_label' => 'CUI/CIF', 'default_rate' => 19.0, 'legal_footnotes' => []],
            'BG' => ['tax_label' => 'ДДС', 'tax_id_label' => 'ИН по ЗДДС', 'default_rate' => 20.0, 'legal_footnotes' => []],
            'HR' => ['tax_label' => 'PDV', 'tax_id_label' => 'OIB', 'default_rate' => 25.0, 'legal_footnotes' => []],
            'LU' => ['tax_label' => 'TVA', 'tax_id_label' => 'N° TVA', 'default_rate' => 17.0, 'legal_footnotes' => []],

            // UK
            'GB' => ['tax_label' => 'VAT', 'tax_id_label' => 'VAT Reg. No.', 'default_rate' => 20.0, 'legal_footnotes' => []],

            // Americas
            'US' => ['tax_label' => 'Sales Tax', 'tax_id_label' => 'EIN/TIN', 'default_rate' => 0.0, 'legal_footnotes' => ['Sales tax may apply depending on state and local jurisdiction.']],
            'CA' => ['tax_label' => 'GST/HST', 'tax_id_label' => 'GST/HST No.', 'default_rate' => 5.0, 'legal_footnotes' => []],
            'MX' => ['tax_label' => 'IVA', 'tax_id_label' => 'RFC', 'default_rate' => 16.0, 'legal_footnotes' => ['Efectos fiscales al pago / Tax effects upon payment.']],
            'BR' => ['tax_label' => 'ICMS/ISS', 'tax_id_label' => 'CNPJ', 'default_rate' => 0.0, 'legal_footnotes' => ['Contribuinte do ICMS / ISS conforme legislação municipal.']],
            'CO' => ['tax_label' => 'IVA', 'tax_id_label' => 'NIT', 'default_rate' => 19.0, 'legal_footnotes' => []],
            'AR' => ['tax_label' => 'IVA', 'tax_id_label' => 'CUIT', 'default_rate' => 21.0, 'legal_footnotes' => []],
            'CL' => ['tax_label' => 'IVA', 'tax_id_label' => 'RUT', 'default_rate' => 19.0, 'legal_footnotes' => []],

            // Middle East / Africa
            'SA' => ['tax_label' => 'VAT', 'tax_id_label' => 'VAT TIN', 'default_rate' => 15.0, 'legal_footnotes' => []],
            'AE' => ['tax_label' => 'VAT', 'tax_id_label' => 'TRN', 'default_rate' => 5.0, 'legal_footnotes' => []],
            'TR' => ['tax_label' => 'KDV', 'tax_id_label' => 'VKN/TCKN', 'default_rate' => 20.0, 'legal_footnotes' => []],
            'ZA' => ['tax_label' => 'VAT', 'tax_id_label' => 'VAT No.', 'default_rate' => 15.0, 'legal_footnotes' => []],
            'KE' => ['tax_label' => 'VAT', 'tax_id_label' => 'KRA PIN', 'default_rate' => 16.0, 'legal_footnotes' => []],
            'NG' => ['tax_label' => 'VAT', 'tax_id_label' => 'TIN', 'default_rate' => 7.5, 'legal_footnotes' => []],
            'IL' => ['tax_label' => "מע\"מ (VAT)", 'tax_id_label' => 'Authorized Dealer No.', 'default_rate' => 17.0, 'legal_footnotes' => []],
            'EG' => ['tax_label' => 'VAT', 'tax_id_label' => 'Tax Reg. No.', 'default_rate' => 14.0, 'legal_footnotes' => []],

            // Asia-Pacific
            'IN' => ['tax_label' => 'GST', 'tax_id_label' => 'GSTIN', 'default_rate' => 18.0, 'legal_footnotes' => ['Supply meant for export/supply to SEZ unit/developer under LUT without payment of tax.']],
            'JP' => ['tax_label' => '消費税 (JCT)', 'tax_id_label' => 'Invoice Registration No.', 'default_rate' => 10.0, 'legal_footnotes' => ['Qualified Invoice Issuer Registration Number provided above.']],
            'KR' => ['tax_label' => '부가세 (VAT)', 'tax_id_label' => 'Business Reg. No.', 'default_rate' => 10.0, 'legal_footnotes' => []],
            'CN' => ['tax_label' => '增值税 (VAT)', 'tax_id_label' => 'Tax ID (纳税人识别号)', 'default_rate' => 13.0, 'legal_footnotes' => []],
            'TH' => ['tax_label' => 'VAT', 'tax_id_label' => 'Tax ID', 'default_rate' => 7.0, 'legal_footnotes' => []],
            'MY' => ['tax_label' => 'SST', 'tax_id_label' => 'SST Reg. No.', 'default_rate' => 8.0, 'legal_footnotes' => []],
            'ID' => ['tax_label' => 'PPN', 'tax_id_label' => 'NPWP', 'default_rate' => 11.0, 'legal_footnotes' => []],
            'PH' => ['tax_label' => 'VAT', 'tax_id_label' => 'TIN', 'default_rate' => 12.0, 'legal_footnotes' => []],
            'VN' => ['tax_label' => 'VAT', 'tax_id_label' => 'Tax Code', 'default_rate' => 10.0, 'legal_footnotes' => []],
            'AU' => ['tax_label' => 'GST', 'tax_id_label' => 'ABN', 'default_rate' => 10.0, 'legal_footnotes' => []],
            'NZ' => ['tax_label' => 'GST', 'tax_id_label' => 'GST No.', 'default_rate' => 15.0, 'legal_footnotes' => []],
            'SG' => ['tax_label' => 'GST', 'tax_id_label' => 'GST Reg. No.', 'default_rate' => 9.0, 'legal_footnotes' => []],
            'HK' => ['tax_label' => 'N/A', 'tax_id_label' => 'BR No.', 'default_rate' => 0.0, 'legal_footnotes' => ['Hong Kong does not impose VAT/GST.']],
            'TW' => ['tax_label' => '營業稅', 'tax_id_label' => 'Tax ID (統一編號)', 'default_rate' => 5.0, 'legal_footnotes' => []],

            // Fallback
            default => ['tax_label' => 'VAT', 'tax_id_label' => 'Tax ID', 'default_rate' => 0.0, 'legal_footnotes' => []],
        };
    }

    /**
     * Reverse-charge / intra-community footnotes.
     */
    public static function reverseChargeFootnote(string $sellerCountry, string $buyerCountry): ?string
    {
        $seller = strtoupper($sellerCountry);
        $buyer = strtoupper($buyerCountry);

        if ($seller === $buyer || $seller === '' || $buyer === '') {
            return null;
        }

        $euCountries = [
            'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR',
            'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL',
            'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
        ];

        if (in_array($seller, $euCountries) && in_array($buyer, $euCountries)) {
            return 'Reverse charge: VAT due by the recipient per Art. 196 Council Directive 2006/112/EC.';
        }

        if (in_array($seller, $euCountries) && ! in_array($buyer, $euCountries)) {
            return 'Export delivery, tax-exempt per applicable EU VAT Directive provisions.';
        }

        return null;
    }

    /**
     * Kleinunternehmer (DE §19 UStG small business) footnote.
     */
    public static function smallBusinessFootnote(string $countryCode): ?string
    {
        return match (strtoupper($countryCode)) {
            'DE' => 'Gemäß § 19 UStG wird keine Umsatzsteuer berechnet (Kleinunternehmerregelung).',
            'AT' => 'Umsatzsteuerbefreit gemäß § 6 Abs 1 Z 27 UStG (Kleinunternehmerregelung).',
            default => null,
        };
    }

    /**
     * Map from legislation key to the default country (for pre-filling defaults).
     */
    public static function legislationToCountry(string $legislation): ?string
    {
        return match ($legislation) {
            'xrechnung' => 'DE',
            'zugferd' => 'DE',
            'fatturapa' => 'IT',
            'facturae' => 'ES',
            'efaktura-no' => 'NO',
            'svefaktura' => 'SE',
            'peppolbe' => 'BE',
            'nlcius' => 'NL',
            'peppolat' => 'AT',
            'ksef' => 'PL',
            'cfdi' => 'MX',
            'nfe' => 'BR',
            'zatca' => 'SA',
            'efatura-tr' => 'TR',
            'gst-in' => 'IN',
            'jp-pint' => 'JP',
            'kr-etax' => 'KR',
            'thai-etax' => 'TH',
            'myinvois' => 'MY',
            'efaktur-id' => 'ID',
            'cn-fapiao' => 'CN',
            'ph-eis' => 'PH',
            'vn-einvoice' => 'VN',
            'peppolsg' => 'SG',
            'peppolau' => 'AU',
            'peppoluk' => 'GB',
            'us-pdf' => 'US',
            'ca-pdf' => 'CA',
            'uk-pdf' => 'GB',
            'au-pdf' => 'AU',
            'nz-pdf' => 'NZ',
            'ke-tims' => 'KE',
            'sa-efiling' => 'ZA',
            default => null,
        };
    }

    /**
     * Languages supported for invoice output, with their native names.
     *
     * @return array<string, string>
     */
    public static function languages(): array
    {
        return [
            'de' => 'Deutsch',
            'en' => 'English',
            'fr' => 'Français',
            'es' => 'Español',
            'it' => 'Italiano',
            'pt' => 'Português',
            'nl' => 'Nederlands',
            'pl' => 'Polski',
            'ru' => 'Русский',
            'uk' => 'Українська',
            'ja' => '日本語',
            'ko' => '한국어',
            'zh' => '简体中文',
            'zh_TW' => '繁體中文',
            'th' => 'ไทย',
            'id' => 'Bahasa Indonesia',
            'ms' => 'Bahasa Melayu',
            'fil' => 'Filipino',
            'my' => 'မြန်မာ',
            'lo' => 'ລາວ',
            'tr' => 'Türkçe',
            'ar' => 'العربية',
            'hi' => 'हिन्दी',
            'sv' => 'Svenska',
            'no' => 'Norsk',
            'da' => 'Dansk',
            'fi' => 'Suomi',
            'vi' => 'Tiếng Việt',
            'af' => 'Afrikaans',
            'bn' => 'বাংলা',
            'ur' => 'اردو',
            'pa' => 'ਪੰਜਾਬੀ',
            'te' => 'తెలుగు',
            'sw' => 'Kiswahili',
        ];
    }

    /**
     * @return string[]
     */
    public static function languageKeys(): array
    {
        return array_keys(self::languages());
    }
}
