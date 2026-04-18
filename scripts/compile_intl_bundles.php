<?php

declare(strict_types=1);

/**
 * Merge ordered string bundles into lang/{locale}.json using keys from lang/th.json.
 *
 * Usage: php scripts/compile_intl_bundles.php
 */

$basePath = dirname(__DIR__);
$keys = array_keys(json_decode(file_get_contents($basePath.'/lang/th.json'), true));
$locales = ['fr', 'es', 'pt', 'ja', 'ko', 'fil', 'id', 'ms'];

foreach ($locales as $locale) {
    $path = $basePath.'/scripts/bundles/'.$locale.'.php';
    if (! is_file($path)) {
        fwrite(STDERR, "Missing bundle: {$path}\n");
        exit(1);
    }
    /** @var list<string> $values */
    $values = require $path;
    if (count($values) !== count($keys)) {
        fwrite(STDERR, "{$locale}: expected ".count($keys).' strings, got '.count($values)."\n");
        exit(1);
    }
    $out = [];
    foreach ($keys as $i => $key) {
        $out[$key] = $values[$i];
    }
    file_put_contents(
        $basePath.'/lang/'.$locale.'.json',
        json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)."\n"
    );
    echo "Wrote lang/{$locale}.json\n";
}
