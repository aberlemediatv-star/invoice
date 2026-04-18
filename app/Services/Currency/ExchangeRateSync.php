<?php

namespace App\Services\Currency;

use App\Models\ExchangeRate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Syncs daily rates from Frankfurter API (https://www.frankfurter.dev/).
 */
class ExchangeRateSync
{
    /**
     * @return int Number of quote rows written (0 if API error or empty payload)
     */
    public function syncLatest(string $base = 'EUR'): int
    {
        $root = rtrim(config('currency.frankfurter_url', 'https://api.frankfurter.dev/v1'), '/');
        $url = $root.'/latest';

        $response = Http::timeout(15)->get($url, [
            'from' => $base,
        ]);

        return $this->persistResponse($response, $base, 'latest');
    }

    /**
     * @param  array<int, string>|null  $symbols
     * @return int Number of quote rows written (0 if API error or empty payload)
     */
    public function syncForDate(string $base, string $date, ?array $symbols = null): int
    {
        $root = rtrim(config('currency.frankfurter_url', 'https://api.frankfurter.dev/v1'), '/');
        $url = $root.'/'.$date;

        $params = ['from' => strtoupper($base)];
        if ($symbols !== null && $symbols !== []) {
            $params['to'] = implode(',', array_map('strtoupper', $symbols));
        }

        $response = Http::timeout(15)->get($url, $params);

        return $this->persistResponse($response, strtoupper($base), $date);
    }

    private function persistResponse(\Illuminate\Http\Client\Response $response, string $base, string $context): int
    {
        if (! $response->successful()) {
            Log::warning('Frankfurter API request failed', [
                'context' => $context,
                'base' => $base,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return 0;
        }

        $data = $response->json();
        $date = CarbonImmutable::parse($data['date'] ?? now()->toDateString())->toDateString();
        $baseUpper = strtoupper($base);
        $rates = $data['rates'] ?? [];

        $now = now();
        $rows = [];
        foreach ($rates as $quote => $rate) {
            $rows[] = [
                'base_code' => $baseUpper,
                'quote_code' => strtoupper((string) $quote),
                'rate_date' => $date,
                'rate' => $rate,
                'source' => 'frankfurter',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows === []) {
            return 0;
        }

        // upsert avoids SQLite/MySQL unique races and fixes date matching issues that
        // caused updateOrCreate to miss rows (rate_date stored vs lookup mismatch).
        ExchangeRate::query()->upsert(
            $rows,
            ['base_code', 'quote_code', 'rate_date'],
            ['rate', 'source', 'updated_at']
        );

        return count($rows);
    }
}
