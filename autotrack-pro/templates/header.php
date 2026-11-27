<?php
declare(strict_types=1);

/**
 * Plantilla de cabecera global.
 * Variables opcionales esperadas antes de incluir este archivo:
 * - string $pageTitle       Título de la página actual.
 * - string $pageDescription Meta descripción opcional.
 * - string $currentNav      Identificador de sección activa ('vehicles', 'join_report', 'create').
 */

$lang            = current_lang();
$appName         = t('app.name');
$resolvedTitle   = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' | ' . $appName
    : $appName;
$resolvedDesc    = $pageDescription ?? t('app.tagline');
$currentNav      = $currentNav ?? 'vehicles';
$flashMessages   = get_flash_messages();

$alertIconMap = [
    'success' => 'bi-check-circle-fill',
    'danger'  => 'bi-exclamation-octagon-fill',
    'error'   => 'bi-exclamation-octagon-fill',
    'warning' => 'bi-exclamation-triangle-fill',
    'info'    => 'bi-info-circle-fill',
];
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" data-bs-theme="light" class="theme-preload">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($resolvedDesc) ?>">
    <title><?= e($resolvedTitle) ?></title>

    <!-- Script anti-parpadeo: aplica el tema persistido antes de renderizar CSS -->
    <script>
        (function () {
            try {
                var storageKey = 'autotrack_theme';
                var savedTheme = localStorage.getItem(storageKey);
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var activeTheme = (savedTheme === 'dark' || savedTheme === 'light')
                    ? savedTheme
                    : (prefersDark ? 'dark' : 'light');
                document.documentElement.setAttribute('data-bs-theme', activeTheme);
            } catch (err) {
                document.documentElement.setAttribute('data-bs-theme', 'light');
            }
        })();
    </script>

    <!-- Tipografías: Inter (UI) y JetBrains Mono (Placas, VIN, Folios) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.3 y Bootstrap Icons 1.11.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <!-- Estilos personalizados e identidad visual -->
    <link href="<?= e(base_url('assets/css/styles.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

    <!-- Enlace de accesibilidad para saltar navegación -->
    <a class="visually-hidden-focusable skip-link" href="#mainContent">
        <?= e(t('a11y.skip_to_content')) ?>
    </a>

    <?php require __DIR__ . '/navbar.php'; ?>

    <main id="mainContent" class="flex-grow-1 py-4">
        <div class="container-xl">

            <?php if (!empty($flashMessages)): ?>
                <div class="flash-stack mb-4" role="region" aria-live="polite" aria-label="<?= e(t('a11y.notifications')) ?>">
                    <?php foreach ($flashMessages as $flash): ?>
                        <?php
                        $rawType   = (string) ($flash['type'] ?? 'info');
                        $bsType    = $rawType === 'error' ? 'danger' : $rawType;
                        $allowed   = ['success', 'danger', 'warning', 'info'];
                        $bsType    = in_array($bsType, $allowed, true) ? $bsType : 'info';
                        $iconClass = $alertIconMap[$bsType] ?? 'bi-info-circle-fill';
                        $autoClose = $bsType === 'success' ? 'data-auto-dismiss="5500"' : '';
                        ?>
                        <div class="alert alert-<?= e($bsType) ?> alert-dismissible fade show shadow-sm d-flex align-items-start gap-2 app-alert"
                             role="alert" <?= $autoClose ?>>
                            <i class="bi <?= e($iconClass) ?> fs-5 flex-shrink-0 mt-1" aria-hidden="true"></i>
                            <div class="flex-grow-1">
                                <?= e((string) ($flash['message'] ?? '')) ?>
                            </div>
                            <button type="button"
                                    class="btn-close"
                                    data-bs-dismiss="alert"
                                    aria-label="<?= e(t('actions.close')) ?>"></button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>