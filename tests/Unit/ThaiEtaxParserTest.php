<?php

namespace Tests\Unit;

use App\Enums\EInvoiceFormat;
use App\Services\EInvoice\Parsers\ThaiEtaxParser;
use Tests\TestCase;

class ThaiEtaxParserTest extends TestCase
{
    public function test_parses_thai_etax_xml_fields(): void
    {
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<etax:TaxInvoice xmlns:etax="https://etax.rd.go.th/etaxinvoice">
  <etax:TaxInvoiceNumber>TH-INV-2026-001</etax:TaxInvoiceNumber>
  <etax:IssueDate>2026-04-11T10:00:00+07:00</etax:IssueDate>
  <etax:SellerName>Bangkok Supplies Co., Ltd.</etax:SellerName>
  <etax:GrandTotalAmount>7890.50</etax:GrandTotalAmount>
  <etax:DocumentCurrencyCode>THB</etax:DocumentCurrencyCode>
</etax:TaxInvoice>
XML;

        $result = app(ThaiEtaxParser::class)->parseXml($xml);

        $this->assertNotNull($result);
        $this->assertTrue($result->recognized);
        $this->assertSame(EInvoiceFormat::ThaiEtax, $result->format);
        $this->assertSame('TH-INV-2026-001', $result->invoiceNumber);
        $this->assertSame('2026-04-11', $result->issueDate);
        $this->assertSame('THB', $result->currency);
        $this->assertSame(7890.5, $result->amount);
        $this->assertSame('Bangkok Supplies Co., Ltd.', $result->sellerName);
    }
}
