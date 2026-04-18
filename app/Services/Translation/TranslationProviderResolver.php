<?php

namespace App\Services\Translation;

use App\Services\Translation\Contracts\BatchTranslator;
use App\Services\Translation\Providers\DeepLTranslator;
use App\Services\Translation\Providers\GoogleFreeTranslator;
use App\Services\Translation\Providers\LingvaTranslator;
use App\Services\Translation\Providers\MyMemoryTranslator;
use RuntimeException;

class TranslationProviderResolver
{
    /** @var array<string, class-string<BatchTranslator>> */
    private const PROVIDERS = [
        'openai' => OpenAiStringTranslator::class,
        'deepl' => DeepLTranslator::class,
        'google-free' => GoogleFreeTranslator::class,
        'lingva' => LingvaTranslator::class,
        'mymemory' => MyMemoryTranslator::class,
    ];

    public static function resolve(?string $preferred = null): BatchTranslator
    {
        if ($preferred !== null && $preferred !== '' && isset(self::PROVIDERS[$preferred])) {
            $class = self::PROVIDERS[$preferred];
            if ($class::isConfigured()) {
                return new $class;
            }
        }

        foreach (self::PROVIDERS as $class) {
            if ($class::isConfigured()) {
                return new $class;
            }
        }

        throw new RuntimeException('No translation provider is available. Configure OPENAI_API_KEY, DEEPL_API_KEY, or use MyMemory (always available).');
    }

    /**
     * Like {@see resolve()} but if a provider id is given, it must exist and be configured (no silent fallback).
     */
    public static function resolveOrFail(?string $preferred): BatchTranslator
    {
        if ($preferred !== null && $preferred !== '') {
            if (! isset(self::PROVIDERS[$preferred])) {
                throw new RuntimeException("Unknown translation provider [{$preferred}].");
            }
            $class = self::PROVIDERS[$preferred];
            if (! $class::isConfigured()) {
                throw new RuntimeException("Translation provider [{$preferred}] is not configured.");
            }

            return new $class;
        }

        return self::resolve(null);
    }

    /**
     * @return array<string, array{id: string, label: string, configured: bool}>
     */
    public static function available(): array
    {
        $out = [];
        foreach (self::PROVIDERS as $id => $class) {
            $out[$id] = [
                'id' => $id,
                'label' => $class::label(),
                'configured' => $class::isConfigured(),
            ];
        }

        return $out;
    }

    public static function defaultId(): string
    {
        foreach (self::PROVIDERS as $id => $class) {
            if ($class::isConfigured()) {
                return $id;
            }
        }

        return 'mymemory';
    }
}
