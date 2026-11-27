<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$lang = isset($_GET['lang']) && is_string($_GET['lang']) ? $_GET['lang'] : '';
$returnTo = isset($_GET['return']) && is_string($_GET['return']) ? $_GET['return'] : 'index.php';

if (setLanguage($lang)) {
    setFlash('info', __('flash.lang_changed'));
}

redirect(sanitizeLocalRedirect($returnTo, 'index.php'));