<?php

namespace App\Services\Invoices;

use App\Data\CollectedInvoice;
use App\Models\Company;
use App\Models\Invoice;

class DuplicateDetector
{
    public function __construct(
        protected float $amountEpsilon = 0.01
    ) {}

    /**
     * Find a likely duplicate invoice (same company, same number, same issue date, same amount).
     */
    public function findFuzzy(Company $company, CollectedInvoice $collected): ?Invoice
    {
        if ($collected->invoiceNumber === '' || $collected->invoiceNumber === null) {
            return null;
        }

        $q = Invoice::query()
            ->where('company_id', $company->id)
            ->where('invoice_number', $collected->invoiceNumber)
            ->whereDate('issued_at', $collected->issuedAt->toDateString());

        if ($collected->amount !== null) {
            $q->whereBetween('amount', [
                $collected->amount - $this->amountEpsilon,
                $collected->amount + $this->amountEpsilon,
            ]);
        } else {
            $q->whereNull('amount');
        }

        return $q->first();
    }
}
