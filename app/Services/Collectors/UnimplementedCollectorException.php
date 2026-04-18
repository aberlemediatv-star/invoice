<?php

namespace App\Services\Collectors;

use RuntimeException;

/**
 * Thrown when a collector cannot run: not implemented, missing prerequisites, or missing credentials.
 */
class UnimplementedCollectorException extends RuntimeException
{
    public static function forCollector(string $key, string $name): self
    {
        return new self(
            "Collector [{$key}] ({$name}) has no implementation yet. Implement collect() or use an IMAP/API-backed portal type."
        );
    }

    public static function playwrightDisabled(): self
    {
        return new self(
            'Playwright is disabled. Set PLAYWRIGHT_ENABLED=true in .env and install Node + Playwright (see scripts/playwright-session.mjs).'
        );
    }

    public static function missingCredentials(string $detail = 'email and password'): self
    {
        return new self("Portal credentials incomplete: {$detail}.");
    }

    public static function phpExtensionRequired(string $extension): self
    {
        return new self("PHP extension [{$extension}] is required for this collector (enable it in php.ini).");
    }

    public static function apiFailure(string $message): self
    {
        return new self('Collector API request failed: '.$message);
    }
}
