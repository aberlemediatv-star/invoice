<?php

namespace Tests\Unit;

use App\Models\Company;
use App\Services\Invoices\CompanyFromInvoiceMatcher;
use Tests\TestCase;

class CompanyFromInvoiceMatcherTest extends TestCase
{
    public function test_picks_longest_matching_company_name(): void
    {
        $a = new Company(['name' => 'ACME', 'country_code' => 'DE']);
        $b = new Company(['name' => 'ACME Holding GmbH', 'country_code' => 'DE']);

        $matcher = new CompanyFromInvoiceMatcher;
        $text = 'Invoice to ACME Holding GmbH for services.';

        $match = $matcher->matchCompany($text, collect([$a, $b]));

        $this->assertNotNull($match);
        $this->assertSame('ACME Holding GmbH', $match->name);
    }

    public function test_returns_null_when_no_name_appears_in_text(): void
    {
        $company = new Company(['name' => 'Unknown Corp', 'country_code' => 'DE']);

        $matcher = new CompanyFromInvoiceMatcher;
        $match = $matcher->matchCompany('Totally unrelated invoice body.', collect([$company]));

        $this->assertNull($match);
    }
}
