<?php

namespace App\Providers;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\ServiceProvider;

class LocalizationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach (config('lang_modules.paths', []) as $segment) {
            $segment = trim((string) $segment, '/');
            if ($segment === '') {
                continue;
            }
            $path = lang_path('modules/'.$segment);
            if (is_dir($path)) {
                Lang::addPath($path);
            }
        }
    }
}
