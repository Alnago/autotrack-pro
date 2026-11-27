<td class="text-end text-nowrap">
    <!-- Botón editar / historial -->
    ...
    <!-- Botón eliminar (Fase 4) -->
    <button type="button"
            class="btn btn-sm btn-outline-danger"
            data-bs-toggle="modal"
            data-bs-target="#deleteConfirmModal"
            data-delete-action="<?= e(base_url('vehiculo_eliminar.php')) ?>"
            data-record-id="<?= e((string) $vehicle['id']) ?>"
            data-record-label="<?= e($vehicle['license_plate'] . ' — ' . $vehicle['brand'] . ' ' . $vehicle['model']) ?>"
            data-cascade="true"
            aria-label="<?= e(t('actions.delete')) ?>">
        <i class="bi bi-trash3-fill" aria-hidden="true"></i>
    </button>
</td>