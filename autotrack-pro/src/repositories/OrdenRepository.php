<?php
declare(strict_types=1);

/**
 * Repositorio PDO para la entidad débil `maintenance_orders`.
 * Llave primaria compuesta: (vehicle_id, order_seq).
 * Compatible con ATTR_EMULATE_PREPARES => false (placeholders únicos por consulta).
 */
final class MaintenanceOrderRepository
{
    public const VALID_SERVICE_TYPES = [
        'preventive',
        'corrective',
        'diagnostic',
        'bodywork',
        'inspection',
    ];

    public const VALID_ORDER_STATUSES = [
        'pending',
        'in_progress',
        'completed',
        'cancelled',
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Listado paginado mediante INNER JOIN entre `maintenance_orders` y `vehicles`.
     *
     * @param array<string, mixed> $filters
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function searchJoinedPaginated(array $filters, int $page, int $perPage): array
    {
        $whereParts = [];
        $params = [];

        $vehicleId = isset($filters['vehicle_id']) && $filters['vehicle_id'] !== ''
            ? (int) $filters['vehicle_id']
            : null;
        if ($vehicleId !== null && $vehicleId > 0) {
            $whereParts[] = 'm.vehicle_id = :vehicle_id';
            $params[':vehicle_id'] = $vehicleId;
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $whereParts[] = '(
                v.license_plate LIKE :q_plate
                OR v.brand LIKE :q_brand
                OR v.model LIKE :q_model
                OR v.owner_name LIKE :q_owner
                OR m.technician_name LIKE :q_tech
                OR m.description LIKE :q_desc
            )';
            $params[':q_plate'] = $like;
            $params[':q_brand'] = $like;
            $params[':q_model'] = $like;
            $params[':q_owner'] = $like;
            $params[':q_tech']  = $like;
            $params[':q_desc']  = $like;
        }

        $serviceType = (string) ($filters['service_type'] ?? '');
        if ($serviceType !== '' && in_array($serviceType, self::VALID_SERVICE_TYPES, true)) {
            $whereParts[] = 'm.service_type = :service_type';
            $params[':service_type'] = $serviceType;
        }

        $orderStatus = (string) ($filters['order_status'] ?? '');
        if ($orderStatus !== '' && in_array($orderStatus, self::VALID_ORDER_STATUSES, true)) {
            $whereParts[] = 'm.order_status = :order_status';
            $params[':order_status'] = $orderStatus;
        }

        $whereSql = $whereParts ? ('WHERE ' . implode(' AND ', $whereParts)) : '';

        // 1. Total de coincidencias para paginación
        $countSql = "
            SELECT COUNT(*)
            FROM maintenance_orders m
            INNER JOIN vehicles v ON v.id = m.vehicle_id
            {$whereSql}
        ";
        $countStmt = $this->pdo->prepare($countSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        // 2. Consulta paginada con INNER JOIN
        $offset = max(0, ($page - 1) * $perPage);
        $dataSql = "
            SELECT
                m.vehicle_id,
                m.order_seq,
                m.service_date,
                m.service_type,
                m.technician_name,
                m.cost,
                m.order_status,
                m.description,
                v.license_plate,
                v.brand,
                v.model,
                v.model_year,
                v.owner_name,
                v.status AS vehicle_status
            FROM maintenance_orders m
            INNER JOIN vehicles v ON v.id = m.vehicle_id
            {$whereSql}
            ORDER BY m.service_date DESC, m.vehicle_id DESC, m.order_seq DESC
            LIMIT :limit OFFSET :offset
        ";

        $dataStmt = $this->pdo->prepare($dataSql);
        foreach ($params as $key => $value) {
            $dataStmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $dataStmt->execute();

        return [
            'items' => $dataStmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
        ];
    }

    /**
     * KPIs de órdenes y costos (globales o filtrados por un vehículo específico).
     *
     * @return array{total: int, active: int, completed: int, total_cost: float}
     */
    public function getSummaryStats(?int $vehicleId = null): array
    {
        $where = '';
        if ($vehicleId !== null && $vehicleId > 0) {
            $where = 'WHERE vehicle_id = :vehicle_id';
        }

        $sql = "
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN order_status IN ('pending', 'in_progress') THEN 1 ELSE 0 END) AS active,
                SUM(CASE WHEN order_status = 'completed' THEN 1 ELSE 0 END) AS completed,
                COALESCE(SUM(CASE WHEN order_status <> 'cancelled' THEN cost ELSE 0 END), 0) AS total_cost
            FROM maintenance_orders
            {$where}
        ";

        $stmt = $this->pdo->prepare($sql);
        if ($vehicleId !== null && $vehicleId > 0) {
            $stmt->bindValue(':vehicle_id', $vehicleId, PDO::PARAM_INT);
        }
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total'      => (int) ($row['total'] ?? 0),
            'active'     => (int) ($row['active'] ?? 0),
            'completed'  => (int) ($row['completed'] ?? 0),
            'total_cost' => (float) ($row['total_cost'] ?? 0.0),
        ];
    }

