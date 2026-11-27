'use strict';

/**
 * AutoTrack Pro — Frontend Controller (ES6+)
 * Gestiona: Tema Claro/Oscuro, Validación de Formularios, Modal CSRF y Toasts.
 */
(() => {
    const CONFIG = window.APP_CONFIG || {};
    const I18N = CONFIG.i18n || {};
    const V_MSG = I18N.validation || {};
    const THEME_STORAGE_KEY = CONFIG.storageKey || 'autotrack_theme';

    /* =========================================================================
       1. Utilidades UI (Toasts dinámicos y escapes)
       ========================================================================= */
    const escapeHtml = (str) => {
        const div = document.createElement('div');
        div.textContent = String(str ?? '');
        return div.innerHTML;
    };

    const showToast = (message, type = 'warning') => {
        const container = document.getElementById('appToastContainer');
        if (!container || typeof bootstrap === 'undefined') {
            return;
        }

        const configMap = {
            success: {
                bgClass: 'text-bg-success',
                icon: 'bi-check-circle-fill',
                title: I18N.toastSuccessTitle || 'Success',
            },
            danger: {
                bgClass: 'text-bg-danger',
                icon: 'bi-exclamation-octagon-fill',
                title: I18N.toastErrorTitle || 'Error',
            },
            warning: {
                bgClass: 'text-bg-warning',
                icon: 'bi-exclamation-triangle-fill',
                title: I18N.toastWarningTitle || 'Warning',
            },
        };

        const meta = configMap[type] || configMap.warning;
        const toastEl = document.createElement('div');
        toastEl.className = `toast align-items-center border-0 shadow ${meta.bgClass}`;
        toastEl.setAttribute('role', 'alert');
        toastEl.setAttribute('aria-live', 'assertive');
        toastEl.setAttribute('aria-atomic', 'true');

        toastEl.innerHTML = `
            <div class="d-flex">
                <div class="toast-body d-flex align-items-start gap-2">
                    <i class="bi ${meta.icon} mt-1 flex-shrink-0" aria-hidden="true"></i>
                    <div>
                        <strong class="d-block small">${escapeHtml(meta.title)}</strong>
                        <span>${escapeHtml(message)}</span>
                    </div>
                </div>
                <button type="button"
                        class="btn-close ${type === 'warning' ? '' : 'btn-close-white'} me-2 m-auto"
                        data-bs-dismiss="toast"
                        aria-label="Close"></button>
            </div>
        `;

        container.appendChild(toastEl);
        const toastInstance = new bootstrap.Toast(toastEl, { delay: 4500 });
        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
        toastInstance.show();
    };

    /* =========================================================================
       2. Controlador de Tema (Claro / Oscuro con persistencia en localStorage)
       ========================================================================= */
    const initThemeController = () => {
        const htmlEl = document.documentElement;
        const toggleBtn = document.getElementById('themeToggleBtn');
        const toggleIcon = document.getElementById('themeToggleIcon');
        const toggleText = document.getElementById('themeToggleText');

        const syncToggleUI = (theme) => {
            if (!toggleBtn) return;

            const isDark = theme === 'dark';
            toggleBtn.setAttribute('aria-pressed', String(isDark));

            const actionLabel = isDark
                ? (I18N.themeSwitchToLight || 'Switch to light theme')
                : (I18N.themeSwitchToDark || 'Switch to dark theme');

            toggleBtn.setAttribute('aria-label', actionLabel);
            toggleBtn.setAttribute('title', actionLabel);

            if (toggleIcon) {
                toggleIcon.className = isDark ? 'bi bi-sun-fill text-warning' : 'bi bi-moon-stars-fill';
            }

            if (toggleText) {
                toggleText.textContent = isDark
                    ? (I18N.themeLight || 'Light')
                    : (I18N.themeDark || 'Dark');
            }
        };

        const applyTheme = (theme, persist = false) => {
            const safeTheme = theme === 'dark' ? 'dark' : 'light';
            htmlEl.setAttribute('data-bs-theme', safeTheme);
            syncToggleUI(safeTheme);

            if (persist) {
                try {
                    localStorage.setItem(THEME_STORAGE_KEY, safeTheme);
                } catch (_err) {
                    // Modo privado sin acceso a localStorage: continuar sin fallar
                }
            }
        };

        // Sincronizar UI con el tema ya aplicado en <head>
        const currentTheme = htmlEl.getAttribute('data-bs-theme') || 'light';
        syncToggleUI(currentTheme);

        // Habilitar transiciones después del primer frame pintado
        requestAnimationFrame(() => {
            htmlEl.classList.remove('theme-preload');
        });

        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                const active = htmlEl.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
                const next = active === 'dark' ? 'light' : 'dark';
                applyTheme(next, true);
            });
        }

        // Respetar cambios del sistema operativo solo si el usuario no fijó preferencia
        if (window.matchMedia) {
            const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
            mediaQuery.addEventListener('change', (event) => {
                try {
                    if (!localStorage.getItem(THEME_STORAGE_KEY)) {
                        applyTheme(event.matches ? 'dark' : 'light', false);
                    }
                } catch (_err) {
                    applyTheme(event.matches ? 'dark' : 'light', false);
                }
            });
        }
    };

    /* =========================================================================
       3. Validación estricta en cliente (HTML5 + Reglas de Negocio + Bootstrap)
       ========================================================================= */
    const initFormValidation = () => {
        const forms = document.querySelectorAll('form.needs-validation');
        if (!forms.length) return;

        const validateCustomRule = (field) => {
            const rule = field.dataset.validate;
            const rawValue = (field.value || '').trim();

            // Si está vacío y no es obligatorio, no disparar regla personalizada
            if (rawValue === '' && !field.required) {
                return '';
            }

            switch (rule) {
                case 'plate': {
                    // Alfanumérico con guiones opcionales, 5 a 12 caracteres (ej. ABC-123-D)
                    const plateRegex = /^[A-Z0-9][A-Z0-9-]{3,10}[A-Z0-9]$/i;
                    if (!plateRegex.test(rawValue)) {
                        return V_MSG.invalidPlate || 'Invalid license plate format.';
                    }
                    break;
                }
                case 'vin': {
                    // Estándar VIN internacional: 17 caracteres alfanuméricos sin I, O, Q
                    const vinRegex = /^[A-HJ-NPR-Z0-9]{17}$/i;
                    if (!vinRegex.test(rawValue)) {
                        return V_MSG.invalidVin || 'VIN must be 17 valid characters (no I, O, Q).';
                    }
                    break;
                }
                case 'year': {
                    const yearNum = Number(rawValue);
                    const maxYear = new Date().getFullYear() + 1;
                    if (!Number.isInteger(yearNum) || yearNum < 1950 || yearNum > maxYear) {
                        return (V_MSG.invalidYear || 'Year must be between 1950 and {max}.')
                            .replace('{max}', String(maxYear));
                    }
                    break;
                }
                case 'non-negative': {
                    const num = Number(rawValue);
                    if (Number.isNaN(num) || num < 0) {
                        return V_MSG.nonNegative || 'Value must be 0 or greater.';
                    }
                    break;
                }
                case 'date-not-future': {
                    const today = new Date();
                    const yyyy = today.getFullYear();
                    const mm = String(today.getMonth() + 1).padStart(2, '0');
                    const dd = String(today.getDate()).padStart(2, '0');
                    const todayIso = `${yyyy}-${mm}-${dd}`;
                    if (rawValue > todayIso) {
                        return V_MSG.dateNotFuture || 'Date cannot be in the future.';
                    }
                    break;
                }
                case 'phone': {
                    const phoneRegex = /^[0-9+\-\s()]{7,20}$/;
                    if (!phoneRegex.test(rawValue)) {
                        return V_MSG.invalidPhone || 'Invalid phone number format.';
                    }
                    break;
                }
                default:
                    break;
            }
            return '';
        };

        const resolveFieldMessage = (field) => {
            const customError = validateCustomRule(field);
            field.setCustomValidity(customError);

            if (customError) {
                return customError;
            }

            const validity = field.validity;
            if (validity.valueMissing) {
                return V_MSG.required || 'This field is required.';
            }
            if (validity.typeMismatch && field.type === 'email') {
                return V_MSG.invalidEmail || 'Please enter a valid email address.';
            }
            if (validity.tooShort) {
                return (V_MSG.minLength || 'Minimum {min} characters required.')
                    .replace('{min}', String(field.minLength));
            }
            if (validity.tooLong) {
                return (V_MSG.maxLength || 'Maximum {max} characters allowed.')
                    .replace('{max}', String(field.maxLength));
            }
            if (validity.rangeUnderflow || validity.rangeOverflow || validity.stepMismatch) {
                return field.validationMessage;
            }

            return field.validationMessage || '';
        };

        const updateFieldFeedback = (field) => {
            if (field.disabled || field.type === 'hidden') return true;

            // Normalizar mayúsculas automáticamente en placas y VIN
            if (field.dataset.uppercase === 'true' && typeof field.value === 'string') {
                const start = field.selectionStart;
                const end = field.selectionEnd;
                field.value = field.value.toUpperCase();
                if (typeof start === 'number' && typeof end === 'number') {
                    field.setSelectionRange(start, end);
                }
            }

            const errorMsg = resolveFieldMessage(field);
            const isValid = field.checkValidity();

            // Encontrar el contenedor .invalid-feedback más cercano al campo
            const wrapper = field.closest('.mb-3, .col-md-6, .col-md-4, .col-md-3, .col-12, .form-check') || field.parentElement;
            const feedbackEl = wrapper ? wrapper.querySelector('.invalid-feedback') : null;

            if (isValid) {
                field.classList.remove('is-invalid');
                field.classList.add('is-valid');
            } else {
                field.classList.remove('is-valid');
                field.classList.add('is-invalid');
                if (feedbackEl && errorMsg) {
                    feedbackEl.textContent = errorMsg;
                }
            }

            return isValid;
        };

        forms.forEach((form) => {
            const fields = Array.from(form.querySelectorAll('input, select, textarea'));

            // Validar en vivo tras el primer blur o tras el primer intento de envío
            fields.forEach((field) => {
                field.addEventListener('blur', () => {
                    if (field.value.trim() !== '' || form.dataset.submitted === 'true') {
                        updateFieldFeedback(field);
                    }
                });

                const liveEvent = (field.tagName === 'SELECT' || field.type === 'radio' || field.type === 'checkbox')
                    ? 'change'
                    : 'input';

                field.addEventListener(liveEvent, () => {
                    if (form.dataset.submitted === 'true' || field.classList.contains('is-invalid') || field.classList.contains('is-valid')) {
                        updateFieldFeedback(field);
                    }
                });
            });

            form.addEventListener('submit', (event) => {
                form.dataset.submitted = 'true';
                let firstInvalid = null;

                fields.forEach((field) => {
                    const valid = updateFieldFeedback(field);
                    if (!valid && !firstInvalid) {
                        firstInvalid = field;
                    }
                });

                if (firstInvalid) {
                    event.preventDefault();
                    event.stopPropagation();
                    firstInvalid.focus({ preventScroll: false });
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    showToast(V_MSG.formInvalid || 'Please review the highlighted fields.', 'warning');
                    return;
                }

                // Evitar doble envío mostrando indicador de carga en el botón submit
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn && !submitBtn.disabled) {
                    submitBtn.disabled = true;
                    const savingLabel = escapeHtml(I18N.saving || 'Saving...');
                    submitBtn.innerHTML = `
                        <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                        <span>${savingLabel}</span>
                    `;
                }
            });
        });
    };

    /* =========================================================================
       4. Controlador del Modal de Eliminación Segura (Bootstrap + CSRF)
       ========================================================================= */
    const initDeleteModal = () => {
        const modalEl = document.getElementById('deleteConfirmModal');
        const formEl = document.getElementById('deleteConfirmForm');
        const idInput = document.getElementById('deleteRecordId');
        const seqInput = document.getElementById('deleteRecordSeq');
        const labelEl = document.getElementById('deleteRecordLabel');
        const cascadeBox = document.getElementById('deleteCascadeWarning');
        const submitBtn = document.getElementById('confirmDeleteSubmitBtn');

        if (!modalEl || !formEl || !idInput || !labelEl || !submitBtn) {
            return;
        }

        const originalBtnHtml = submitBtn.innerHTML;

        // Delegación al abrir el modal desde cualquier botón con data-bs-target="#deleteConfirmModal"
        modalEl.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const actionUrl = trigger.getAttribute('data-delete-action') || '';
            const recordId = trigger.getAttribute('data-record-id') || '';
            const recordSeq = trigger.getAttribute('data-record-seq') || '';
            const recordLabel = trigger.getAttribute('data-record-label')
                || I18N.confirmDeleteDefault
                || `#${recordId}`;
            const hasCascade = trigger.getAttribute('data-cascade') === 'true';

            formEl.setAttribute('action', actionUrl);
            idInput.value = recordId;
            if (seqInput) {
                seqInput.value = recordSeq;
            }
            labelEl.textContent = recordLabel;

            if (cascadeBox) {
                cascadeBox.classList.toggle('d-none', !hasCascade);
            }

            // Restablecer estado del botón por si se reabre el modal
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHtml;
        });

        // Prevenir doble envío al confirmar eliminación
        formEl.addEventListener('submit', (event) => {
            if (!formEl.getAttribute('action') || !idInput.value) {
                event.preventDefault();
                showToast(I18N.toastErrorTitle || 'Invalid delete request.', 'danger');
                return;
            }

            submitBtn.disabled = true;
            const deletingLabel = escapeHtml(I18N.deleting || 'Deleting...');
            submitBtn.innerHTML = `
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                <span>${deletingLabel}</span>
            `;
        });
    };

    /* =========================================================================
       5. Autocierre inteligente de alertas flash y utilidades de filtros
       ========================================================================= */
    const initAlertsAndFilters = () => {
        // Autocierre de alertas de éxito con pausa si el usuario pasa el cursor encima
        const autoDismissAlerts = document.querySelectorAll('.alert[data-auto-dismiss]');
        autoDismissAlerts.forEach((alertEl) => {
            const delay = parseInt(alertEl.getAttribute('data-auto-dismiss'), 10);
            if (Number.isNaN(delay) || delay <= 0 || typeof bootstrap === 'undefined') return;

            let timerId = null;
            const scheduleClose = () => {
                timerId = window.setTimeout(() => {
                    const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
                    bsAlert.close();
                }, delay);
            };

            alertEl.addEventListener('mouseenter', () => {
                if (timerId) {
                    clearTimeout(timerId);
                    timerId = null;
                }
            });

            alertEl.addEventListener('mouseleave', () => {
                if (!timerId) {
                    scheduleClose();
                }
            });

            scheduleClose();
        });

        // Botón rápido para limpiar texto de búsqueda dentro de barras de filtro
        document.querySelectorAll('[data-clear-input]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetSelector = btn.getAttribute('data-clear-input');
                const input = targetSelector ? document.querySelector(targetSelector) : null;
                if (input) {
                    input.value = '';
                    input.focus();
                }
            });
        });
    };

    /* =========================================================================
       Inicialización global
       ========================================================================= */
    window.AppUI = { showToast };

    document.addEventListener('DOMContentLoaded', () => {
        initThemeController();
        initFormValidation();
        initDeleteModal();
        initAlertsAndFilters();
    });
})();