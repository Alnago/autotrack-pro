<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/repositories/VehicleRepository.php';
require_once dirname(__DIR__) . '/src/validators/VehicleValidator.php';

$pdo = get_db_connection();
$vehicleRepo = new VehicleRepository($pdo);

// Detectar modo edición vs creación
$rawId = $_GET['id'] ?? ($_POST['id'] ?? null);
$editingId = ($rawId !== null && $rawId !== '')
    ? filter_var($rawId, FILTER_VALIDATE_INT)
    : null;

if ($editingId === false || ($editingId !== null && $editingId <= 0)) {
    set_flash_message('danger', t('alerts.invalid_record_id'));
    redirect(base_url('index.php'));
}

$isEdit = $editingId !== null;
$errors = [];

// Valores por defecto para nuevo registro
$formData = [
    'license_plate' => '',
    'vin'           => '',
    'brand'         => '',
    'model'         => '',
    'model_year'    => date('Y'),
    'fuel_type'     => 'gasoline',
    'transmission'  => 'automatic',
    'mileage_km'    => '0',
    'entry_date'    => date('Y-m-d'),
    'owner_name'    => '',
    'owner_phone'   => '',
    'status'        => 'in_service',
    'has_warranty'  => 0,
    'notes'         => '',
];

// Cargar registro actual si estamos editando
if ($isEdit) {
    $existing = $vehicleRepo->findById($editingId);
    if ($existing === null) {
        set_flash_message('warning', t('alerts.record_not_found'));
        redirect(base_url('index.php'));
    }
    $formData = array_merge($formData, $existing);
}

// Procesamiento de envío POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($submittedToken)) {
        set_flash_message('danger', t('alerts.csrf_invalid'));
        redirect($isEdit ? base_url('vehicle_form.php?id=' . $editingId) : base_url('vehicle_form.php'));
    }

    $validation = VehicleValidator::validate($_POST, $vehicleRepo, $isEdit ? $editingId : null);
    $formData = $validation['data'];
    $errors = $validation['errors'];

    if (empty($errors)) {
        try {
            if ($isEdit) {
                $vehicleRepo->update($editingId, $formData);
                set_flash_message('success', t('vehicles.updated_success', ['plate' => $formData['license_plate']]));
            } else {
                $vehicleRepo->create($formData);
                set_flash_message('success', t('vehicles.created_success', ['plate' => $formData['license_plate']]));
            }
            redirect(base_url('index.php'));
        } catch (PDOException $ex) {
            error_log('[VehicleForm] PDO error: ' . $ex->getMessage());
            set_flash_message('danger', t('alerts.database_error'));
        }
    }
}

$wasSubmitted = $_SERVER['REQUEST_METHOD'] === 'POST';
$fieldStateClass = static function (string $field) use ($errors, $wasSubmitted): string {
    if (isset($errors[$field])) {
        return 'is-invalid';
    }
    return $wasSubmitted ? 'is-valid' : '';
};

$maxYear = (int) date('Y') + 1;
$todayIso = date('Y-m-d');
$pageTitle = $isEdit ? t('vehicles.edit_title') : t('vehicles.create_title');
$currentNav = $isEdit ? 'vehicles' : 'create';

require dirname(__DIR__) . '/src/templates/header.php';
?>

<!-- Encabezado -->
<section class="page-header-banner mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <div>
        <h1 class="h3 fw-bold mb-1 d-flex align-items-center gap-2">
            <i class="bi <?= $isEdit ? 'bi-pencil-square' : 'bi-plus-circle-fill' ?> text-accent" aria-hidden="true"></i>
            <span><?= e($pageTitle) ?></span>
        </h1>
        <p class="text-body-secondary mb-0 small">
            <?= e($isEdit ? t('vehicles.edit_subtitle', ['plate' => (string) $formData['license_plate']]) : t('vehicles.create_subtitle')) ?>
        </p>
    </div>
    <a href="<?= e(base_url('index.php')) ?>" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        <span><?= e(t('actions.back_to_list')) ?></span>
    </a>
</section>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger d-flex align-items-start gap-2 app-alert mb-4" role="alert">
        <i class="bi bi-exclamation-octagon-fill fs-5 flex-shrink-0 mt-1" aria-hidden="true"></i>
        <div>
            <strong><?= e(t('validation.server_error_heading')) ?></strong>
            <div class="small"><?= e(t('validation.form_invalid')) ?></div>
        </div>
    </div>
