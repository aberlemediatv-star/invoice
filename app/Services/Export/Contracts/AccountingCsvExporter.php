<?php

namespace App\Services\Export\Contracts;

use App\Models\Invoice;
use Illuminate\Support\Collection;

interface AccountingCsvExporter
{
    /**
     * @param  Collection<int, Invoice>  $invoices
     */
    public function toCsv(Collection $invoices): string;

    /**
     * File name stem without date suffix (e.g. "xero-bills").
     */
    public function fileStem(): string;
}
