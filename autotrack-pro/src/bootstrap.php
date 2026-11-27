<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/i18n.php';

startSecureSession();
getCurrentLang();

// Catálogos de dominio compartidos entre backend (validación) y frontend (selects/radios)
const VEHICLE_MAKES = [
    'BMW',
    'BYD',
    'Chevrolet',
    'Ford',
    'Honda',
    'Hyundai',
    'Kia',
    'Mazda',
    'Nissan',
    'Tesla',
    'Toyota',
    'Volkswagen',
];

const FUEL_TYPES = ['gasolina', 'diesel', 'hibrido', 'electrico', 'glp'];
const VEHICLE_STATUSES = ['en_espera', 'en_reparacion', 'listo', 'entregado'];
const SERVICE_TYPES = ['preventivo', 'correctivo', 'diagnostico', 'frenos', 'suspension', 'electrico', 'carroceria'];
const ORDER_STATUSES = ['pendiente', 'en_proceso', 'completada', 'cancelada'];

/**
 * Devuelve clases de badge de Bootstrap 5 según el estado del vehículo.
 */
function vehicleStatusBadgeClass(string $estado): string
{
    return match ($estado) {
        'en_espera'     => 'text-bg-warning',
        'en_reparacion' => 'text-bg-primary',
        'listo'         => 'text-bg-success',
        'entregado'     => 'text-bg-secondary',
        default         => 'text-bg-light',
    };
}

/**
 * Devuelve clases de badge de Bootstrap 5 según el estado de una orden de mantenimiento.
 */
function orderStatusBadgeClass(string $estado): string
{
    return match ($estado) {
        'pendiente'  => 'text-bg-warning',
        'en_proceso' => 'text-bg-info',
        'completada' => 'text-bg-success',
        'cancelada'  => 'text-bg-danger',
        default      => 'text-bg-secondary',
    };
}

/**
 * Devuelve un icono de Bootstrap Icons representativo del tipo de combustible.
 */
function fuelTypeIcon(string $fuel): string
{
    return match ($fuel) {
        'electrico' => 'bi-lightning-charge-fill text-info',
        'hibrido'   => 'bi-ev-front-fill text-success',
        'diesel'    => 'bi-fuel-pump-diesel-fill text-warning',
        'glp'       => 'bi-fire text-danger',
        default     => 'bi-fuel-pump-fill text-secondary',
    };
}