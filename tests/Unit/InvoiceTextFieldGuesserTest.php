<?php

namespace Tests\Unit;

use App\Services\Invoices\InvoiceTextFieldGuesser;
use PHPUnit\Framework\TestCase;

class InvoiceTextFieldGuesserTest extends TestCase
{
    private InvoiceTextFieldGuesser $g;

    protected function setUp(): void
    {
        parent::setUp();
        $this->g = new InvoiceTextFieldGuesser;
    }

    public function test_extracts_german_style_invoice_fields(): void
    {
        $text = <<<'TXT'
Musterfirma GmbH
Musterstraße 1
12345 Berlin

Rechnung Nr. RE-2024-0042
Datum: 15.03.2024

Gesamt EUR 1.234,56
TXT;

        $out = $this->g->guess($text);

        $this->assertStringContainsString('Musterfirma', (string) $out['supplier_name']);
        $this->assertSame('RE-2024-0042', $out['invoice_number']);
        $this->assertSame('2024-03-15', $out['issued_at']);
        $this->assertSame(1234.56, $out['amount']);
        $this->assertSame('EUR', $out['currency_code']);
    }

    public function test_empty_text_returns_nulls(): void
    {
        $out = $this->g->guess('   ');

        $this->assertNull($out['invoice_number']);
        $this->assertNull($out['issued_at']);
        $this->assertNull($out['amount']);
        $this->assertNull($out['currency_code']);
        $this->assertNull($out['supplier_name']);
    }

    public function test_english_invoice_with_usd(): void
    {
        $text = <<<'TXT'
Acme Corp Inc.
123 Main Street, New York

Invoice Number: INV-20240315-001
Invoice Date: 2024-03-15

Subtotal: $1,500.00
Tax: $142.50
Total amount: $1,642.50 USD
TXT;

        $out = $this->g->guess($text);

        $this->assertStringContainsString('Acme Corp', (string) $out['supplier_name']);
        $this->assertSame('INV-20240315-001', $out['invoice_number']);
        $this->assertSame('2024-03-15', $out['issued_at']);
        $this->assertSame(1642.50, $out['amount']);
        $this->assertSame('USD', $out['currency_code']);
    }

    public function test_german_invoice_with_rechnungsdatum_label(): void
    {
        $text = <<<'TXT'
Deutsche Hosting AG
Serverstr. 42, 10115 Berlin

Rechnungsnummer: 2024/03/1234
Rechnungsdatum: 01.04.2024
Fällig: 15.04.2024

Nettobetrag: 89,00 EUR
MwSt 19%: 16,91 EUR
Bruttobetrag: 105,91 EUR
TXT;

        $out = $this->g->guess($text);

        $this->assertStringContainsString('Deutsche Hosting AG', (string) $out['supplier_name']);
        $this->assertSame('2024/03/1234', $out['invoice_number']);
        $this->assertSame('2024-04-01', $out['issued_at']);
        $this->assertSame(105.91, $out['amount']);
        $this->assertSame('EUR', $out['currency_code']);
    }

    public function test_euro_symbol_amount(): void
    {
        $text = "Rechnung Nr. A-123\nDatum: 10.01.2025\nSumme: €250,00";

        $out = $this->g->guess($text);

        $this->assertSame('A-123', $out['invoice_number']);
        $this->assertSame(250.0, $out['amount']);
        $this->assertSame('EUR', $out['currency_code']);
    }

    public function test_date_with_german_month_name(): void
    {
        $text = "Rechnung Nr. X-99\n15. März 2025\nGesamt: 50,00 EUR";

        $out = $this->g->guess($text);

        $this->assertSame('2025-03-15', $out['issued_at']);
    }

    public function test_date_with_english_month_name(): void
    {
        $text = "Invoice No. 4567\nJanuary 5, 2025\nTotal: 100.00 USD";

        $out = $this->g->guess($text);

        $this->assertSame('2025-01-05', $out['issued_at']);
    }

