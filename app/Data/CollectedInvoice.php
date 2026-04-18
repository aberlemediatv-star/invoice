<?php

namespace App\Data;

use App\Enums\EInvoiceFormat;
use Carbon\CarbonImmutable;

final class CollectedInvoice
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public string $externalReference,
        public string $invoiceNumber,
        public CarbonImmutable $issuedAt,
        public ?float $amount,
        public string $currencyCode,
        public string $pdfBinary,
        public ?string $xmlBinary = null,
        public ?EInvoiceFormat $einvoiceFormat = null,
        public array $metadata = [],
    ) {}
}
