<td class="text-end text-nowrap">
    <!-- Botón editar -->
    ...
    <!-- Botón eliminar (Fase 5 - PK compuesta) -->
    <button type="button"
            class="btn btn-sm btn-outline-danger"
            data-bs-toggle="modal"
            data-bs-target="#deleteConfirmModal"
            data-delete-action="<?= e(base_url('orden_eliminar.php')) ?>"
            data-vehicle-id="<?= e((string) $order['vehicle_id']) ?>"
            data-order-seq="<?= e((string) $order['order_seq']) ?>"
            data-record-label="<?= e($order['order_code'] . ' — ' . $order['license_plate']) ?>"
            data-cascade="false"
            aria-label="<?= e(t('actions.delete')) ?>">
        <i class="bi bi-trash3-fill" aria-hidden="true"></i>
    </button>
</td>