    public function test_supplier_detected_by_company_suffix(): void
    {
        $text = <<<'TXT'
Rechnung
Hetzner Online GmbH
Industriestr. 25

Rechnungsnr.: H-123456
TXT;

        $out = $this->g->guess($text);

        $this->assertSame('Hetzner Online GmbH', $out['supplier_name']);
    }

    public function test_british_ltd_with_gbp(): void
    {
        $text = <<<'TXT'
Royal Mail Group Ltd.
100 Victoria Embankment, London

Invoice No. RM-2025-0099
Date: 28/02/2025

Total incl. VAT: £342.50 GBP
TXT;

        $out = $this->g->guess($text);

        $this->assertStringContainsString('Royal Mail', (string) $out['supplier_name']);
        $this->assertSame('RM-2025-0099', $out['invoice_number']);
        $this->assertSame('2025-02-28', $out['issued_at']);
        $this->assertSame(342.50, $out['amount']);
        $this->assertSame('GBP', $out['currency_code']);
    }

    public function test_thai_baht_currency(): void
    {
        $text = "Invoice # TH-001\nDate: 2025-01-15\nTotal: 5,000.00 THB";

        $out = $this->g->guess($text);

        $this->assertSame('THB', $out['currency_code']);
        $this->assertSame(5000.0, $out['amount']);
    }

    public function test_belegnummer_format(): void
    {
        $text = "Beleg-Nr.: BLG-2025-0001\nDatum: 03.03.2025\nGesamt 19,99 EUR";

        $out = $this->g->guess($text);

        $this->assertSame('BLG-2025-0001', $out['invoice_number']);
    }

    public function test_gutschrift(): void
    {
        $text = "Gutschrift Nr. GS-2025-007\nDatum: 20.02.2025\nBetrag: 150,00 EUR";

        $out = $this->g->guess($text);

        $this->assertSame('GS-2025-007', $out['invoice_number']);
    }

    public function test_large_german_amount(): void
    {
        $text = "Rechnung Nr. R-99\nDatum: 01.01.2025\nGesamtbetrag: 12.345.678,90 EUR";

        $out = $this->g->guess($text);

        $this->assertSame(12345678.90, $out['amount']);
    }

    public function test_large_us_amount(): void
    {
        $text = "Invoice # US-1\nDate: 2025-01-01\nGrand total: $1,234,567.89 USD";

        $out = $this->g->guess($text);

        $this->assertSame(1234567.89, $out['amount']);
    }

    public function test_supports_zero_decimal_currency_amounts(): void
    {
        $text = "Invoice No. JPY-1\nInvoice Date: 2025-01-01\nTotal amount: JPY 128000";

        $out = $this->g->guess($text);

        $this->assertSame('JPY', $out['currency_code']);
        $this->assertSame(128000.0, $out['amount']);
    }

    public function test_supports_chf_apostrophe_separator(): void
    {
        $text = "Invoice No. CH-1\nDate: 2025-03-12\nGrand total: CHF 1'234.50";

        $out = $this->g->guess($text);

        $this->assertSame('CHF', $out['currency_code']);
        $this->assertSame(1234.50, $out['amount']);
    }

    public function test_detects_major_currency_codes_beyond_defaults(): void
    {
        $text = "Invoice Number: AE-884\nInvoice date: 2025-02-20\nAmount due: 7,540.75 AED";

        $out = $this->g->guess($text);

        $this->assertSame('AED', $out['currency_code']);
        $this->assertSame(7540.75, $out['amount']);
    }

    public function test_skips_irrelevant_lines_for_supplier(): void
    {
        $text = <<<'TXT'
Rechnung

IBAN: DE89 3704 0044 0532 0130 00
www.example.com
Tax ID: DE123456789

CloudService GmbH
Musterweg 7, 80331 München

Rechnungsnr.: CS-2025-100
TXT;

        $out = $this->g->guess($text);

        $this->assertSame('CloudService GmbH', $out['supplier_name']);
    }

    public function test_plausible_date_preferred_over_far_future(): void
    {
        $text = "Invoice # T-1\n01.01.2000\n15.03.2025\nTotal: 10,00 EUR";

        $out = $this->g->guess($text);

        $this->assertSame('2025-03-15', $out['issued_at']);
    }
}
