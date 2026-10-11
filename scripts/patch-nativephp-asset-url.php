<?php

/**
 * Patches NativePHP Mobile's LaravelEnvironment.kt to use a relative
 * asset URL (/_assets instead of http://127.0.0.1/_assets).
 *
 * Runs automatically after every `composer install` and
 * `composer update`. Idempotent — safe to run repeatedly.
 *
 * Why: the WebView page origin is https://127.0.0.1, but NativePHP's
 * default ASSET_URL uses http://. Chromium blocks the asset request
 * as cross-origin/mixed-content, so JS/CSS never loads and the POS
 * menu renders empty after switching tabs.
 */

$target = __DIR__ . '/../vendor/nativephp/mobile/resources/androidstudio/app/src/main/java/com/nativephp/mobile/bridge/LaravelEnvironment.kt';

if (! file_exists($target)) {
    echo "nativephp/mobile not installed — skipping asset URL patch.\n";
    return;
}

$content = file_get_contents($target);

$search  = '"ASSET_URL" to "http://127.0.0.1/_assets"';
$replace = '"ASSET_URL" to "/_assets"';

if (str_contains($content, $replace)) {
    echo "nativephp asset URL already patched.\n";
    return;
}

if (! str_contains($content, $search)) {
    echo "nativephp asset URL pattern not found — patch may need updating for this version.\n";
    return;
}

$content = str_replace($search, $replace, $content);
file_put_contents($target, $content);

echo "nativephp asset URL patched (/_assets).\n";