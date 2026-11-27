<?php
declare(strict_types=1);

/**
 * Script CLI para poblar la base de datos de AutoTrack Pro.
 * Inserta 120 registros en `vehiculos` y 85 registros en `ordenes_mantenimiento`.
 *
 * Uso:
 *   php database/seed.php          (inserta solo si las tablas están vacías)
 *   php database/seed.php --fresh  (limpia ambas tablas y regenera todos los datos)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Acceso denegado. Este script solo puede ejecutarse desde la línea de comandos (CLI).');
}

require_once __DIR__ . '/../config/database.php';

$freshMode = in_array('--fresh', $argv ?? [], true);

try {
    $pdo = getDbConnection();

    $existingVehicles = (int) $pdo->query('SELECT COUNT(*) FROM vehiculos')->fetchColumn();
    if ($existingVehicles > 0 && !$freshMode) {
        fwrite(
            STDOUT,
            "La tabla 'vehiculos' ya contiene {$existingVehicles} registros.\n" .
            "Usa 'php database/seed.php --fresh' si deseas reiniciar y repoblar las tablas.\n"
        );
        exit(0);
    }

    if ($freshMode) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        $pdo->exec('TRUNCATE TABLE ordenes_mantenimiento');
        $pdo->exec('TRUNCATE TABLE vehiculos');
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        fwrite(STDOUT, "Tablas limpiadas correctamente (--fresh).\n");
    }

    // Semilla fija para reproducibilidad de pruebas (puedes comentar esta línea para aleatoriedad total)
    mt_srand(20261127);

    // Catálogo realista de marcas, modelos y combustibles válidos por modelo
    $catalogoVehiculos = [
        ['Toyota', 'Corolla SE', ['gasolina', 'hibrido']],
        ['Toyota', 'RAV4 XLE', ['gasolina', 'hibrido']],
        ['Toyota', 'Hilux SRV', ['diesel', 'gasolina']],
        ['Toyota', 'Prius Base', ['hibrido']],
        ['Toyota', 'Yaris Hatchback', ['gasolina']],
        ['Nissan', 'Versa Advance', ['gasolina']],
        ['Nissan', 'Sentra SR', ['gasolina']],
        ['Nissan', 'Frontier PRO-4X', ['diesel', 'gasolina']],
        ['Nissan', 'Kicks e-POWER', ['hibrido', 'gasolina']],
        ['Nissan', 'Leaf SL', ['electrico']],
        ['Honda', 'Civic Touring', ['gasolina', 'hibrido']],
        ['Honda', 'CR-V Turbo', ['gasolina', 'hibrido']],
        ['Honda', 'HR-V Prime', ['gasolina']],
        ['Honda', 'Accord EX-L', ['hibrido', 'gasolina']],
        ['Ford', 'F-150 XLT', ['gasolina', 'hibrido']],
        ['Ford', 'Ranger Wildtrak', ['diesel']],
        ['Ford', 'Escape Titanium', ['hibrido', 'gasolina']],
        ['Ford', 'Mustang GT', ['gasolina']],
        ['Ford', 'Bronco Sport', ['gasolina']],
        ['Chevrolet', 'Onix Premier', ['gasolina']],
        ['Chevrolet', 'Silverado LTZ', ['gasolina', 'diesel']],
        ['Chevrolet', 'Tracker RS', ['gasolina']],
        ['Chevrolet', 'Aveo Sedán', ['gasolina', 'glp']],
        ['Chevrolet', 'Bolt EUV', ['electrico']],
        ['Volkswagen', 'Jetta Highline', ['gasolina']],
        ['Volkswagen', 'Tiguan Comfortline', ['gasolina']],
        ['Volkswagen', 'Amarok V6', ['diesel']],
        ['Volkswagen', 'Virtus Trendline', ['gasolina', 'glp']],
        ['Mazda', 'Mazda3 Sedán', ['gasolina']],
        ['Mazda', 'CX-5 Signature', ['gasolina']],
        ['Mazda', 'CX-30 i Grand Touring', ['gasolina', 'hibrido']],
        ['Hyundai', 'Elantra GLS', ['gasolina', 'hibrido']],
        ['Hyundai', 'Tucson Limited', ['gasolina', 'hibrido']],
        ['Hyundai', 'Ioniq 5', ['electrico']],
        ['Hyundai', 'Grand i10', ['gasolina', 'glp']],
        ['Kia', 'K3 EX', ['gasolina']],
        ['Kia', 'Sportage SX', ['gasolina', 'hibrido']],
        ['Kia', 'Niro EX', ['hibrido', 'electrico']],
        ['Kia', 'Seltos SX', ['gasolina']],
        ['BMW', 'Serie 3 330i', ['gasolina', 'hibrido']],
        ['BMW', 'X3 xDrive30i', ['gasolina', 'diesel']],
        ['BMW', 'i4 eDrive40', ['electrico']],
        ['BYD', 'Dolphin Mini', ['electrico']],
        ['BYD', 'Song Plus DM-i', ['hibrido']],
        ['Tesla', 'Model 3 Long Range', ['electrico']],
        ['Tesla', 'Model Y Performance', ['electrico']],
    ];

    $nombres = [
        'Alejandro', 'Sofía', 'Carlos', 'Mariana', 'Diego', 'Valentina', 'Javier', 'Camila',
        'Fernando', 'Lucía', 'Ricardo', 'Paula', 'Andrés', 'Gabriela', 'Héctor', 'Daniela',
        'Roberto', 'Natalia', 'Miguel', 'Andrea', 'Jorge', 'Fernanda', 'Luis', 'Elena',
        'Eduardo', 'Patricia', 'Raúl', 'Verónica', 'Sergio', 'Mónica', 'Arturo', 'Claudia',
        'Óscar', 'Beatriz', 'Enrique', 'Alejandra', 'Manuel', 'Adriana', 'Francisco', 'Laura',
    ];

    $apellidos = [
        'Hernández', 'García', 'Martínez', 'López', 'González', 'Pérez', 'Rodríguez', 'Sánchez',
        'Ramírez', 'Cruz', 'Flores', 'Gómez', 'Morales', 'Vázquez', 'Jiménez', 'Reyes',
        'Díaz', 'Torres', 'Gutiérrez', 'Ruiz', 'Mendoza', 'Aguilar', 'Ortiz', 'Moreno',
        'Castillo', 'Romero', 'Álvarez', 'Méndez', 'Chávez', 'Rivera', 'Juárez', 'Domínguez',
    ];

    $estadosVehiculo = ['en_espera', 'en_reparacion', 'listo', 'entregado'];

    $notasPorEstado = [
        'en_espera' => [
            'Cliente reporta vibración en el volante al superar los 80 km/h. Pendiente de elevador.',
            'Ruido metálico leve en rueda delantera izquierda al frenar en pendiente.',
            'Testigo Check Engine encendido desde hace 3 días; requiere escaneo OBD-II completo.',
            'Solicita servicio mayor de kilometraje y revisión de niveles de fluidos.',
            'Pérdida intermitente de potencia en subidas; revisar cuerpo de aceleración y filtros.',
        ],
        'en_reparacion' => [
            'En proceso de desmontaje de tren delantero para reemplazo de amortiguadores y rótulas.',
            'Sustitución de kit de distribución y bomba de agua en curso; piezas originales recibidas.',
            'Diagnóstico eléctrico avanzado por descarga prematura de batería auxiliar.',
            'Rectificación de discos delanteros y purga completa de líquido de frenos DOT 4.',
            'Reparación de fuga en radiador y sustitución de termostato con prueba de presión.',
        ],
        'listo' => [
            'Mantenimiento finalizado y probado en ruta 15 km sin anomalías. Listo para entrega.',
            'Alineación, balanceo y cambio de aceite sintético completados. Lavado de cortesía realizado.',
            'Sistema de frenos calibrado y escaneo sin códigos de falla activos.',
            'Reparación de alternador terminada; voltaje de carga verificado en 14.2 V.',
        ],
        'entregado' => [
            'Vehículo entregado a entera satisfacción del propietario con garantía de 90 días.',
            'Servicio preventivo completado y bitácora sellada. Próximo servicio en 10,000 km.',
            'Entrega realizada con hoja de inspección multipunto firmada por el cliente.',
            'Trabajo de suspensión y neumáticos entregado con reporte impreso de geometría.',
        ],
    ];

    $tecnicos = [
        'Ing. Marco Antonio Solís',
        'Téc. José Luis Becerra',
        'Téc. Karla Patricia Nava',
        'Ing. David Iván Castellanos',
        'Téc. Rubén Darío Ochoa',
        'Téc. Ernesto Villafranca',
        'Ing. Diana Laura Ibarra',
        'Téc. Mauricio Cárdenas',
        'Téc. Felipe de Jesús Ramos',
        'Téc. Lorena Guadalupe Pineda',
    ];

    $catalogoServicios = [
        'preventivo' => [
            'rango_costo' => [1450, 3900],
            'descripciones' => [
                'Cambio de aceite sintético 5W-30, filtro de aceite, filtro de aire y rotación de neumáticos.',
                'Afinación mayor: cambio de bujías de iridio, lavado de inyectores y reemplazo de filtro de cabina.',
                'Servicio preventivo de 50,000 km con inspección de 32 puntos de seguridad y recarga de refrigerante.',
            ],
        ],
        'correctivo' => [
            'rango_costo' => [3200, 14800],
            'descripciones' => [
                'Reemplazo de kit de embrague completo, rectificado de volante motriz y purga de cilindro esclavo.',
                'Sustitución de empaque de tapa de punterías, banda de accesorios y tensor automático.',
                'Cambio de bomba de combustible de alta presión y limpieza del riel de inyección.',
            ],
        ],
        'diagnostico' => [
            'rango_costo' => [650, 1850],
            'descripciones' => [
                'Escaneo computarizado OBD-II de todos los módulos, lectura de datos en vivo y borrado de códigos.',
                'Prueba de compresión de cilindros, verificación de presión de aceite y análisis de emisiones.',
                'Diagnóstico térmico de sistema de enfriamiento y evaluación de estado de batería de alto voltaje.',
            ],
        ],
        'frenos' => [
            'rango_costo' => [1900, 5600],
            'descripciones' => [
                'Cambio de balatas cerámicas delanteras y traseras, rectificado de discos y lubricación de pernos.',
                'Reemplazo de discos ventilados delanteros, cambio de líquido DOT 4 y ajuste de freno de mano.',
                'Reparación de cálipers traseros, sustitución de mangueras flexibles y prueba en frenómetro.',
            ],
        ],
        'suspension' => [
            'rango_costo' => [2800, 9200],
            'descripciones' => [
                'Sustitución de par de amortiguadores delanteros, bases superiores, alineación computarizada y balanceo.',
                'Reemplazo de horquillas inferiores, terminales de dirección y bujes de barra estabilizadora.',
                'Cambio de rodamientos de maza traseros y ajuste completo de geometría de suspensión.',
            ],
        ],
        'electrico' => [
            'rango_costo' => [1200, 6400],
            'descripciones' => [
                'Reconstrucción de alternador, reemplazo de regulador de voltaje y cambio de batería AGM.',
                'Reparación de arnés de luces delanteras, relevadores principales y sensor de oxígeno banco 1.',
                'Sustitución de motor de arranque y limpieza profesional de terminales y tierras de chasis.',
            ],
        ],
        'carroceria' => [
            'rango_costo' => [2500, 12500],
            'descripciones' => [
                'Hojalatería y pintura tricapa en fascia delantera y salpicadera derecha en cabina de horneado.',
                'Pulido corrector de pintura en tres pasos, sellador cerámico y restauración de faros.',
                'Reparación de abolladura en puerta trasera izquierda y cuadre de bisagras.',
            ],
        ],
    ];

    $estadosOrden = ['pendiente', 'en_proceso', 'completada', 'cancelada'];
    $prefijosPlaca = ['JAA', 'JBC', 'GDL', 'MEX', 'MTY', 'QRO', 'PUE', 'ZAC', 'AGS', 'GTO', 'BCN', 'VER'];

    $pdo->beginTransaction();

    // -------------------------------------------------------------------------
    // 1. Insertar 120 vehículos en la entidad fuerte
    // -------------------------------------------------------------------------
    $stmtVehiculo = $pdo->prepare(
        'INSERT INTO vehiculos (
            placa, marca, modelo, anio, tipo_combustible, kilometraje,
            propietario_nombre, propietario_telefono, fecha_ingreso,
            estado, requiere_grua, notas_diagnostico
        ) VALUES (
            :placa, :marca, :modelo, :anio, :tipo_combustible, :kilometraje,
            :propietario_nombre, :propietario_telefono, :fecha_ingreso,
            :estado, :requiere_grua, :notas_diagnostico
        )'
    );

    $placasUsadas = [];
    $vehiculosInsertados = []; // [id_vehiculo => fecha_ingreso]
    $fechaInicioTs = strtotime('2025-01-05');
    $fechaFinTs = strtotime('2026-11-20');

    $totalVehiculos = 120;

    for ($i = 1; $i <= $totalVehiculos; $i++) {
        // Generar placa única garantizada
        do {
            $prefijo = $prefijosPlaca[mt_rand(0, count($prefijosPlaca) - 1)];
            $placa = sprintf('%s-%04d', $prefijo, mt_rand(1000, 9999));
        } while (isset($placasUsadas[$placa]));
        $placasUsadas[$placa] = true;

        $item = $catalogoVehiculos[mt_rand(0, count($catalogoVehiculos) - 1)];
        $marca = $item[0];
        $modelo = $item[1];
        $combustiblesValidos = $item[2];
        $combustible = $combustiblesValidos[mt_rand(0, count($combustiblesValidos) - 1)];

        // Año coherente (eléctricos modernos >= 2019)
        $anioMin = ($combustible === 'electrico') ? 2019 : 2008;
        $anio = mt_rand($anioMin, 2026);

        // Kilometraje coherente con la antigüedad del vehículo
        $antiguedad = max(0, 2026 - $anio);
        $kilometraje = ($antiguedad * mt_rand(9500, 17500)) + mt_rand(800, 9500);

        $nombre = $nombres[mt_rand(0, count($nombres) - 1)];
        $apellido1 = $apellidos[mt_rand(0, count($apellidos) - 1)];
        $apellido2 = $apellidos[mt_rand(0, count($apellidos) - 1)];
        $propietario = "{$nombre} {$apellido1} {$apellido2}";

        $lada = ['33', '55', '81', '378', '442', '222', '449'][mt_rand(0, 6)];
        $telefono = sprintf('+52 %s %04d %04d', $lada, mt_rand(1000, 9999), mt_rand(1000, 9999));

        $fechaIngresoTs = mt_rand($fechaInicioTs, $fechaFinTs);
        $fechaIngreso = date('Y-m-d', $fechaIngresoTs);

        $estado = $estadosVehiculo[mt_rand(0, count($estadosVehiculo) - 1)];
        $requiereGrua = (mt_rand(1, 100) <= 18) ? 1 : 0; // ~18% requirieron grúa

        $listaNotas = $notasPorEstado[$estado];
        $notas = $listaNotas[mt_rand(0, count($listaNotas) - 1)];

        $stmtVehiculo->execute([
            ':placa'                => $placa,
            ':marca'                => $marca,
            ':modelo'               => $modelo,
            ':anio'                 => $anio,
            ':tipo_combustible'     => $combustible,
            ':kilometraje'          => $kilometraje,
            ':propietario_nombre'   => $propietario,
            ':propietario_telefono' => $telefono,
            ':fecha_ingreso'        => $fechaIngreso,
            ':estado'               => $estado,
            ':requiere_grua'        => $requiereGrua,
            ':notas_diagnostico'    => $notas,
        ]);

        $idVehiculo = (int) $pdo->lastInsertId();
        $vehiculosInsertados[$idVehiculo] = $fechaIngreso;
    }

    // -------------------------------------------------------------------------
    // 2. Insertar 85 órdenes de mantenimiento en la entidad débil (PK compuesta)
    // -------------------------------------------------------------------------
    $stmtOrden = $pdo->prepare(
        'INSERT INTO ordenes_mantenimiento (
            id_vehiculo, numero_orden, fecha_servicio, tipo_servicio,
            descripcion_trabajo, tecnico_asignado, costo_total, estado_orden
        ) VALUES (
            :id_vehiculo, :numero_orden, :fecha_servicio, :tipo_servicio,
            :descripcion_trabajo, :tecnico_asignado, :costo_total, :estado_orden
        )'
    );

    $idsDisponibles = array_keys($vehiculosInsertados);
    $tiposServicio = array_keys($catalogoServicios);
    $secuenciaPorVehiculo = []; // Mantiene el discriminador secuencial por vehículo
    $fechaLimiteServicioTs = strtotime('2026-11-26');

    $totalOrdenes = 85;

    for ($j = 1; $j <= $totalOrdenes; $j++) {
        // Distribuir órdenes entre los primeros 60 vehículos para generar historiales de 1 a 3 órdenes
        // y dejar algunos vehículos sin órdenes (útil para demostrar LEFT JOIN vs INNER JOIN)
        $indiceVehiculo = ($j <= 55)
            ? ($j - 1)
            : mt_rand(0, 49);

        $idVehiculo = $idsDisponibles[$indiceVehiculo];

        if (!isset($secuenciaPorVehiculo[$idVehiculo])) {
            $secuenciaPorVehiculo[$idVehiculo] = 1;
        } else {
            $secuenciaPorVehiculo[$idVehiculo]++;
        }
        $numeroOrden = $secuenciaPorVehiculo[$idVehiculo];

        $ingresoTs = strtotime($vehiculosInsertados[$idVehiculo]);
        $minServicioTs = min($ingresoTs + (($numeroOrden - 1) * 86400 * 5), $fechaLimiteServicioTs);
        $fechaServicioTs = mt_rand($minServicioTs, $fechaLimiteServicioTs);
        $fechaServicio = date('Y-m-d', $fechaServicioTs);

        $tipo = $tiposServicio[mt_rand(0, count($tiposServicio) - 1)];
        $infoServicio = $catalogoServicios[$tipo];
        $descripcion = $infoServicio['descripciones'][mt_rand(0, count($infoServicio['descripciones']) - 1)];

        [$minCosto, $maxCosto] = $infoServicio['rango_costo'];
        $costoEntero = mt_rand($minCosto, $maxCosto);
        $centavos = [0, 0, 50, 90][mt_rand(0, 3)];
        $costoTotal = number_format($costoEntero + ($centavos / 100), 2, '.', '');

        $tecnico = $tecnicos[mt_rand(0, count($tecnicos) - 1)];
        $estadoOrden = $estadosOrden[mt_rand(0, count($estadosOrden) - 1)];

        $stmtOrden->execute([
            ':id_vehiculo'         => $idVehiculo,
            ':numero_orden'        => $numeroOrden,
            ':fecha_servicio'      => $fechaServicio,
            ':tipo_servicio'       => $tipo,
            ':descripcion_trabajo' => $descripcion,
            ':tecnico_asignado'    => $tecnico,
            ':costo_total'         => $costoTotal,
            ':estado_orden'        => $estadoOrden,
        ]);
    }

    $pdo->commit();

    fwrite(STDOUT, "Seed ejecutado exitosamente:\n");
    fwrite(STDOUT, "  - Vehículos insertados (entidad fuerte): {$totalVehiculos}\n");
    fwrite(STDOUT, "  - Órdenes de mantenimiento insertadas (entidad débil): {$totalOrdenes}\n");
    fwrite(STDOUT, "  - Vehículos con historial de órdenes: " . count($secuenciaPorVehiculo) . "\n");
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Error al ejecutar el seed: " . $e->getMessage() . "\n");
    exit(1);
}