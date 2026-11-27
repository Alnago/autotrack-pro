<?php
declare(strict_types=1);

/**
 * Repositorio PDO para la entidad fuerte `vehicles`.
 * Compatible con ATTR_EMULATE_PREPARES => false (placeholders únicos por parámetro).
 */
final class VehicleRepository
{
    public const VALID_FUEL_TYPES = ['gasoline', 'diesel', 'hybrid', 'electric', 'lpg'];
    public const VALID_TRANSMISSIONS = ['manual', 'automatic', 'cvt'];
    public const VALID_STATUSES = ['active', 'in_service', 'waiting_parts', 'delivered'];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Obtiene un listado paginado aplicando búsqueda multi-columna y filtros combinables.
     *
     * @param array<string, mixed> $filters
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function searchPaginated(array $filters, int $page, int $perPage): array
    {
        $whereParts = [];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $likeTerm = '%' . $search . '%';
            $whereParts[] = '(
                v.license_plate LIKE :q_plate
                OR v.vin LIKE :q_vin
                OR v.brand LIKE :q_brand
                OR v.model LIKE :q_model
                OR v.owner_name LIKE :q_owner
            )';
            $params[':q_plate'] = $likeTerm;
            $params[':q_vin']   = $likeTerm;
            $params[':q_brand'] = $likeTerm;
            $params[':q_model'] = $likeTerm;
            $params[':q_owner'] = $likeTerm;
        }

        $status = (string) ($filters['status'] ?? '');
        if ($status !== '' && in_array($status, self::VALID_STATUSES, true)) {
            $whereParts[] = 'v.status = :status';
            $params[':status'] = $status;
        }

        $fuelType = (string) ($filters['fuel_type'] ?? '');
        if ($fuelType !== '' && in_array($fuelType, self::VALID_FUEL_TYPES, true)) {
            $whereParts[] = 'v.fuel_type = :fuel_type';
            $params[':fuel_type'] = $fuelType;
        }

        $yearFrom = isset($filters['year_from']) && $filters['year_from'] !== ''
            ? (int) $filters['year_from']
            : null;
        if ($yearFrom !== null && $yearFrom >= 1950) {
            $whereParts[] = 'v.model_year >= :year_from';
            $params[':year_from'] = $yearFrom;
        }

        $yearTo = isset($filters['year_to']) && $filters['year_to'] !== ''
            ? (int) $filters['year_to']
            : null;
        if ($yearTo !== null && $yearTo >= 1950) {
            $whereParts[] = 'v.model_year <= :year_to';
            $params[':year_to'] = $yearTo;
        }

        $whereSql = $whereParts ? ('WHERE ' . implode(' AND ', $whereParts)) : '';

        // 1. Conteo total para paginación exacta
        $countSql = "SELECT COUNT(*) FROM vehicles v {$whereSql}";
        $countStmt = $this->pdo->prepare($countSql);
        foreach ($params as $key => $value) {
            $paramType = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $countStmt->bindValue($key, $value, $paramType);
        }
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        // 2. Consulta paginada con conteo de órdenes de mantenimiento asociadas
        $offset = max(0, ($page - 1) * $perPage);
        $dataSql = "
            SELECT
                v.id,
                v.license_plate,
                v.vin,
                v.brand,
                v.model,
                v.model_year,
                v.fuel_type,
                v.transmission,
                v.mileage_km,
                v.entry_date,
                v.owner_name,
                v.owner_phone,
                v.status,
                v.has_warranty,
                v.notes,
                COUNT(m.order_seq) AS orders_count
            FROM vehicles v
            LEFT JOIN maintenance_orders m ON m.vehicle_id = v.id
            {$whereSql}
            GROUP BY v.id
            ORDER BY v.entry_date DESC, v.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $dataStmt = $this->pdo->prepare($dataSql);
        foreach ($params as $key => $value) {
            $paramType = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $dataStmt->bindValue($key, $value, $paramType);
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
     * Resumen estadístico para los indicadores superiores del tablero.
     *
     * @return array{total: int, in_service: int, waiting_parts: int, delivered: int}
     */
    public function getSummaryStats(): array
    {
        $sql = "
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'in_service' THEN 1 ELSE 0 END) AS in_service,
                SUM(CASE WHEN status = 'waiting_parts' THEN 1 ELSE 0 END) AS waiting_parts,
                SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) AS delivered
            FROM vehicles
        ";
        $row = $this->pdo->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total'         => (int) ($row['total'] ?? 0),
            'in_service'    => (int) ($row['in_service'] ?? 0),
            'waiting_parts' => (int) ($row['waiting_parts'] ?? 0),
            'delivered'     => (int) ($row['delivered'] ?? 0),
        ];
    }

    /**
     * Busca un vehículo por su llave primaria.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM vehicles WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        return $record !== false ? $record : null;
    }

    /**
     * Verifica unicidad en columnas permitidas (license_plate o vin).
     */
    public function existsByUniqueField(string $column, string $value, ?int $excludeId = null): bool
    {
        if (!in_array($column, ['license_plate', 'vin'], true)) {
            throw new InvalidArgumentException('Columna no permitida para validación de unicidad.');
        }

        $sql = "SELECT 1 FROM vehicles WHERE {$column} = :val";
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':val', $value, PDO::PARAM_STR);
        if ($excludeId !== null) {
            $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Inserta un nuevo vehículo y devuelve el ID autogenerado.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $sql = '
            INSERT INTO vehicles (
                license_plate, vin, brand, model, model_year,
                fuel_type, transmission, mileage_km, entry_date,
                owner_name, owner_phone, status, has_warranty, notes
            ) VALUES (
                :license_plate, :vin, :brand, :model, :model_year,
                :fuel_type, :transmission, :mileage_km, :entry_date,
                :owner_name, :owner_phone, :status, :has_warranty, :notes
            )
        ';

        $stmt = $this->pdo->prepare($sql);
        $this->bindVehicleData($stmt, $data);
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Actualiza un vehículo existente.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $sql = '
            UPDATE vehicles SET
                license_plate = :license_plate,
                vin           = :vin,
                brand         = :brand,
                model         = :model,
                model_year    = :model_year,
                fuel_type     = :fuel_type,
                transmission  = :transmission,
                mileage_km    = :mileage_km,
                entry_date    = :entry_date,
                owner_name    = :owner_name,
                owner_phone   = :owner_phone,
                status        = :status,
                has_warranty  = :has_warranty,
                notes         = :notes
            WHERE id = :id
        ';

        $stmt = $this->pdo->prepare($sql);
        $this->bindVehicleData($stmt, $data);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Elimina un vehículo (las órdenes asociadas se eliminan por ON DELETE CASCADE).
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM vehicles WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * Vincula todos los campos de vehículo con tipado PDO explícito.
     *
     * @param array<string, mixed> $data
     */
    private function bindVehicleData(PDOStatement $stmt, array $data): void
    {
        $stmt->bindValue(':license_plate', (string) $data['license_plate'], PDO::PARAM_STR);
        $stmt->bindValue(':vin', (string) $data['vin'], PDO::PARAM_STR);
        $stmt->bindValue(':brand', (string) $data['brand'], PDO::PARAM_STR);
        $stmt->bindValue(':model', (string) $data['model'], PDO::PARAM_STR);
        $stmt->bindValue(':model_year', (int) $data['model_year'], PDO::PARAM_INT);
        $stmt->bindValue(':fuel_type', (string) $data['fuel_type'], PDO::PARAM_STR);
        $stmt->bindValue(':transmission', (string) $data['transmission'], PDO::PARAM_STR);
        $stmt->bindValue(':mileage_km', (int) $data['mileage_km'], PDO::PARAM_INT);
        $stmt->bindValue(':entry_date', (string) $data['entry_date'], PDO::PARAM_STR);
        $stmt->bindValue(':owner_name', (string) $data['owner_name'], PDO::PARAM_STR);
        $stmt->bindValue(':owner_phone', (string) $data['owner_phone'], PDO::PARAM_STR);
        $stmt->bindValue(':status', (string) $data['status'], PDO::PARAM_STR);
        $stmt->bindValue(':has_warranty', (int) $data['has_warranty'], PDO::PARAM_INT);

        if ($data['notes'] === '' || $data['notes'] === null) {
            $stmt->bindValue(':notes', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':notes', (string) $data['notes'], PDO::PARAM_STR);
        }
    }
}