<?php

namespace App\Services\Tax;

use App\Enums\InvoiceDirection;
use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class VatSummaryService
{
    /**
     * @return array{net: float, rows: array<int, array{month:string, amount:float, count:int}>}
     */
    public function summarizeCompanyPeriod(int $companyId, Carbon $from, Carbon $to, InvoiceDirection $direction = InvoiceDirection::Eingang): array
    {
        $driver = DB::connection()->getDriverName();
        $monthExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', issued_at)"
            : "DATE_FORMAT(issued_at, '%Y-%m')";

        $rows = Invoice::query()
            ->select(DB::raw("{$monthExpr} as month"), DB::raw('COALESCE(SUM(amount), 0) as amount'), DB::raw('COUNT(*) as count'))
            ->where('company_id', $companyId)
            ->where('invoice_direction', $direction)
            ->whereNotNull('issued_at')
            ->whereBetween('issued_at', [$from->toDateString(), $to->toDateString()])
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(fn ($row) => [
                'month' => $row->month,
                'amount' => (float) $row->amount,
                'count' => (int) $row->count,
            ])
            ->all();

        $net = 0.0;
        foreach ($rows as $row) {
            $net += $row['amount'];
        }

        return [
            'net' => $net,
            'rows' => $rows,
        ];
    }
}
