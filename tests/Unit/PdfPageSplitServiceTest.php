<?php

namespace Tests\Unit;

use App\Services\Pdf\PdfPageSplitService;
use PHPUnit\Framework\TestCase;

class PdfPageSplitServiceTest extends TestCase
{
    public function test_parse_ranges_accepts_single_pages_and_ranges(): void
    {
        $s = new PdfPageSplitService;

        $this->assertSame([[1, 1], [2, 3], [5, 7]], $s->parseRanges('1, 2-3 ,5-7'));
        $this->assertSame([[4, 4]], $s->parseRanges('4'));
        $this->assertSame([], $s->parseRanges(''));
        $this->assertSame([], $s->parseRanges('   '));
    }

    public function test_parse_ranges_ignores_invalid_parts(): void
    {
        $s = new PdfPageSplitService;

        $this->assertSame([[2, 2]], $s->parseRanges('0, 2, -1'));
        $this->assertSame([], $s->parseRanges('3-1'));
    }
}
