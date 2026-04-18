<?php

namespace App\Services\Currency;

use App\Models\Company;
use App\Models\ExchangeRate;
use Carbon\CarbonImmutable;

class InvoiceFxSnapshotService
{
    public function build(Company $company, ?float $amount, string $invoiceCurrencyCode, CarbonImmutable $issuedAt): array
    {
        $company->loadMissing('baseCurrency');
        $baseCode = strtoupper((string) ($company->baseCurrency?->code ?? config('currency.default_base', 'EUR')));
        $invoiceCode = strtoupper(trim($invoiceCurrencyCode));

        $snapshot = [
            'base_currency_code' => strlen($baseCode) === 3 ? $baseCode : null,
            'base_amount' => null,
            'fx_rate' => null,
            'fx_rate_date' => null,
        ];

        if ($amount === null || $snapshot['base_currency_code'] === null || strlen($invoiceCode) !== 3) {
            return $snapshot;
        }

        if ($invoiceCode === $baseCode) {
            $snapshot['base_amount'] = round($amount, 4);
            $snapshot['fx_rate'] = 1.0;
            $snapshot['fx_rate_date'] = $issuedAt->toDateString();

            return $snapshot;
        }

        $rateDate = $issuedAt->toDateString();
        $rateRow = ExchangeRate::query()
            ->where('base_code', $invoiceCode)
            ->where('quote_code', $baseCode)
            ->whereDate('rate_date', $rateDate)
            ->first();

        if ($rateRow === null) {
            $this->sync->syncForDate($invoiceCode, $rateDate, [$baseCode]);
            $rateRow = ExchangeRate::query()
                ->where('base_code', $invoiceCode)
                ->where('quote_code', $baseCode)
                ->whereDate('rate_date', '<=', $rateDate)
                ->orderByDesc('rate_date')
                ->first();
        }

        if ($rateRow === null) {
            return $snapshot;
        }

        $rate = (float) $rateRow->rate;
        $snapshot['fx_rate'] = round($rate, 10);
        $snapshot['fx_rate_date'] = $rateRow->rate_date?->toDateString();
        $snapshot['base_amount'] = round($amount * $rate, 4);

        return $snapshot;
    }

    public function __construct(
        private readonly ExchangeRateSync $sync
    ) {}
}
