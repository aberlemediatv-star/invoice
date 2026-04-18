<?php

namespace Tests\Unit;

use App\Enums\EInvoiceFormat;
use App\Services\EInvoice\Parsers\EuCiusXmlParser;
use Tests\TestCase;

class EuCiusXmlParserTest extends TestCase
{
    public function test_parses_xrechnung_as_eu_profile(): void
    {
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"
         xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"
         xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
  <cbc:CustomizationID>urn:cen.eu:en16931:2017#compliant#urn:xeinkauf.de:kosit:xrechnung_3.0</cbc:CustomizationID>
  <cbc:ProfileID>urn:fdc:peppol.eu:2017:poacc:billing:01:1.0</cbc:ProfileID>
  <cbc:ID>DE-2026-001</cbc:ID>
  <cbc:IssueDate>2026-04-11</cbc:IssueDate>
  <cac:AccountingSupplierParty>
    <cac:Party>
      <cac:PartyName><cbc:Name>Berlin Vendor GmbH</cbc:Name></cac:PartyName>
    </cac:Party>
  </cac:AccountingSupplierParty>
  <cac:LegalMonetaryTotal>
    <cbc:PayableAmount currencyID="EUR">456.70</cbc:PayableAmount>
  </cac:LegalMonetaryTotal>
</Invoice>
XML;

        $result = app(EuCiusXmlParser::class)->parseXml($xml);

        $this->assertNotNull($result);
        $this->assertTrue($result->recognized);
        $this->assertSame(EInvoiceFormat::PeppolUbl, $result->format);
        $this->assertSame('DE', $result->meta['country']);
        $this->assertSame('eu', $result->meta['region']);
        $this->assertFalse($result->meta['country_validation']['valid']);
        $this->assertContains('buyer_reference', $result->meta['country_validation']['missing_fields']);
        $this->assertSame('warn', $result->meta['compliance']['tier']);
        $this->assertSame('xrechnung', $result->meta['compliance']['detected_standard']);
        $this->assertIsInt($result->meta['compliance']['quality_score']);
        $this->assertSame('DE-2026-001', $result->invoiceNumber);
        $this->assertSame('2026-04-11', $result->issueDate);
        $this->assertSame('EUR', $result->currency);
        $this->assertSame(456.7, $result->amount);
    }

    public function test_parses_nlcius_as_eu_profile(): void
    {
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"
         xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"
         xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
  <cbc:CustomizationID>urn:cen.eu:en16931:2017#compliant#nlcius</cbc:CustomizationID>
  <cbc:ProfileID>urn:fdc:peppol.eu:2017:poacc:billing:01:1.0</cbc:ProfileID>
  <cbc:ID>NL-2026-1001</cbc:ID>
  <cbc:IssueDate>2026-04-10</cbc:IssueDate>
  <cac:PaymentMeans>
    <cbc:PaymentDueDate>2026-05-10</cbc:PaymentDueDate>
  </cac:PaymentMeans>
  <cac:AccountingSupplierParty>
    <cac:Party>
      <cac:PartyName><cbc:Name>Amsterdam Supplies BV</cbc:Name></cac:PartyName>
      <cac:PartyTaxScheme>
        <cbc:CompanyID>NL123456789B01</cbc:CompanyID>
      </cac:PartyTaxScheme>
    </cac:Party>
  </cac:AccountingSupplierParty>
  <cac:LegalMonetaryTotal>
    <cbc:PayableAmount currencyID="EUR">999.99</cbc:PayableAmount>
  </cac:LegalMonetaryTotal>
</Invoice>
XML;

        $result = app(EuCiusXmlParser::class)->parseXml($xml);

        $this->assertNotNull($result);
        $this->assertTrue($result->recognized);
        $this->assertSame(EInvoiceFormat::PeppolUbl, $result->format);
        $this->assertSame('NL', $result->meta['country']);
        $this->assertTrue($result->meta['country_validation']['valid']);
        $this->assertSame([], $result->meta['country_validation']['missing_fields']);
        $this->assertSame('pass', $result->meta['compliance']['tier']);
        $this->assertSame('nlcius', $result->meta['compliance']['detected_standard']);
        $this->assertSame('NL123456789B01', $result->meta['compliance']['seller_vat_identifier']);
        $this->assertSame('2026-05-10', $result->meta['due_at']);
        $this->assertSame('NL-2026-1001', $result->invoiceNumber);
        $this->assertSame('EUR', $result->currency);
        $this->assertSame(999.99, $result->amount);
    }
}
