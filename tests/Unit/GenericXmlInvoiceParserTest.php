<?php

namespace Tests\Unit;

use App\Enums\EInvoiceFormat;
use App\Services\EInvoice\Parsers\GenericXmlInvoiceParser;
use Tests\TestCase;

class GenericXmlInvoiceParserTest extends TestCase
{
    public function test_parses_ubl_invoice_fields(): void
    {
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"
         xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"
         xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
  <cbc:ID>UBL-2026-1001</cbc:ID>
  <cbc:IssueDate>2026-04-11</cbc:IssueDate>
  <cac:AccountingSupplierParty>
    <cac:Party>
      <cac:PartyName><cbc:Name>Global Vendor Ltd</cbc:Name></cac:PartyName>
    </cac:Party>
  </cac:AccountingSupplierParty>
  <cac:LegalMonetaryTotal>
    <cbc:PayableAmount currencyID="EUR">1234.56</cbc:PayableAmount>
  </cac:LegalMonetaryTotal>
</Invoice>
XML;

        $result = app(GenericXmlInvoiceParser::class)->parse($xml);

        $this->assertNotNull($result);
        $this->assertTrue($result->recognized);
        $this->assertSame(EInvoiceFormat::PeppolUbl, $result->format);
        $this->assertSame('UBL-2026-1001', $result->invoiceNumber);
        $this->assertSame('2026-04-11', $result->issueDate);
        $this->assertSame('EUR', $result->currency);
        $this->assertSame(1234.56, $result->amount);
        $this->assertSame('Global Vendor Ltd', $result->sellerName);
    }

    public function test_parses_cfdi_attributes(): void
    {
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4"
    Serie="A" Folio="501" Fecha="2026-04-11T09:15:00" Moneda="MXN" Total="2500.00">
  <cfdi:Emisor Nombre="Proveedor MX SA de CV"/>
</cfdi:Comprobante>
XML;

        $result = app(GenericXmlInvoiceParser::class)->parse($xml);

        $this->assertNotNull($result);
        $this->assertTrue($result->recognized);
        $this->assertSame(EInvoiceFormat::Cfdi, $result->format);
        $this->assertSame('A501', $result->invoiceNumber);
        $this->assertSame('2026-04-11', $result->issueDate);
        $this->assertSame('MXN', $result->currency);
        $this->assertSame(2500.0, $result->amount);
        $this->assertSame('Proveedor MX SA de CV', $result->sellerName);
    }

    public function test_parses_ubl_currency_from_document_currency_code_when_amount_has_no_currency_attr(): void
    {
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"
         xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"
         xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
  <cbc:ID>UBL-2026-1002</cbc:ID>
  <cbc:IssueDate>2026-04-11</cbc:IssueDate>
  <cbc:DocumentCurrencyCode>usd</cbc:DocumentCurrencyCode>
  <cac:AccountingSupplierParty>
    <cac:Party>
      <cac:PartyName><cbc:Name>US Vendor Inc</cbc:Name></cac:PartyName>
    </cac:Party>
  </cac:AccountingSupplierParty>
  <cac:LegalMonetaryTotal>
    <cbc:PayableAmount>1499.95</cbc:PayableAmount>
  </cac:LegalMonetaryTotal>
</Invoice>
XML;

        $result = app(GenericXmlInvoiceParser::class)->parse($xml);

        $this->assertNotNull($result);
        $this->assertSame(EInvoiceFormat::PeppolUbl, $result->format);
        $this->assertSame('USD', $result->currency);
        $this->assertSame(1499.95, $result->amount);
    }

    public function test_detects_currency_from_symbol_in_generic_xml_amount(): void
    {
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<InvoiceDocument>
  <InvoiceNumber>GEN-2026-1</InvoiceNumber>
  <IssueDate>2026-04-12</IssueDate>
  <SupplierName>Fallback Vendor</SupplierName>
  <Total>€ 2.345,67</Total>
</InvoiceDocument>
XML;

        $result = app(GenericXmlInvoiceParser::class)->parse($xml);

        $this->assertNotNull($result);
        $this->assertSame(EInvoiceFormat::None, $result->format);
        $this->assertSame('EUR', $result->currency);
        $this->assertSame(2345.67, $result->amount);
    }
}

