<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class VerifyTranslationJsonCommand extends Command
{
    protected $signature = 'translations:verify-json
                            {--reference=de : Base locale filename in lang/ (without .json)}';

    protected $description = 'Ensure all lang/*.json files share the same keys as the reference file, and locale config is consistent';

    public function handle(): int
    {
        if (! $this->verifyLocaleConfig()) {
            return self::FAILURE;
        }

        if (! $this->verifySupportedLocalesHaveJsonFiles()) {
            return self::FAILURE;
        }

        $refBase = (string) $this->option('reference');
        $refPath = lang_path($refBase.'.json');
        if (! is_file($refPath)) {
            $this->error("Reference file not found: {$refPath}");

            return self::FAILURE;
        }

        $refKeys = $this->sortedKeysFromJsonFile($refPath);
        $files = File::glob(lang_path('*.json'));
        sort($files);

        $ok = true;
        foreach ($files as $path) {
            $name = basename($path);
            $keys = $this->sortedKeysFromJsonFile($path);
            $missing = array_diff($refKeys, $keys);
            $extra = array_diff($keys, $refKeys);
            if ($missing !== [] || $extra !== []) {
                $ok = false;
                $this->error($name);
                foreach ($missing as $k) {
                    $this->line("  missing key: {$k}");
                }
                foreach ($extra as $k) {
                    $this->line("  extra key: {$k}");
                }
            }
        }

        if ($ok) {
            $this->info('All lang/*.json files match keys from '.$refBase.'.json ('.count($refKeys).' keys).');
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return list<string>
     */
    private function sortedKeysFromJsonFile(string $path): array
    {
        $data = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
        $keys = array_keys($data);
        sort($keys);

        return $keys;
    }

    private function verifyLocaleConfig(): bool
    {
        $supported = config('app.supported_locales', []);
        $labels = config('locales.labels', []);
        $fromGroups = collect(config('locales.groups', []))
            ->pluck('locales')
            ->flatten()
            ->all();

        $a = collect($supported)->sort()->values()->all();
        $b = collect($fromGroups)->sort()->values()->all();
        if ($a !== $b) {
            $this->error('config/app.php supported_locales and config/locales.php groups do not list the same locale codes.');
            $this->line('  supported_locales: '.json_encode($a));
            $this->line('  groups (sorted): '.json_encode($b));

            return false;
        }

        foreach ($supported as $code) {
            if (! isset($labels[$code])) {
                $this->error("config/locales.php is missing labels entry for \"{$code}\".");

                return false;
            }
        }

        return true;
    }

    /**
     * Every code in supported_locales must have lang/{code}.json (website + JSON translations).
     */
    private function verifySupportedLocalesHaveJsonFiles(): bool
    {
        $supported = config('app.supported_locales', []);
        $ok = true;
        foreach ($supported as $code) {
            $path = lang_path($code.'.json');
            if (! is_file($path)) {
                $this->error("Missing translation file for supported locale \"{$code}\": {$path}");
                $ok = false;
            }
        }

        return $ok;
    }
}
