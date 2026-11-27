<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/repositories/MaintenanceOrderRepository.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash_message('warning', t('alerts.method_not_allowed'));
    redirect(base_url('maintenance.php'));
}

$submittedToken = (string) ($_POST['csrf_token'] ?? '');
if (!verify_csrf_token($submittedToken)) {
    set_flash_message('danger', t('alerts.csrf_invalid'));
    redirect(base_url('maintenance.php'));
}

// Decodificar llave compuesta desde `id` ("vehicle_id:order_seq") o campos individuales
$vehicleId = false;
$orderSeq  = false;

$compositeRaw = trim((string) ($_POST['id'] ?? ''));
if ($compositeRaw !== '' && str_contains($compositeRaw, ':')) {
    $parts = explode(':', $compositeRaw, 2);
    $vehicleId = filter_var($parts[0], FILTER_VALIDATE_INT);
    $orderSeq  = filter_var($parts[1], FILTER_VALIDATE_INT);
} else {
    $vehicleId = filter_var($_POST['vehicle_id'] ?? null, FILTER_VALIDATE_INT);
    $orderSeq  = filter_var($_POST['order_seq'] ?? null, FILTER_VALIDATE_INT);
}

if ($vehicleId === false || $orderSeq === false || $vehicleId <= 0 || $orderSeq <= 0) {
    set_flash_message('danger', t('alerts.invalid_record_id'));
    redirect(base_url('maintenance.php'));
}

try {
    $pdo = get_db_connection();
    $orderRepo = new MaintenanceOrderRepository($pdo);
    $existing = $orderRepo->findByCompositeKey($vehicleId, $orderSeq);

    if ($existing === null) {
        set_flash_message('warning', t('alerts.record_not_found'));
        redirect(base_url('maintenance.php'));
    }

    $deleted = $orderRepo->delete($vehicleId, $orderSeq);
    if ($deleted) {
        $code = sprintf('#%d-%02d', $vehicleId, $orderSeq);
        set_flash_message('success', t('maintenance.deleted_success', ['code' => $code]));
    } else {
        set_flash_message('warning', t('alerts.record_not_found'));
    }
} catch (PDOException $ex) {
    error_log('[MaintenanceDelete] PDO error: ' . $ex->getMessage());
    set_flash_message('danger', t('alerts.database_error'));
}

redirect(base_url('maintenance.php?vehicle_id=' . $vehicleId));