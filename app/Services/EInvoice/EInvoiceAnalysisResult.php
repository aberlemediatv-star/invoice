<?php

namespace App\Services\EInvoice;

use App\Enums\EInvoiceFormat;

final class EInvoiceAnalysisResult
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public bool $recognized,
        public ?EInvoiceFormat $format = null,
        public ?string $invoiceNumber = null,
        public ?string $issueDate = null,
        public ?string $currency = null,
        public ?float $amount = null,
        public ?string $sellerName = null,
        public array $meta = [],
    ) {}
}
