<?php
declare(strict_types=1);

/**
 * Gestor de internacionalización (i18n) para Español (es) e Inglés (en).
 */

const SUPPORTED_LANGUAGES = ['es', 'en'];
const DEFAULT_LANGUAGE = 'es';
const LANG_COOKIE_NAME = 'autotrack_lang';

/**
 * Determina y retorna el idioma activo del usuario.
 */
function getCurrentLang(): string
{
    startSecureSession();

    if (
        isset($_SESSION['lang']) &&
        is_string($_SESSION['lang']) &&
        in_array($_SESSION['lang'], SUPPORTED_LANGUAGES, true)
    ) {
        return $_SESSION['lang'];
    }

    if (
        isset($_COOKIE[LANG_COOKIE_NAME]) &&
        is_string($_COOKIE[LANG_COOKIE_NAME]) &&
        in_array($_COOKIE[LANG_COOKIE_NAME], SUPPORTED_LANGUAGES, true)
    ) {
        $_SESSION['lang'] = $_COOKIE[LANG_COOKIE_NAME];
        return $_SESSION['lang'];
    }

    $_SESSION['lang'] = DEFAULT_LANGUAGE;
    return DEFAULT_LANGUAGE;
}

/**
 * Cambia el idioma activo y lo persiste tanto en sesión como en cookie (30 días).
 */
function setLanguage(string $lang): bool
{
    startSecureSession();

    $normalized = strtolower(trim($lang));
    if (!in_array($normalized, SUPPORTED_LANGUAGES, true)) {
        return false;
    }

    $_SESSION['lang'] = $normalized;

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
    );

    setcookie(LANG_COOKIE_NAME, $normalized, [
        'expires'  => time() + (86400 * 30),
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    return true;
}

/**
 * Carga y cachea el diccionario de traducciones del idioma activo.
 *
 * @return array<string, string>
 */
function loadTranslations(?string $lang = null): array
{
    static $cache = [];

    $targetLang = $lang ?? getCurrentLang();
    if (!in_array($targetLang, SUPPORTED_LANGUAGES, true)) {
        $targetLang = DEFAULT_LANGUAGE;
    }

    if (!isset($cache[$targetLang])) {
        $filePath = LANG_PATH . "/{$targetLang}.php";
        if (is_file($filePath)) {
            $loaded = require $filePath;
            $cache[$targetLang] = is_array($loaded) ? $loaded : [];
        } else {
            $cache[$targetLang] = [];
        }
    }

    return $cache[$targetLang];
}

/**
 * Traduce una clave del diccionario y reemplaza marcadores dinámicos (:clave).
 *
 * @param array<string, string|int|float> $replacements
 */
function __(string $key, array $replacements = []): string
{
    $dictionary = loadTranslations();
    $text = $dictionary[$key] ?? $key;

    if ($replacements !== []) {
        $search = [];
        $replace = [];
        foreach ($replacements as $placeholder => $value) {
            $search[] = ':' . $placeholder;
            $replace[] = (string) $value;
        }
        $text = str_replace($search, $replace, $text);
    }

    return $text;
}