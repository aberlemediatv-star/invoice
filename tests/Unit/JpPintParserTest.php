<?php

namespace Tests\Unit;

use App\Enums\EInvoiceFormat;
use App\Services\EInvoice\Parsers\JpPintParser;
use Tests\TestCase;

class JpPintParserTest extends TestCase
{
    public function test_parses_jp_pint_ubl_invoice_fields(): void
    {
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"
         xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"
         xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
  <cbc:CustomizationID>urn:peppol:pint:billing-1@jp-1</cbc:CustomizationID>
  <cbc:ProfileID>urn:peppol:pint:billing</cbc:ProfileID>
  <cbc:ID>JP-INV-2026-77</cbc:ID>
  <cbc:IssueDate>2026-04-11</cbc:IssueDate>
  <cac:AccountingSupplierParty>
    <cac:Party>
      <cac:PartyName><cbc:Name>Tokyo Services KK</cbc:Name></cac:PartyName>
    </cac:Party>
  </cac:AccountingSupplierParty>
  <cac:LegalMonetaryTotal>
    <cbc:PayableAmount currencyID="JPY">198000</cbc:PayableAmount>
  </cac:LegalMonetaryTotal>
</Invoice>
XML;

        $result = app(JpPintParser::class)->parseXml($xml);

        $this->assertNotNull($result);
        $this->assertTrue($result->recognized);
        $this->assertSame(EInvoiceFormat::JpPint, $result->format);
        $this->assertSame('JP-INV-2026-77', $result->invoiceNumber);
        $this->assertSame('2026-04-11', $result->issueDate);
        $this->assertSame('JPY', $result->currency);
        $this->assertSame(198000.0, $result->amount);
        $this->assertSame('Tokyo Services KK', $result->sellerName);
    }
}
