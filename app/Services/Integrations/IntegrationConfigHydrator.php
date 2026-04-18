<?php

namespace App\Services\Integrations;

use App\Models\IntegrationSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Merges database-backed integration values into the config repository on each request.
 */
class IntegrationConfigHydrator
{
    private static bool $tableChecked = false;

    private static bool $tableExists = false;

    /** @var array<int, string>|null */
    private static ?array $allowedKeys = null;

    public function hydrate(): void
    {
        if (! self::$tableChecked) {
            self::$tableExists = Schema::hasTable('integration_settings');
            self::$tableChecked = true;
        }

        if (! self::$tableExists) {
            return;
        }

        /** @var array<string, string|null> $settings */
        $settings = Cache::remember('integration_settings', 60, function () {
            return IntegrationSetting::query()
                ->pluck('value', 'config_key')
                ->all();
        });

        $allowed = self::allowedKeys();

        foreach ($settings as $configKey => $rawValue) {
            if ($rawValue === null || $rawValue === '') {
                continue;
            }

            if (! in_array($configKey, $allowed, true)) {
                continue;
            }

            $value = $rawValue;

            if ($configKey === 'sanctum.stateful' && is_string($value)) {
                $value = array_values(array_filter(array_map('trim', explode(',', $value))));
            }

            if ($configKey === 'mail.mailers.smtp.port' && is_numeric($value)) {
                $value = (int) $value;
            }

            if ($configKey === 'services.playwright.enabled') {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $value;
            }

            config([$configKey => $value]);
        }
    }

    /**
     * @return array<int, string>
     */
    public static function allowedKeys(): array
    {
        if (self::$allowedKeys !== null) {
            return self::$allowedKeys;
        }

        $keys = [];
        foreach (config('integration_admin.groups', []) as $group) {
            foreach ($group['fields'] ?? [] as $field) {
                $keys[] = $field['key'];
            }
        }

        return self::$allowedKeys = $keys;
    }

    public static function clearCache(): void
    {
        Cache::forget('integration_settings');
        self::$allowedKeys = null;
    }
}
