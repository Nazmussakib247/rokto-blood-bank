<?php
/**
 * Minimal i18n.
 *
 *   current_lang()          -> 'bn' | 'en' (default 'bn')
 *   t($key, $vars = [])     -> translated string with {placeholder} substitution
 *   te($key, $vars = [])    -> HTML-escaped translation
 *
 * All strings live in lang/bn.php and lang/en.php. An extra file named
 * lang/{lang}.<suffix>.php is still merged on top if you ever add one.
 * The language switcher endpoint is set_lang.php?l=en|bn.
 */

function current_lang(): string
{
    $lang = $_SESSION['lang'] ?? 'bn';
    return in_array($lang, ['bn', 'en'], true) ? $lang : 'bn';
}

/**
 * Build the merged dictionary for a language: base file + any partials.
 */
function load_lang(string $lang): array
{
    static $cache = [];
    if (isset($cache[$lang])) {
        return $cache[$lang];
    }

    $dir  = __DIR__ . '/../lang';
    $dict = [];

    $base = "{$dir}/{$lang}.php";
    if (is_file($base)) {
        $d = require $base;
        if (is_array($d)) {
            $dict = $d;
        }
    }

    // Merge partials like lang/en.p2.php, lang/en.p3.php ... (sorted).
    $partials = glob("{$dir}/{$lang}.*.php") ?: [];
    sort($partials);
    foreach ($partials as $file) {
        $d = require $file;
        if (is_array($d)) {
            $dict = array_merge($dict, $d);
        }
    }

    $cache[$lang] = $dict;
    return $dict;
}

function t(string $key, array $vars = []): string
{
    $dict = load_lang(current_lang());
    if (array_key_exists($key, $dict)) {
        $str = $dict[$key];
    } else {
        $en = load_lang('en');
        $str = $en[$key] ?? $key;
    }

    foreach ($vars as $k => $v) {
        $str = str_replace('{' . $k . '}', (string)$v, $str);
    }
    return $str;
}

function te(string $key, array $vars = []): string
{
    return htmlspecialchars(t($key, $vars), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
