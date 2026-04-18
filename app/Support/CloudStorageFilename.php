<?php

namespace App\Support;

final class CloudStorageFilename
{
    public static function safe(string $filename): string
    {
        $base = basename($filename);
        $sanitized = preg_replace('/[^A-Za-z0-9._\-]+/', '_', $base) ?? $base;

        return $sanitized !== '' ? $sanitized : 'file.bin';
    }
}
