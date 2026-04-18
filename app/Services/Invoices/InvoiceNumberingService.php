<?php

namespace App\Services\Invoices;

use App\Models\Company;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

class InvoiceNumberingService
{
    /**
     * Allocate the next sequential number for an outgoing invoice.
     * Uses a DB lock to prevent gaps under concurrent requests.
     *
     * @return array{invoice_sequence: int, invoice_number: string}
     */
    public function allocateNext(Company $company, int $year): array
    {
        return DB::transaction(function () use ($company, $year) {
            $maxSeq = Invoice::query()
                ->where('company_id', $company->id)
                ->where('invoice_direction', 'ausgang')
                ->whereYear('issued_at', $year)
                ->lockForUpdate()
                ->max('invoice_sequence');

            $nextSeq = ((int) $maxSeq) + 1;

            $settings = is_array($company->settings) ? $company->settings : [];
            $format = (string) ($settings['invoice_number_format'] ?? 'OUT-{YEAR}-{SEQ:5}');

            $number = $this->formatNumber($format, $year, $nextSeq);

            return [
                'invoice_sequence' => $nextSeq,
                'invoice_number' => $number,
            ];
        });
    }

    public function formatNumber(string $format, int $year, int $sequence): string
    {
        $result = str_replace('{YEAR}', (string) $year, $format);

        if (preg_match('/\{SEQ:(\d+)\}/', $result, $m)) {
            $pad = max(1, (int) $m[1]);
            $result = str_replace($m[0], str_pad((string) $sequence, $pad, '0', STR_PAD_LEFT), $result);
        } else {
            $result = str_replace('{SEQ}', (string) $sequence, $result);
        }

        return $result;
    }

    public function previewNext(Company $company, int $year): string
    {
        $maxSeq = Invoice::query()
            ->where('company_id', $company->id)
            ->where('invoice_direction', 'ausgang')
            ->whereYear('issued_at', $year)
            ->max('invoice_sequence');

        $nextSeq = ((int) $maxSeq) + 1;

        $settings = is_array($company->settings) ? $company->settings : [];
        $format = (string) ($settings['invoice_number_format'] ?? 'OUT-{YEAR}-{SEQ:5}');

        return $this->formatNumber($format, $year, $nextSeq);
    }
}
