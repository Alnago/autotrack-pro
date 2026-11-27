<?php
declare(strict_types=1);

/**
 * Construye la URL actual sustituyendo únicamente el parámetro `lang`
 * para mantener filtros, búsqueda y página activa al alternar idioma.
 */
$buildLangUrl = static function (string $targetLang): string {
    $currentPath = strtok((string) ($_SERVER['REQUEST_URI'] ?? '/'), '?') ?: '/';
    $queryParams = $_GET;
    $queryParams['lang'] = $targetLang;
    return $currentPath . '?' . http_build_query($queryParams);
};

$activeLang = current_lang();
?>
<header class="sticky-top">
    <nav class="navbar navbar-expand-lg app-navbar border-bottom" aria-label="<?= e(t('a11y.main_navigation')) ?>">
        <div class="container-xl">
            <!-- Marca e identidad visual -->
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?= e(base_url('index.php')) ?>">
                <span class="brand-badge d-inline-flex align-items-center justify-content-center">
                    <i class="bi bi-wrench-adjustable-circle-fill" aria-hidden="true"></i>
                </span>
                <span class="d-flex flex-column lh-1">
                    <span class="brand-title"><?= e(t('app.name')) ?></span>
                    <small class="brand-subtitle fw-normal"><?= e(t('app.short_desc')) ?></small>
                </span>
            </a>

            <!-- Botón hamburguesa móvil -->
            <button class="navbar-toggler border-0 shadow-none"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#mainNavbarCollapse"
                    aria-controls="mainNavbarCollapse"
                    aria-expanded="false"
                    aria-label="<?= e(t('a11y.toggle_navigation')) ?>">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbarCollapse">
                <!-- Enlaces principales -->
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link d-flex align-items-center gap-2 <?= $currentNav === 'vehicles' ? 'active' : '' ?>"
                           <?= $currentNav === 'vehicles' ? 'aria-current="page"' : '' ?>
                           href="<?= e(base_url('index.php')) ?>">
                            <i class="bi bi-car-front-fill" aria-hidden="true"></i>
                            <span><?= e(t('nav.vehicles')) ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link d-flex align-items-center gap-2 <?= $currentNav === 'join_report' ? 'active' : '' ?>"
                           <?= $currentNav === 'join_report' ? 'aria-current="page"' : '' ?>
                           href="<?= e(base_url('maintenance.php')) ?>">
                            <i class="bi bi-clipboard2-pulse-fill" aria-hidden="true"></i>
                            <span><?= e(t('nav.maintenance_join')) ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link d-flex align-items-center gap-2 <?= $currentNav === 'create' ? 'active' : '' ?>"
                           <?= $currentNav === 'create' ? 'aria-current="page"' : '' ?>
                           href="<?= e(base_url('vehicle_form.php')) ?>">
                            <i class="bi bi-plus-circle-fill" aria-hidden="true"></i>
                            <span><?= e(t('nav.new_vehicle')) ?></span>
                        </a>
                    </li>
                </ul>

                <!-- Controles globales: Idioma (ES/EN) y Tema (Claro/Oscuro) -->
                <div class="d-flex align-items-center gap-2 pt-2 pt-lg-0 border-top border-lg-0 nav-utility-bar">
                    <!-- Selector de idioma bilingüe -->
                    <div class="btn-group btn-group-sm lang-switcher"
                         role="group"
                         aria-label="<?= e(t('a11y.language_selector')) ?>">
                        <a href="<?= e($buildLangUrl('es')) ?>"
                           class="btn <?= $activeLang === 'es' ? 'btn-accent active' : 'btn-outline-secondary' ?>"
                           hreflang="es"
                           <?= $activeLang === 'es' ? 'aria-current="true"' : '' ?>
                           title="<?= e(t('lang.spanish')) ?>">
                            <i class="bi bi-translate me-1" aria-hidden="true"></i>ES
                        </a>
                        <a href="<?= e($buildLangUrl('en')) ?>"
                           class="btn <?= $activeLang === 'en' ? 'btn-accent active' : 'btn-outline-secondary' ?>"
                           hreflang="en"
                           <?= $activeLang === 'en' ? 'aria-current="true"' : '' ?>
                           title="<?= e(t('lang.english')) ?>">
                            EN
                        </a>
                    </div>

                    <!-- Interruptor de tema Claro / Oscuro -->
                    <button type="button"
                            id="themeToggleBtn"
                            class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-2 theme-toggle-btn"
                            aria-pressed="false"
                            aria-label="<?= e(t('theme.toggle')) ?>"
                            title="<?= e(t('theme.toggle')) ?>">
                        <i id="themeToggleIcon" class="bi bi-moon-stars-fill" aria-hidden="true"></i>
                        <span id="themeToggleText" class="d-lg-none d-xl-inline small fw-medium">
                            <?= e(t('theme.dark')) ?>
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </nav>
</header>