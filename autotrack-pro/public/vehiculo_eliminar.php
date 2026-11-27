<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/repositories/VehicleRepository.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash_message('warning', t('alerts.method_not_allowed'));
    redirect(base_url('index.php'));
}

$submittedToken = (string) ($_POST['csrf_token'] ?? '');
if (!verify_csrf_token($submittedToken)) {
    set_flash_message('danger', t('alerts.csrf_invalid'));
    redirect(base_url('index.php'));
}

$vehicleId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if ($vehicleId === false || $vehicleId <= 0) {
    set_flash_message('danger', t('alerts.invalid_record_id'));
    redirect(base_url('index.php'));
}

try {
    $pdo = get_db_connection();
    $vehicleRepo = new VehicleRepository($pdo);
    $existing = $vehicleRepo->findById($vehicleId);

    if ($existing === null) {
        set_flash_message('warning', t('alerts.record_not_found'));
        redirect(base_url('index.php'));
    }

    $deleted = $vehicleRepo->delete($vehicleId);
    if ($deleted) {
        set_flash_message(
            'success',
            t('vehicles.deleted_success', ['plate' => (string) $existing['license_plate']])
        );
    } else {
        set_flash_message('warning', t('alerts.record_not_found'));
    }
} catch (PDOException $ex) {
    error_log('[VehicleDelete] PDO error: ' . $ex->getMessage());
    set_flash_message('danger', t('alerts.database_error'));
}

redirect(base_url('index.php'));