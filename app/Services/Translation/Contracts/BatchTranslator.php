<?php

namespace App\Services\Translation\Contracts;

interface BatchTranslator
{
    /**
     * @param  array<string, string>  $sourceKeyToEnglish
     * @return array<string, string>  same keys, translated values
     */
    public function translateBatch(array $sourceKeyToEnglish, string $targetLanguageLabel, string $targetLocaleCode): array;

    public static function isConfigured(): bool;

    public static function label(): string;

    public static function id(): string;
}
