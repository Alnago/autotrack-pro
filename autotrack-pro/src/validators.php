<?php
declare(strict_types=1);

/**
 * Validación estricta en servidor para creación y edición de vehículos.
 */
final class VehicleValidator
{
    /**
     * Sanitiza y valida los datos provenientes de $_POST.
     *
     * @param array<string, mixed> $input
     * @return array{data: array<string, mixed>, errors: array<string, string>}
     */
    public static function validate(
        array $input,
        VehicleRepository $repository,
        ?int $editingId = null
    ): array {
        $data = [
            'license_plate' => strtoupper(trim((string) ($input['license_plate'] ?? ''))),
            'vin'           => strtoupper(trim((string) ($input['vin'] ?? ''))),
            'brand'         => trim((string) ($input['brand'] ?? '')),
            'model'         => trim((string) ($input['model'] ?? '')),
            'model_year'    => trim((string) ($input['model_year'] ?? '')),
            'fuel_type'     => trim((string) ($input['fuel_type'] ?? '')),
            'transmission'  => trim((string) ($input['transmission'] ?? '')),
            'mileage_km'    => trim((string) ($input['mileage_km'] ?? '')),
            'entry_date'    => trim((string) ($input['entry_date'] ?? '')),
            'owner_name'    => trim((string) ($input['owner_name'] ?? '')),
            'owner_phone'   => trim((string) ($input['owner_phone'] ?? '')),
            'status'        => trim((string) ($input['status'] ?? '')),
            'has_warranty'  => isset($input['has_warranty']) && (string) $input['has_warranty'] === '1' ? 1 : 0,
            'notes'         => trim((string) ($input['notes'] ?? '')),
        ];

        $errors = [];
        $maxYear = (int) date('Y') + 1;

        // 1. Placa
        if ($data['license_plate'] === '') {
            $errors['license_plate'] = t('validation.required');
        } elseif (!preg_match('/^[A-Z0-9][A-Z0-9-]{3,10}[A-Z0-9]$/', $data['license_plate'])) {
            $errors['license_plate'] = t('validation.invalid_plate');
        } elseif ($repository->existsByUniqueField('license_plate', $data['license_plate'], $editingId)) {
            $errors['license_plate'] = t('validation.duplicate_plate');
        }

        // 2. VIN (17 caracteres estándar ISO 3779, sin I, O, Q)
        if ($data['vin'] === '') {
            $errors['vin'] = t('validation.required');
        } elseif (!preg_match('/^[A-HJ-NPR-Z0-9]{17}$/', $data['vin'])) {
            $errors['vin'] = t('validation.invalid_vin');
        } elseif ($repository->existsByUniqueField('vin', $data['vin'], $editingId)) {
            $errors['vin'] = t('validation.duplicate_vin');
        }

        // 3. Marca
        if ($data['brand'] === '') {
            $errors['brand'] = t('validation.required');
        } elseif (mb_strlen($data['brand']) < 2 || mb_strlen($data['brand']) > 60) {
            $errors['brand'] = t('validation.length_between', ['min' => 2, 'max' => 60]);
        }

        // 4. Modelo
        if ($data['model'] === '') {
            $errors['model'] = t('validation.required');
        } elseif (mb_strlen($data['model']) < 1 || mb_strlen($data['model']) > 60) {
            $errors['model'] = t('validation.length_between', ['min' => 1, 'max' => 60]);
        }

        // 5. Año del modelo
        if ($data['model_year'] === '') {
            $errors['model_year'] = t('validation.required');
        } elseif (filter_var($data['model_year'], FILTER_VALIDATE_INT) === false) {
            $errors['model_year'] = t('validation.invalid_year', ['max' => $maxYear]);
        } else {
            $yearInt = (int) $data['model_year'];
            if ($yearInt < 1950 || $yearInt > $maxYear) {
                $errors['model_year'] = t('validation.invalid_year', ['max' => $maxYear]);
            }
        }

        // 6. Combustible (ENUM)
        if (!in_array($data['fuel_type'], VehicleRepository::VALID_FUEL_TYPES, true)) {
            $errors['fuel_type'] = t('validation.invalid_option');
        }

        // 7. Transmisión (ENUM)
        if (!in_array($data['transmission'], VehicleRepository::VALID_TRANSMISSIONS, true)) {
            $errors['transmission'] = t('validation.invalid_option');
        }

        // 8. Kilometraje
        if ($data['mileage_km'] === '') {
            $errors['mileage_km'] = t('validation.required');
        } elseif (filter_var($data['mileage_km'], FILTER_VALIDATE_INT) === false || (int) $data['mileage_km'] < 0 || (int) $data['mileage_km'] > 2000000) {
            $errors['mileage_km'] = t('validation.invalid_mileage');
        }

        // 9. Fecha de ingreso (YYYY-MM-DD, no futura)
        if ($data['entry_date'] === '') {
            $errors['entry_date'] = t('validation.required');
        } else {
            $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $data['entry_date']);
            $today = new DateTimeImmutable('today');
            if (!$parsedDate || $parsedDate->format('Y-m-d') !== $data['entry_date']) {
                $errors['entry_date'] = t('validation.invalid_date');
            } elseif ($parsedDate > $today) {
                $errors['entry_date'] = t('validation.date_not_future');
            }
        }

        // 10. Propietario
        if ($data['owner_name'] === '') {
            $errors['owner_name'] = t('validation.required');
        } elseif (mb_strlen($data['owner_name']) < 3 || mb_strlen($data['owner_name']) > 100) {
            $errors['owner_name'] = t('validation.length_between', ['min' => 3, 'max' => 100]);
        }

        // 11. Teléfono
        if ($data['owner_phone'] === '') {
            $errors['owner_phone'] = t('validation.required');
        } elseif (!preg_match('/^[0-9+\-\s()]{7,20}$/', $data['owner_phone'])) {
            $errors['owner_phone'] = t('validation.invalid_phone');
        }

        // 12. Estado (ENUM)
        if (!in_array($data['status'], VehicleRepository::VALID_STATUSES, true)) {
            $errors['status'] = t('validation.invalid_option');
        }

        // 13. Notas (opcional, máximo 1000 caracteres)
        if ($data['notes'] !== '' && mb_strlen($data['notes']) > 1000) {
            $errors['notes'] = t('validation.max_length', ['max' => 1000]);
        }

        return [
            'data'   => $data,
            'errors' => $errors,
        ];
    }
}