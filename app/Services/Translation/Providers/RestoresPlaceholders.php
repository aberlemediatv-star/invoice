<?php

namespace App\Services\Translation\Providers;

/**
 * Shared placeholder-restoration logic for all machine-translation providers.
 *
 * Laravel uses :placeholder syntax. MT engines often mangle, capitalize, or
 * strip them entirely. This trait tries fuzzy restoration first, then appends
 * any placeholders that are still missing so the string never silently drops them.
 */
trait RestoresPlaceholders
{
    protected function restorePlaceholders(string $english, string $translated): string
    {
        preg_match_all('/:[a-zA-Z_]+/', $english, $matches);
        if ($matches[0] === []) {
            return $translated;
        }

        $placeholders = array_unique($matches[0]);

        foreach ($placeholders as $placeholder) {
            if (str_contains($translated, $placeholder)) {
                continue;
            }

            $bare = ltrim($placeholder, ':');
            $mangled = preg_quote($bare, '/');

            // Common MT manglings: added spaces (": count"), capitalized ("Count"), prefixed colon dropped
            $patterns = [
                '/:\s+'.$mangled.'(?!\w)/iu',           // ": count" → ":count"
                '/(?<![:\w])'.$mangled.'(?!\w)/iu',     // "count" → ":count"
            ];

            $restored = false;
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $translated)) {
                    $translated = preg_replace($pattern, $placeholder, $translated, 1) ?? $translated;
                    $restored = true;
                    break;
                }
            }

            if (! $restored && ! str_contains($translated, $placeholder)) {
                $translated = rtrim($translated, ' .').' '.$placeholder;
            }
        }

        return $translated;
    }
}
