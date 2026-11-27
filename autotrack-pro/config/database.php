<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

/**
 * Devuelve una instancia única (singleton) de PDO configurada con máxima seguridad.
 *
 * @throws RuntimeException Si no es posible establecer conexión con la base de datos.
 */
function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host    = env('DB_HOST', '127.0.0.1');
    $port    = env('DB_PORT', '3306');
    $dbname  = env('DB_NAME', 'autotrack_db');
    $user    = env('DB_USER', 'root');
    $pass    = env('DB_PASS', '');
    $charset = env('DB_CHARSET', 'utf8mb4');

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $host,
        $port,
        $dbname,
        $charset
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ];

    try {
        $pdo = new PDO($dsn, (string) $user, (string) $pass, $options);
    } catch (PDOException $e) {
        error_log('[AutoTrack DB Error] ' . $e->getMessage());

        if (APP_ENV === 'development' || PHP_SAPI === 'cli') {
            throw new RuntimeException('Error de conexión a la base de datos: ' . $e->getMessage(), 0, $e);
        }

        throw new RuntimeException('No se pudo conectar con el servicio de base de datos. Verifica la configuración.');
    }

    return $pdo;
}