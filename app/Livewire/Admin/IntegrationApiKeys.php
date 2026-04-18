<?php

namespace App\Livewire\Admin;

use App\Models\IntegrationSetting;
use App\Services\Integrations\IntegrationConfigHydrator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class IntegrationApiKeys extends Component
{
    private const SECRET_PLACEHOLDER = '••••••••';

    /**
     * @var array<int, array{key: string, label: string, secret: bool, group: string, group_description: string, value: string, has_stored: bool}>
     */
    public array $rows = [];

    public function mount(): void
    {
        abort_unless(Auth::user()?->hasAnyRole(['admin', 'super-admin']), 403);

        $allSettings = IntegrationSetting::query()
            ->pluck('value', 'config_key')
            ->all();

        foreach (config('integration_admin.groups', []) as $group) {
            foreach ($group['fields'] as $field) {
                $key = $field['key'];
                $isSecret = (bool) ($field['secret'] ?? false);

                $hasStoredValue = array_key_exists($key, $allSettings) && $allSettings[$key] !== null && $allSettings[$key] !== '';

                if ($isSecret) {
                    $initial = $hasStoredValue ? self::SECRET_PLACEHOLDER : '';
                } elseif ($hasStoredValue) {
                    $initial = (string) $allSettings[$key];
                } else {
                    $c = config($key);
                    if (is_bool($c)) {
                        $initial = $c ? 'true' : 'false';
                    } elseif (is_array($c)) {
                        $initial = implode(',', $c);
                    } else {
                        $initial = (string) ($c ?? '');
                    }
                }

                $this->rows[] = [
                    'key' => $key,
                    'label' => $field['label'],
                    'secret' => $isSecret,
                    'group' => $group['label'],
                    'group_description' => (string) ($group['description'] ?? ''),
                    'value' => $initial,
                    'has_stored' => $hasStoredValue,
                ];
            }
        }
    }

    public function save(IntegrationConfigHydrator $hydrator): void
    {
        abort_unless(Auth::user()?->hasAnyRole(['admin', 'super-admin']), 403);

        $submittedKeys = collect($this->rows)->pluck('key')->sort()->values()->all();
        abort_unless($submittedKeys === $this->registryKeyList(), 403);

        $clearedKeys = [];
        $setKeys = [];

        foreach ($this->rows as $index => $row) {
            $key = $row['key'];
            $isSecret = (bool) ($row['secret'] ?? false);
            $val = trim((string) ($this->rows[$index]['value'] ?? ''));

            if ($isSecret && $val === self::SECRET_PLACEHOLDER) {
                continue;
            }

            if ($val === '') {
                $deleted = IntegrationSetting::query()->where('config_key', $key)->delete();
                if ($deleted > 0) {
                    $clearedKeys[] = $key;
                }

                continue;
            }

            IntegrationSetting::query()->updateOrCreate(
                ['config_key' => $key],
                ['value' => $val]
            );
            $setKeys[] = $key;
        }

        IntegrationConfigHydrator::clearCache();
        $hydrator->hydrate();

        activity()
            ->causedBy(Auth::user())
            ->withProperties([
                'set_or_updated' => $setKeys,
                'cleared' => $clearedKeys,
            ])
            ->log('integration_settings_saved');

        session()->flash('status', __('Integration settings saved. They apply immediately on new requests.'));
    }

    /**
     * @return list<string>
     */
    private function registryKeyList(): array
    {
        $keys = [];
        foreach (config('integration_admin.groups', []) as $group) {
            foreach ($group['fields'] as $field) {
                $keys[] = $field['key'];
            }
        }
        sort($keys);

        return $keys;
    }

    public function render(): View
    {
        return view('livewire.admin.integration-api-keys');
    }
}
