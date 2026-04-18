<?php

namespace Tests\Unit;

use App\Enums\EInvoiceFormat;
use App\Services\EInvoice\Parsers\ZatcaXmlParser;
use Tests\TestCase;

class ZatcaXmlParserTest extends TestCase
{
    public function test_parses_zatca_ubl_invoice_fields(): void
    {
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"
         xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"
         xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
  <cbc:CustomizationID>urn:zatca:saudi:invoice:1.0</cbc:CustomizationID>
  <cbc:ProfileID>reporting:1.0</cbc:ProfileID>
  <cbc:ID>KSA-INV-9901</cbc:ID>
  <cbc:IssueDate>2026-04-11</cbc:IssueDate>
  <cac:AccountingSupplierParty>
    <cac:Party>
      <cac:PartyName><cbc:Name>Riyadh Trading Co.</cbc:Name></cac:PartyName>
    </cac:Party>
  </cac:AccountingSupplierParty>
  <cac:LegalMonetaryTotal>
    <cbc:PayableAmount currencyID="SAR">1500.75</cbc:PayableAmount>
  </cac:LegalMonetaryTotal>
</Invoice>
XML;

        $result = app(ZatcaXmlParser::class)->parseXml($xml);

        $this->assertNotNull($result);
        $this->assertTrue($result->recognized);
        $this->assertSame(EInvoiceFormat::Zatca, $result->format);
        $this->assertSame('KSA-INV-9901', $result->invoiceNumber);
        $this->assertSame('2026-04-11', $result->issueDate);
        $this->assertSame('SAR', $result->currency);
        $this->assertSame(1500.75, $result->amount);
        $this->assertSame('Riyadh Trading Co.', $result->sellerName);
    }
}