    /**
     * Obtiene una orden por su llave primaria compuesta junto con datos del vehículo.
     *
     * @return array<string, mixed>|null
     */
    public function findByCompositeKey(int $vehicleId, int $orderSeq): ?array
    {
        $sql = '
            SELECT
                m.*,
                v.license_plate,
                v.brand,
                v.model,
                v.model_year,
                v.owner_name
            FROM maintenance_orders m
            INNER JOIN vehicles v ON v.id = m.vehicle_id
            WHERE m.vehicle_id = :vehicle_id
              AND m.order_seq = :order_seq
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':vehicle_id', $vehicleId, PDO::PARAM_INT);
        $stmt->bindValue(':order_seq', $orderSeq, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    /**
     * Lista resumida de vehículos para poblar selects en filtros y formularios.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listVehiclesForSelect(): array
    {
        $sql = '
            SELECT id, license_plate, brand, model, model_year, owner_name
            FROM vehicles
            ORDER BY license_plate ASC
        ';
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Inserta una nueva orden calculando el siguiente `order_seq` dentro de una transacción
     * bloqueando la fila del vehículo padre para evitar colisiones de llave compuesta.
     *
     * @param array<string, mixed> $data
     * @return int Número de secuencia (`order_seq`) generado
     */
    public function create(array $data): int
    {
        $vehicleId = (int) $data['vehicle_id'];

        $this->pdo->beginTransaction();
        try {
            // Bloquear el registro del vehículo padre para serializar el consecutivo
            $lockStmt = $this->pdo->prepare('SELECT id FROM vehicles WHERE id = :vid FOR UPDATE');
            $lockStmt->bindValue(':vid', $vehicleId, PDO::PARAM_INT);
            $lockStmt->execute();
            if ($lockStmt->fetchColumn() === false) {
                throw new RuntimeException('El vehículo especificado no existe.');
            }

            // Calcular siguiente order_seq para este vehículo
            $seqStmt = $this->pdo->prepare(
                'SELECT COALESCE(MAX(order_seq), 0) + 1 FROM maintenance_orders WHERE vehicle_id = :vid_seq'
            );
            $seqStmt->bindValue(':vid_seq', $vehicleId, PDO::PARAM_INT);
            $seqStmt->execute();
            $nextSeq = (int) $seqStmt->fetchColumn();

            $insertSql = '
                INSERT INTO maintenance_orders (
                    vehicle_id, order_seq, service_date, service_type,
                    technician_name, cost, order_status, description
                ) VALUES (
                    :vehicle_id, :order_seq, :service_date, :service_type,
                    :technician_name, :cost, :order_status, :description
                )
            ';

            $insertStmt = $this->pdo->prepare($insertSql);
            $insertStmt->bindValue(':vehicle_id', $vehicleId, PDO::PARAM_INT);
            $insertStmt->bindValue(':order_seq', $nextSeq, PDO::PARAM_INT);
            $insertStmt->bindValue(':service_date', (string) $data['service_date'], PDO::PARAM_STR);
            $insertStmt->bindValue(':service_type', (string) $data['service_type'], PDO::PARAM_STR);
            $insertStmt->bindValue(':technician_name', (string) $data['technician_name'], PDO::PARAM_STR);
            $insertStmt->bindValue(':cost', number_format((float) $data['cost'], 2, '.', ''), PDO::PARAM_STR);
            $insertStmt->bindValue(':order_status', (string) $data['order_status'], PDO::PARAM_STR);
            $insertStmt->bindValue(':description', (string) $data['description'], PDO::PARAM_STR);
            $insertStmt->execute();

            $this->pdo->commit();
            return $nextSeq;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Actualiza una orden existente identificada por su llave compuesta.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $vehicleId, int $orderSeq, array $data): bool
    {
        $sql = '
            UPDATE maintenance_orders SET
                service_date    = :service_date,
                service_type    = :service_type,
                technician_name = :technician_name,
                cost            = :cost,
                order_status    = :order_status,
                description     = :description
            WHERE vehicle_id = :vehicle_id
              AND order_seq  = :order_seq
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':service_date', (string) $data['service_date'], PDO::PARAM_STR);
        $stmt->bindValue(':service_type', (string) $data['service_type'], PDO::PARAM_STR);
        $stmt->bindValue(':technician_name', (string) $data['technician_name'], PDO::PARAM_STR);
        $stmt->bindValue(':cost', number_format((float) $data['cost'], 2, '.', ''), PDO::PARAM_STR);
        $stmt->bindValue(':order_status', (string) $data['order_status'], PDO::PARAM_STR);
        $stmt->bindValue(':description', (string) $data['description'], PDO::PARAM_STR);
        $stmt->bindValue(':vehicle_id', $vehicleId, PDO::PARAM_INT);
        $stmt->bindValue(':order_seq', $orderSeq, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Elimina una orden de mantenimiento usando su llave primaria compuesta.
     */
    public function delete(int $vehicleId, int $orderSeq): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM maintenance_orders WHERE vehicle_id = :vehicle_id AND order_seq = :order_seq'
        );
        $stmt->bindValue(':vehicle_id', $vehicleId, PDO::PARAM_INT);
        $stmt->bindValue(':order_seq', $orderSeq, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}