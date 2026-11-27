<?php
declare(strict_types=1);

/**
 * Inicia la sesión PHP con parámetros reforzados contra secuestro y CSRF.
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
    );

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('AUTOTRACK_SESSID');
    session_start();
}

/**
 * Escapa cualquier texto dinámico para salida segura en HTML (Prevención XSS).
 */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Genera o recupera el token CSRF de la sesión actual.
 */
function csrfToken(): string
{
    startSecureSession();

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Imprime el campo oculto HTML con el token CSRF para formularios POST.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Valida el token CSRF recibido en tiempo constante para evitar ataques de temporización.
 */
function verifyCsrfToken(?string $token): bool
{
    startSecureSession();

    if (
        empty($token) ||
        empty($_SESSION['csrf_token']) ||
        !is_string($_SESSION['csrf_token'])
    ) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Verifica que la petición sea POST y contenga un token CSRF válido.
 * En caso contrario registra mensaje de error y redirige.
 */
function requireValidPostAndCsrf(string $redirectUrl = 'index.php'): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        setFlash('danger', __('flash.invalid_method'));
        redirect($redirectUrl);
    }

    $submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : null;

    if (!verifyCsrfToken($submittedToken)) {
        setFlash('danger', __('flash.csrf_invalid'));
        redirect($redirectUrl);
    }
}

/**
 * Registra un mensaje flash cerrable en sesión.
 * Tipos admitidos: success, danger, warning, info.
 */
function setFlash(string $type, string $message): void
{
    startSecureSession();

    $allowedTypes = ['success', 'danger', 'warning', 'info'];
    $safeType = in_array($type, $allowedTypes, true) ? $type : 'info';

    $_SESSION['flash_messages'][] = [
        'type'    => $safeType,
        'message' => $message,
    ];
}

/**
 * Obtiene y limpia todos los mensajes flash pendientes.
 *
 * @return array<int, array{type: string, message: string}>
 */
function consumeFlashes(): array
{
    startSecureSession();

    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);

    return is_array($messages) ? $messages : [];
}

/**
 * Almacena temporalmente errores de validación y valores capturados tras un fallo POST.
 *
 * @param array<string, string> $errors
 * @param array<string, mixed>  $input
 */
function setFormState(array $errors, array $input): void
{
    startSecureSession();
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_old'] = $input;
}

/**
 * Recupera y limpia los errores y valores previos del formulario.
 *
 * @return array{errors: array<string, string>, old: array<string, mixed>}
 */
function consumeFormState(): array
{
    startSecureSession();

    $state = [
        'errors' => is_array($_SESSION['form_errors'] ?? null) ? $_SESSION['form_errors'] : [],
        'old'    => is_array($_SESSION['form_old'] ?? null) ? $_SESSION['form_old'] : [],
    ];

    unset($_SESSION['form_errors'], $_SESSION['form_old']);

    return $state;
}

/**
 * Redirige de forma segura y finaliza la ejecución.
 */
function redirect(string $url): never
{
    $safeUrl = sanitizeLocalRedirect($url);
    header('Location: ' . $safeUrl);
    exit;
}

/**
 * Evita vulnerabilidades de redirección abierta (Open Redirect) permitiendo solo rutas relativas internas.
 */
function sanitizeLocalRedirect(?string $target, string $fallback = 'index.php'): string
{
    if ($target === null) {
        return $fallback;
    }

    $target = trim($target);

    // Rechazar URLs absolutas con esquema, protocolo relativo (//), o saltos de línea (header injection)
    if (
        $target === '' ||
        preg_match('/[\r\n]/', $target) === 1 ||
        str_starts_with($target, '//') ||
        preg_match('/^[a-zA-Z][a-zA-Z0-9+\-.]*:/', $target) === 1
    ) {
        return $fallback;
    }

    return $target;
}

/**
 * Construye una URL preservando o sobrescribiendo parámetros GET de forma segura.
 *
 * @param array<string, string|int|null> $overrides
 */
function buildUrlWithQuery(string $basePath, array $overrides = []): string
{
    $params = $_GET;
    foreach ($overrides as $key => $value) {
        if ($value === null || $value === '') {
            unset($params[$key]);
        } else {
            $params[$key] = (string) $value;
        }
    }

    $query = http_build_query($params);
    return $query !== '' ? "{$basePath}?{$query}" : $basePath;
}