<?php endif; ?>

<div class="card app-card">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <span class="fw-semibold d-flex align-items-center gap-2">
            <i class="bi bi-card-checklist text-accent" aria-hidden="true"></i>
            <?= e(t('vehicles.form_section_title')) ?>
        </span>
        <span class="small text-body-secondary">
            <span class="required-asterisk">*</span> <?= e(t('validation.required_hint')) ?>
        </span>
    </div>

    <div class="card-body p-4">
        <form method="POST"
              action="<?= e($isEdit ? base_url('vehicle_form.php?id=' . $editingId) : base_url('vehicle_form.php')) ?>"
              class="needs-validation"
              novalidate>
            <?= csrf_field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= e((string) $editingId) ?>">
            <?php endif; ?>

            <!-- Bloque 1: Identificación del vehículo -->
            <h2 class="h6 text-uppercase text-body-secondary fw-bold mb-3 pb-2 border-bottom">
                <i class="bi bi-upc-scan me-1 text-accent" aria-hidden="true"></i>
                <?= e(t('vehicles.group_identification')) ?>
            </h2>

            <div class="row g-3 mb-4">
                <!-- Campo 1: Placa -->
                <div class="col-md-4">
                    <label for="license_plate" class="form-label fw-medium">
                        <?= e(t('fields.license_plate')) ?><span class="required-asterisk">*</span>
                    </label>
                    <input type="text"
                           id="license_plate"
                           name="license_plate"
                           class="form-control font-monospace-code <?= e($fieldStateClass('license_plate')) ?>"
                           value="<?= e((string) $formData['license_plate']) ?>"
                           placeholder="JLM-482-A"
                           minlength="5"
                           maxlength="12"
                           data-validate="plate"
                           data-uppercase="true"
                           required>
                    <div class="invalid-feedback"><?= e($errors['license_plate'] ?? t('validation.invalid_plate')) ?></div>
                </div>

                <!-- Campo 2: VIN -->
                <div class="col-md-8">
                    <label for="vin" class="form-label fw-medium">
                        <?= e(t('fields.vin')) ?><span class="required-asterisk">*</span>
                    </label>
                    <input type="text"
                           id="vin"
                           name="vin"
                           class="form-control font-monospace-code <?= e($fieldStateClass('vin')) ?>"
                           value="<?= e((string) $formData['vin']) ?>"
                           placeholder="1HGCM82633A004352"
                           minlength="17"
                           maxlength="17"
                           data-validate="vin"
                           data-uppercase="true"
                           required>
                    <div class="invalid-feedback"><?= e($errors['vin'] ?? t('validation.invalid_vin')) ?></div>
                </div>

                <!-- Campo 3: Marca -->
                <div class="col-md-5">
                    <label for="brand" class="form-label fw-medium">
                        <?= e(t('fields.brand')) ?><span class="required-asterisk">*</span>
                    </label>
                    <input type="text"
                           id="brand"
                           name="brand"
                           list="brandSuggestions"
                           class="form-control <?= e($fieldStateClass('brand')) ?>"
                           value="<?= e((string) $formData['brand']) ?>"
                           placeholder="<?= e(t('placeholders.brand')) ?>"
                           minlength="2"
                           maxlength="60"
                           required>
                    <datalist id="brandSuggestions">
                        <option value="Toyota"></option>
                        <option value="Honda"></option>
                        <option value="Nissan"></option>
                        <option value="Volkswagen"></option>
                        <option value="Ford"></option>
                        <option value="Chevrolet"></option>
                        <option value="Mazda"></option>
                        <option value="Kia"></option>
                        <option value="Hyundai"></option>
                        <option value="BMW"></option>
                    </datalist>
                    <div class="invalid-feedback"><?= e($errors['brand'] ?? t('validation.required')) ?></div>
                </div>

                <!-- Campo 4: Modelo -->
                <div class="col-md-5">
                    <label for="model" class="form-label fw-medium">
                        <?= e(t('fields.model')) ?><span class="required-asterisk">*</span>
                    </label>
                    <input type="text"
                           id="model"
                           name="model"
                           class="form-control <?= e($fieldStateClass('model')) ?>"
                           value="<?= e((string) $formData['model']) ?>"
                           placeholder="<?= e(t('placeholders.model')) ?>"
                           minlength="1"
                           maxlength="60"
                           required>
                    <div class="invalid-feedback"><?= e($errors['model'] ?? t('validation.required')) ?></div>
                </div>

                <!-- Campo 5: Año -->
                <div class="col-md-2">
                    <label for="model_year" class="form-label fw-medium">
                        <?= e(t('fields.model_year')) ?><span class="required-asterisk">*</span>
                    </label>
                    <input type="number"
                           id="model_year"
                           name="model_year"
                           class="form-control <?= e($fieldStateClass('model_year')) ?>"
                           value="<?= e((string) $formData['model_year']) ?>"
                           min="1950"
                           max="<?= e((string) $maxYear) ?>"
                           data-validate="year"
                           required>
                    <div class="invalid-feedback"><?= e($errors['model_year'] ?? t('validation.invalid_year', ['max' => $maxYear])) ?></div>
                </div>
            </div>

            <!-- Bloque 2: Especificaciones técnicas -->
            <h2 class="h6 text-uppercase text-body-secondary fw-bold mb-3 pb-2 border-bottom">
                <i class="bi bi-gear-wide-connected me-1 text-accent" aria-hidden="true"></i>
                <?= e(t('vehicles.group_specs')) ?>
            </h2>

            <div class="row g-3 mb-4">
                <!-- Campo 6: Combustible (Select) -->
                <div class="col-md-4">
                    <label for="fuel_type" class="form-label fw-medium">
                        <?= e(t('fields.fuel_type')) ?><span class="required-asterisk">*</span>
                    </label>
                    <select id="fuel_type"
                            name="fuel_type"
                            class="form-select <?= e($fieldStateClass('fuel_type')) ?>"
                            required>
                        <?php foreach (VehicleRepository::VALID_FUEL_TYPES as $fuelOpt): ?>
                            <option value="<?= e($fuelOpt) ?>" <?= $formData['fuel_type'] === $fuelOpt ? 'selected' : '' ?>>
                                <?= e(t('fuel.' . $fuelOpt)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['fuel_type'] ?? t('validation.invalid_option')) ?></div>
                </div>

                <!-- Campo 7: Kilometraje (Number) -->
                <div class="col-md-4">
                    <label for="mileage_km" class="form-label fw-medium">
                        <?= e(t('fields.mileage_km')) ?><span class="required-asterisk">*</span>
                    </label>
                    <div class="input-group has-validation">
                        <input type="number"
                               id="mileage_km"
                               name="mileage_km"
                               class="form-control <?= e($fieldStateClass('mileage_km')) ?>"
                               value="<?= e((string) $formData['mileage_km']) ?>"
                               min="0"
                               max="2000000"
                               step="1"
                               data-validate="non-negative"
                               required>
                        <span class="input-group-text">km</span>
                        <div class="invalid-feedback"><?= e($errors['mileage_km'] ?? t('validation.non_negative')) ?></div>
                    </div>
                </div>

                <!-- Campo 8: Fecha de ingreso (Date) -->
                <div class="col-md-4">
                    <label for="entry_date" class="form-label fw-medium">
                        <?= e(t('fields.entry_date')) ?><span class="required-asterisk">*</span>
                    </label>
                    <input type="date"
                           id="entry_date"
                           name="entry_date"
                           class="form-control <?= e($fieldStateClass('entry_date')) ?>"
                           value="<?= e((string) $formData['entry_date']) ?>"
                           max="<?= e($todayIso) ?>"
                           data-validate="date-not-future"
                           required>
                    <div class="invalid-feedback"><?= e($errors['entry_date'] ?? t('validation.date_not_future')) ?></div>
                </div>

                <!-- Campo 9: Transmisión (Radio buttons) -->
                <div class="col-md-6">
                    <span class="form-label d-block fw-medium">
                        <?= e(t('fields.transmission')) ?><span class="required-asterisk">*</span>
                    </span>
                    <div class="d-flex flex-wrap gap-3 pt-1">
                        <?php foreach (VehicleRepository::VALID_TRANSMISSIONS as $transOpt): ?>
                            <div class="form-check">
                                <input class="form-check-input <?= e(isset($errors['transmission']) ? 'is-invalid' : '') ?>"
                                       type="radio"
                                       name="transmission"
                                       id="trans_<?= e($transOpt) ?>"
                                       value="<?= e($transOpt) ?>"
                                       <?= $formData['transmission'] === $transOpt ? 'checked' : '' ?>
                                       required>
                                <label class="form-check-label" for="trans_<?= e($transOpt) ?>">
                                    <?= e(t('transmission.' . $transOpt)) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (isset($errors['transmission'])): ?>
                        <div class="invalid-feedback d-block"><?= e($errors['transmission']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Campo 10: Estado en taller (Select) -->
                <div class="col-md-6">
                    <label for="status" class="form-label fw-medium">
                        <?= e(t('fields.status')) ?><span class="required-asterisk">*</span>
                    </label>
                    <select id="status"
                            name="status"
                            class="form-select <?= e($fieldStateClass('status')) ?>"
                            required>
                        <?php foreach (VehicleRepository::VALID_STATUSES as $statusOpt): ?>
                            <option value="<?= e($statusOpt) ?>" <?= $formData['status'] === $statusOpt ? 'selected' : '' ?>>
                                <?= e(t('status.' . $statusOpt)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['status'] ?? t('validation.invalid_option')) ?></div>
                </div>
            </div>

            <!-- Bloque 3: Propietario y observaciones -->
            <h2 class="h6 text-uppercase text-body-secondary fw-bold mb-3 pb-2 border-bottom">
                <i class="bi bi-person-vcard me-1 text-accent" aria-hidden="true"></i>
                <?= e(t('vehicles.group_owner')) ?>
            </h2>

            <div class="row g-3 mb-4">
                <!-- Campo 11: Propietario -->
                <div class="col-md-6">
                    <label for="owner_name" class="form-label fw-medium">
                        <?= e(t('fields.owner_name')) ?><span class="required-asterisk">*</span>
                    </label>
                    <input type="text"
                           id="owner_name"
                           name="owner_name"
                           class="form-control <?= e($fieldStateClass('owner_name')) ?>"
                           value="<?= e((string) $formData['owner_name']) ?>"
                           placeholder="<?= e(t('placeholders.owner_name')) ?>"
                           minlength="3"
                           maxlength="100"
                           required>
                    <div class="invalid-feedback"><?= e($errors['owner_name'] ?? t('validation.required')) ?></div>
                </div>

                <!-- Campo 12: Teléfono -->
                <div class="col-md-6">
                    <label for="owner_phone" class="form-label fw-medium">
                        <?= e(t('fields.owner_phone')) ?><span class="required-asterisk">*</span>
                    </label>
                    <input type="tel"
                           id="owner_phone"
                           name="owner_phone"
                           class="form-control <?= e($fieldStateClass('owner_phone')) ?>"
                           value="<?= e((string) $formData['owner_phone']) ?>"
                           placeholder="+52 33 1234 5678"
                           data-validate="phone"
                           maxlength="20"
                           required>
                    <div class="invalid-feedback"><?= e($errors['owner_phone'] ?? t('validation.invalid_phone')) ?></div>
                </div>

                <!-- Campo 13: Garantía vigente (Checkbox Switch) -->
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input"
                               type="checkbox"
                               role="switch"
                               id="has_warranty"
                               name="has_warranty"
                               value="1"
                               <?= (int) $formData['has_warranty'] === 1 ? 'checked' : '' ?>>
                        <label class="form-check-label fw-medium" for="has_warranty">
                            <?= e(t('fields.has_warranty')) ?>
                        </label>
                    </div>
                </div>

                <!-- Campo 14: Notas técnicas (Textarea) -->
                <div class="col-12">
                    <label for="notes" class="form-label fw-medium">
                        <?= e(t('fields.notes')) ?>
                    </label>
                    <textarea id="notes"
                              name="notes"
                              rows="3"
                              maxlength="1000"
                              class="form-control <?= e($fieldStateClass('notes')) ?>"
                              placeholder="<?= e(t('placeholders.notes')) ?>"><?= e((string) $formData['notes']) ?></textarea>
                    <div class="invalid-feedback"><?= e($errors['notes'] ?? t('validation.max_length', ['max' => 1000])) ?></div>
                </div>
            </div>

            <!-- Acciones del formulario -->
            <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                <a href="<?= e(base_url('index.php')) ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-x-lg me-1" aria-hidden="true"></i>
                    <?= e(t('actions.cancel')) ?>
                </a>
                <button type="submit" class="btn btn-accent d-inline-flex align-items-center justify-content-center gap-2 px-4">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <span><?= e($isEdit ? t('actions.save_changes') : t('actions.create_vehicle')) ?></span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php require dirname(__DIR__) . '/src/templates/footer.php'; ?>