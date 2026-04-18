<?php

namespace App\Services\Translation;

use Illuminate\Support\Facades\File;
use InvalidArgumentException;

class TranslationFileLocator
{
    public const CORE = 'core';

    /**
     * @return array<string, string> slug => human label
     */
    public function moduleOptions(): array
    {
        $out = [
            self::CORE => 'Core (lang/{locale}.json)',
        ];
        foreach (config('lang_modules.paths', []) as $slug) {
            $slug = (string) $slug;
            if ($slug === '') {
                continue;
            }
            $out[$slug] = 'Module: '.$slug.' (lang/modules/'.$slug.')';
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    public function allowedSlugs(): array
    {
        return array_keys($this->moduleOptions());
    }

    /**
     * Absolute path to the JSON file for this module + locale.
     */
    public function path(string $module, string $locale): string
    {
        $locale = $this->assertAllowedLocale($locale);
        $module = $this->assertAllowedModule($module);

        if ($module === self::CORE) {
            return lang_path($locale.'.json');
        }

        return lang_path('modules/'.$module.'/'.$locale.'.json');
    }

    /**
     * @return array<string, string>
     */
    public function load(string $module, string $locale): array
    {
        $path = $this->path($module, $locale);
        if (! File::exists($path)) {
            return [];
        }

        $data = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($data)) {
            return [];
        }

        /** @var array<string, string> $out */
        $out = [];
        foreach ($data as $k => $v) {
            if (is_string($k) && is_string($v)) {
                $out[$k] = $v;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, string>  $strings
     */
    public function save(string $module, string $locale, array $strings): void
    {
        $path = $this->path($module, $locale);
        $this->assertPathInsideLang($path);

        $dir = dirname($path);
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        ksort($strings, SORT_STRING);
        File::put(
            $path,
            json_encode($strings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n"
        );
    }

    public function assertPathInsideLang(string $path): void
    {
        $langReal = realpath(lang_path());
        if ($langReal === false) {
            throw new InvalidArgumentException('Invalid translation path.');
        }

        $normalizedPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        $normalizedLang = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $langReal);

        if ($normalizedPath === $normalizedLang) {
            return;
        }

        $prefix = rtrim($normalizedLang, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        if (! str_starts_with($normalizedPath, $prefix)) {
            throw new InvalidArgumentException('Translation path escapes lang directory.');
        }
    }

    private function assertAllowedLocale(string $locale): string
    {
        $supported = config('app.supported_locales', []);
        if (! in_array($locale, $supported, true)) {
            throw new InvalidArgumentException('Unsupported locale.');
        }

        return $locale;
    }

    private function assertAllowedModule(string $module): string
    {
        if (! in_array($module, $this->allowedSlugs(), true)) {
            throw new InvalidArgumentException('Unknown translation module.');
        }

        return $module;
    }
}
