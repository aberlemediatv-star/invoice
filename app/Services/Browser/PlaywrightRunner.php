<?php

namespace App\Services\Browser;

use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Invokes scripts/playwright-runner.mjs when Node + Playwright are installed.
 */
class PlaywrightRunner
{
    public function run(string $url, int $timeoutSeconds = 30): array
    {
        $script = base_path('scripts/playwright-runner.mjs');
        if (! is_file($script)) {
            throw new RuntimeException('Playwright runner script missing.');
        }

        $payload = json_encode(['url' => $url, 'timeout' => $timeoutSeconds * 1000], JSON_THROW_ON_ERROR);

        $result = Process::path(base_path())
            ->timeout($timeoutSeconds + 10)
            ->input($payload)
            ->run(['node', $script]);

        if (! $result->successful()) {
            throw new RuntimeException('Playwright: '.$result->errorOutput());
        }

        $out = json_decode($result->output(), true, 512, JSON_THROW_ON_ERROR);

        return is_array($out) ? $out : [];
    }
}
