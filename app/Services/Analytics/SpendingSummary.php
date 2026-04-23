<?php

namespace App\Services\Analytics;

use App\Enums\InvoiceDirection;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

class SpendingSummary
{
    /**
     * @return array<int, array{month:string, total:float, count:int}>
     */
    public function monthlyTotalsForCompany(int $companyId, ?int $year = null): array
    {
        $year = $year ?? (int) now()->year;

        $driver = DB::connection()->getDriverName();
        $monthExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', issued_at)"
            : "DATE_FORMAT(issued_at, '%Y-%m')";

        return Invoice::query()
            ->select(DB::raw("{$monthExpr} as month"), DB::raw('COALESCE(SUM(amount), 0) as total'), DB::raw('COUNT(*) as count'))
            ->where('company_id', $companyId)
            ->where('invoice_direction', InvoiceDirection::Eingang)
            ->whereNotNull('issued_at')
            ->whereYear('issued_at', $year)
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(fn ($row) => [
                'month' => $row->month,
                'total' => (float) $row->total,
                'count' => (int) $row->count,
            ])
            ->all();
    }

    /**
     * @return array<int, array{supplier:string, total:float, count:int}>
     */
    public function topSuppliers(int $companyId, int $limit = 10, ?int $year = null): array
    {
        return Invoice::query()
            ->select('supplier_name as supplier', DB::raw('COALESCE(SUM(amount), 0) as total'), DB::raw('COUNT(*) as count'))
            ->where('company_id', $companyId)
            ->where('invoice_direction', InvoiceDirection::Eingang)
            ->whereNotNull('supplier_name')
            ->whereNotNull('issued_at')
            ->when($year, fn ($q) => $q->whereYear('issued_at', $year))
            ->groupBy('supplier_name')
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'supplier' => $row->supplier,
                'total' => (float) $row->total,
                'count' => (int) $row->count,
            ])
            ->all();
    }
}
