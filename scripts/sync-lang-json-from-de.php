<?php

/**
 * Merge all lang/*.json files to contain the same keys as lang/de.json.
 * - en.json: values = keys (English UI).
 * - Other locales: existing translations preserved; missing keys filled from
 *   scripts/data/invoice-ui-fragments.json (translations for keys added after th baseline).
 *
 * Usage: php scripts/sync-lang-json-from-de.php
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$masterPath = $root.'/lang/de.json';
$fragmentsPath = $root.'/scripts/data/invoice-ui-fragments.php';

$master = json_decode(file_get_contents($masterPath), true, 512, JSON_THROW_ON_ERROR);
$fragments = is_file($fragmentsPath) ? require $fragmentsPath : [];

$masterKeys = array_keys($master);
sort($masterKeys);

$paths = glob($root.'/lang/*.json') ?: [];
$enPath = $root.'/lang/en.json';
if (! in_array($enPath, $paths, true)) {
    $paths[] = $enPath;
}

foreach ($paths as $path) {
    $code = basename($path, '.json');

    if ($code === 'de') {
        continue;
    }

    $existing = is_file($path)
        ? json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR)
        : [];

    $merged = [];

    foreach ($masterKeys as $key) {
        if ($code === 'en') {
            $merged[$key] = $key;

            continue;
        }

        $fromFrag = $fragments[$code][$key] ?? null;
        if (is_string($fromFrag) && $fromFrag !== '') {
            $merged[$key] = $fromFrag;

            continue;
        }

        if (array_key_exists($key, $existing)) {
            $merged[$key] = $existing[$key];

            continue;
        }

        $merged[$key] = $key;
    }

    ksort($merged);
    $json = json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
    file_put_contents($path, $json);
}

echo 'Synced '.count($masterKeys)." keys from de.json to all lang/*.json (except de).\n";
