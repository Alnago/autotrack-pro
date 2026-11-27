<?php
declare(strict_types=1);

$jsConfig = [
    'lang'       => current_lang(),
    'storageKey' => 'autotrack_theme',
    'i18n'       => [
        'themeLight'           => t('theme.light'),
        'themeDark'            => t('theme.dark'),
        'themeSwitchToLight'   => t('theme.switch_to_light'),
        'themeSwitchToDark'    => t('theme.switch_to_dark'),
        'deleting'             => t('actions.deleting'),
        'saving'               => t('actions.saving'),
        'confirmDeleteDefault' => t('modal.delete_default_item'),
        'toastWarningTitle'    => t('alerts.warning_title'),
        'toastErrorTitle'      => t('alerts.error_title'),
        'toastSuccessTitle'    => t('alerts.success_title'),
        'validation'           => [
            'formInvalid'      => t('validation.form_invalid'),
            'required'         => t('validation.required'),
            'invalidPlate'     => t('validation.invalid_plate'),
            'invalidVin'       => t('validation.invalid_vin'),
            'invalidYear'      => t('validation.invalid_year'),
            'nonNegative'      => t('validation.non_negative'),
            'dateNotFuture'    => t('validation.date_not_future'),
            'minLength'        => t('validation.min_length'),
            'maxLength'        => t('validation.max_length'),
            'invalidEmail'     => t('validation.invalid_email'),
            'invalidPhone'     => t('validation.invalid_phone'),
        ],
    ],
];
?>
        </div><!-- /.container-xl -->
    </main>

    <!-- Modal global de confirmación de eliminación (sin window.confirm) -->
    <div class="modal fade"
         id="deleteConfirmModal"
         tabindex="-1"
         aria-labelledby="deleteConfirmModalLabel"
         aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content app-modal border-0 shadow-lg">
                <div class="modal-header border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <span class="modal-icon-danger d-inline-flex align-items-center justify-content-center">
                            <i class="bi bi-trash3-fill" aria-hidden="true"></i>
                        </span>
                        <h2 class="modal-title fs-5 fw-bold mb-0" id="deleteConfirmModalLabel">
                            <?= e(t('modal.delete_title')) ?>
                        </h2>
                    </div>
                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="<?= e(t('actions.close')) ?>"></button>
                </div>

                <form id="deleteConfirmForm" method="POST" action="" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" id="deleteRecordId" value="">
                    <input type="hidden" name="seq" id="deleteRecordSeq" value="">

                    <div class="modal-body">
                        <p class="mb-2"><?= e(t('modal.delete_prompt')) ?></p>

                        <div class="p-3 rounded-3 delete-target-box mb-3">
                            <div class="small text-body-secondary text-uppercase fw-semibold mb-1">
                                <?= e(t('modal.affected_record')) ?>
                            </div>
                            <div id="deleteRecordLabel" class="fw-semibold font-monospace text-break">
                                —
                            </div>
                        </div>

                        <div id="deleteCascadeWarning" class="alert alert-warning d-none py-2 px-3 mb-0 small d-flex align-items-start gap-2">
                            <i class="bi bi-exclamation-triangle-fill flex-shrink-0 mt-1" aria-hidden="true"></i>
                            <span><?= e(t('modal.delete_cascade_warning')) ?></span>
                        </div>
                    </div>

                    <div class="modal-footer border-top">
                        <button type="button"
                                class="btn btn-outline-secondary"
                                data-bs-dismiss="modal">
                            <i class="bi bi-x-lg me-1" aria-hidden="true"></i>
                            <?= e(t('actions.cancel')) ?>
                        </button>
                        <button type="submit"
                                id="confirmDeleteSubmitBtn"
                                class="btn btn-danger d-inline-flex align-items-center gap-2">
                            <i class="bi bi-trash3-fill" aria-hidden="true"></i>
                            <span><?= e(t('actions.confirm_delete')) ?></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Contenedor dinámico de Toasts de Bootstrap para alertas en cliente -->
    <div id="appToastContainer"
         class="toast-container position-fixed bottom-0 end-0 p-3"
         aria-live="polite"
         aria-atomic="true"></div>

    <!-- Pie de página -->
    <footer class="app-footer border-top py-3 mt-auto">
        <div class="container-xl d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small text-body-secondary">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-wrench-adjustable text-accent" aria-hidden="true"></i>
                <span>
                    <strong><?= e(t('app.name')) ?></strong> &copy; <?= date('Y') ?> &mdash; <?= e(t('footer.rights')) ?>
                </span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="badge text-bg-secondary fw-normal">PHP 8+ &bull; PDO &bull; Bootstrap 5</span>
                <span><?= e(t('footer.secure_mode')) ?></span>
            </div>
        </div>
    </footer>

    <!-- Configuración i18n segura para JavaScript (escapado contra XSS) -->
    <script>
        window.APP_CONFIG = <?= json_encode(
            $jsConfig,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ) ?>;
    </script>

    <!-- Bootstrap 5.3.3 Bundle (incluye Popper) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
            crossorigin="anonymous"></script>

    <!-- Lógica frontend modular -->
    <script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>