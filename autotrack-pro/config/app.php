<?php
declare(strict_types=1);

/**
 * Configuración general de AutoTrack Pro y cargador nativo de archivo .env.
 */

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', BASE_PATH . '/public');
}

if (!defined('TEMPLATES_PATH')) {
    define('TEMPLATES_PATH', BASE_PATH . '/templates');
}

if (!defined('LANG_PATH')) {
    define('LANG_PATH', BASE_PATH . '/lang');
}

/**
 * Lee un archivo .env simple (CLAVE=VALOR) e inyecta sus valores en $_ENV y putenv.
 */
function loadEnvFile(string $filePath): void
{
    if (!is_file($filePath) || !is_readable($filePath)) {
        return;
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $separatorPos = strpos($trimmed, '=');
        if ($separatorPos === false) {
            continue;
        }

        $key = trim(substr($trimmed, 0, $separatorPos));
        $value = trim(substr($trimmed, $separatorPos + 1));

        // Eliminar comillas simples o dobles envolventes
        if (
            strlen($value) >= 2 &&
            (
                ($value[0] === '"' && $value[strlen($value) - 1] === '"') ||
                ($value[0] === "'" && $value[strlen($value) - 1] === "'")
            )
        ) {
            $value = substr($value, 1, -1);
        }

        if ($key !== '' && !array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
}

/**
 * Obtiene una variable de entorno con valor por defecto.
 */
function env(string $key, ?string $default = null): ?string
{
    if (array_key_exists($key, $_ENV)) {
        return (string) $_ENV[$key];
    }

    $val = getenv($key);
    if ($val !== false) {
        return (string) $val;
    }

    return $default;
}

// Cargar archivo .env desde la raíz privada del proyecto
loadEnvFile(BASE_PATH . '/.env');

define('APP_ENV', env('APP_ENV', 'production'));
define('APP_NAME', env('APP_NAME', 'AutoTrack Pro'));
define('APP_TIMEZONE', env('APP_TIMEZONE', 'America/Mexico_City'));
define('ITEMS_PER_PAGE', 10);

date_default_timezone_set(APP_TIMEZONE);

if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}