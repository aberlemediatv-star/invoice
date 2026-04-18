<?php

namespace App\Livewire\Currencies;

use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\IntegrationSetting;
use App\Services\Currency\ExchangeRateSync;
use App\Services\Integrations\IntegrationConfigHydrator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class Index extends Component
{
    public string $code = '';

    public string $currency_name = '';

    public string $symbol = '';

    public int $decimal_places = 2;

    public string $rates_base_code = 'EUR';

    public string $sync_frequency = 'daily';

    public function mount(): void
    {
        $this->rates_base_code = $this->resolveDefaultRatesBaseCode();
        $this->sync_frequency = $this->resolveDefaultSyncFrequency();
    }

    private function resolveDefaultRatesBaseCode(): string
    {
        $fromDb = null;
        if (Schema::hasTable('integration_settings')) {
            $fromDb = IntegrationSetting::query()
                ->where('config_key', 'currency.default_base')
                ->value('value');
        }

        $raw = trim((string) ($fromDb ?: config('currency.default_base', 'EUR')));
        $code = strtoupper(strlen($raw) === 3 ? $raw : '');

        return $code !== '' ? $code : 'EUR';
    }

    private function resolveDefaultSyncFrequency(): string
    {
        $fromDb = null;
        if (Schema::hasTable('integration_settings')) {
            $fromDb = IntegrationSetting::query()
                ->where('config_key', 'currency.sync_frequency')
                ->value('value');
        }

        $raw = strtolower(trim((string) ($fromDb ?: config('currency.sync_frequency', 'daily'))));

        return $raw === 'hourly' ? 'hourly' : 'daily';
    }

    public function save(): void
    {
        $this->validate([
            'code' => ['required', 'string', 'size:3'],
            'currency_name' => ['required', 'string', 'max:64'],
            'symbol' => ['nullable', 'string', 'max:8'],
            'decimal_places' => ['required', 'integer', 'min:0', 'max:8'],
        ]);

        Currency::query()->updateOrCreate(
            ['code' => strtoupper($this->code)],
            [
                'name' => $this->currency_name,
                'symbol' => $this->symbol ?: null,
                'decimal_places' => $this->decimal_places,
                'is_active' => true,
            ]
        );

        $this->reset(['code', 'currency_name', 'symbol', 'decimal_places']);
        $this->decimal_places = 2;
    }

    public function toggle(int $id): void
    {
        $c = Currency::query()->findOrFail($id);
        $c->update(['is_active' => ! $c->is_active]);
    }

    public function saveRateSettings(IntegrationConfigHydrator $hydrator): void
    {
        $this->rates_base_code = strtoupper(trim($this->rates_base_code));
        $this->sync_frequency = strtolower(trim($this->sync_frequency));

        $this->validate([
            'rates_base_code' => ['required', 'string', 'size:3', 'exists:currencies,code'],
            'sync_frequency' => ['required', 'string', 'in:daily,hourly'],
        ]);

        IntegrationSetting::query()->updateOrCreate(
            ['config_key' => 'currency.default_base'],
            ['value' => strtoupper($this->rates_base_code)]
        );
        IntegrationSetting::query()->updateOrCreate(
            ['config_key' => 'currency.sync_frequency'],
            ['value' => strtolower($this->sync_frequency)]
        );

        IntegrationConfigHydrator::clearCache();
        $hydrator->hydrate();

        session()->flash('status', __('Exchange-rate settings saved.'));
    }

    public function syncRatesNow(ExchangeRateSync $sync): void
    {
        $base = strtoupper(trim($this->rates_base_code));
        if (strlen($base) !== 3 || ! Currency::query()->where('code', $base)->exists()) {
            $this->addError('rates_base_code', __('Select a valid base currency before syncing.'));

            return;
        }

        $this->rates_base_code = $base;

        $written = $sync->syncLatest($base);
        if ($written === 0) {
            $this->addError(
                'rates_base_code',
                __('No exchange rates were returned. Check FRANKFURTER_URL, outbound HTTPS, and try again.')
            );

            return;
        }

        session()->flash('status', __('Exchange rates synced: :count quotes (base: :base).', [
            'count' => $written,
            'base' => $base,
        ]));
    }

    public function render(): View
    {
        /** @var EloquentCollection<int, Currency> $currencies */
        $currencies = Currency::query()->orderBy('code')->get();
        $currencyNames = $currencies->pluck('name', 'code');

        $baseCode = strtoupper(trim($this->rates_base_code));
        if (strlen($baseCode) !== 3) {
            $baseCode = $this->resolveDefaultRatesBaseCode();
        }

        $latestRateDateRaw = ExchangeRate::query()
            ->where('base_code', $baseCode)
            ->max('rate_date');

        $rates = collect();
        if ($latestRateDateRaw !== null) {
            $latestDate = CarbonImmutable::parse($latestRateDateRaw)->toDateString();
            $rates = ExchangeRate::query()
                ->where('base_code', $baseCode)
                ->whereDate('rate_date', $latestDate)
                ->orderBy('quote_code')
                ->get()
                ->map(function (ExchangeRate $row) use ($currencyNames): array {
                    return [
                        'quote_code' => $row->quote_code,
                        'quote_name' => (string) ($currencyNames[$row->quote_code] ?? $row->quote_code),
                        'rate' => $row->rate,
                        'rate_date' => $row->rate_date?->toDateString(),
                        'source' => $row->source,
                    ];
                });
        }

        return view('livewire.currencies.index', [
            'currencies' => $currencies,
            'rates' => $rates,
            'latestRateDate' => $latestRateDateRaw !== null
                ? CarbonImmutable::parse($latestRateDateRaw)->toDateString()
                : null,
        ]);
    }
}
