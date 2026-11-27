-- =============================================================================
-- AutoTrack Pro - Esquema Relacional (MySQL 8.0+ / MariaDB 10.4+)
-- Entidad Fuerte: vehiculos
-- Entidad Débil:  ordenes_mantenimiento (PK compuesta: id_vehiculo, numero_orden)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `autotrack_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `autotrack_db`;

-- Eliminar tablas en orden inverso para instalaciones limpias
DROP TABLE IF EXISTS `ordenes_mantenimiento`;
DROP TABLE IF EXISTS `vehiculos`;

-- -----------------------------------------------------------------------------
-- Tabla 1: Entidad Fuerte (vehiculos)
-- -----------------------------------------------------------------------------
CREATE TABLE `vehiculos` (
    `id_vehiculo`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `placa`                VARCHAR(15) NOT NULL,
    `marca`                VARCHAR(60) NOT NULL,
    `modelo`               VARCHAR(80) NOT NULL,
    `anio`                 SMALLINT UNSIGNED NOT NULL,
    `tipo_combustible`     ENUM('gasolina', 'diesel', 'hibrido', 'electrico', 'glp') NOT NULL DEFAULT 'gasolina',
    `kilometraje`          INT UNSIGNED NOT NULL DEFAULT 0,
    `propietario_nombre`   VARCHAR(120) NOT NULL,
    `propietario_telefono` VARCHAR(25) NOT NULL,
    `fecha_ingreso`        DATE NOT NULL,
    `estado`               ENUM('en_espera', 'en_reparacion', 'listo', 'entregado') NOT NULL DEFAULT 'en_espera',
    `requiere_grua`        TINYINT(1) NOT NULL DEFAULT 0,
    `notas_diagnostico`    TEXT NULL,
    `created_at`           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id_vehiculo`),
    UNIQUE KEY `uq_vehiculos_placa` (`placa`),
    INDEX `idx_vehiculos_estado` (`estado`),
    INDEX `idx_vehiculos_combustible` (`tipo_combustible`),
    INDEX `idx_vehiculos_marca` (`marca`),
    INDEX `idx_vehiculos_fecha_ingreso` (`fecha_ingreso`),
    INDEX `idx_vehiculos_propietario` (`propietario_nombre`),

    CONSTRAINT `chk_vehiculos_anio` CHECK (`anio` BETWEEN 1980 AND 2030),
    CONSTRAINT `chk_vehiculos_grua` CHECK (`requiere_grua` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Tabla 2: Entidad Débil (ordenes_mantenimiento)
-- Relación identificadora con vehiculos mediante PK compuesta (id_vehiculo, numero_orden)
-- -----------------------------------------------------------------------------
CREATE TABLE `ordenes_mantenimiento` (
    `id_vehiculo`         INT UNSIGNED NOT NULL,
    `numero_orden`        INT UNSIGNED NOT NULL,
    `fecha_servicio`      DATE NOT NULL,
    `tipo_servicio`       ENUM('preventivo', 'correctivo', 'diagnostico', 'frenos', 'suspension', 'electrico', 'carroceria') NOT NULL,
    `descripcion_trabajo` TEXT NOT NULL,
    `tecnico_asignado`    VARCHAR(100) NOT NULL,
    `costo_total`         DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `estado_orden`        ENUM('pendiente', 'en_proceso', 'completada', 'cancelada') NOT NULL DEFAULT 'pendiente',
    `created_at`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id_vehiculo`, `numero_orden`),
    INDEX `idx_ordenes_fecha` (`fecha_servicio`),
    INDEX `idx_ordenes_tipo` (`tipo_servicio`),
    INDEX `idx_ordenes_estado` (`estado_orden`),

    CONSTRAINT `fk_ordenes_vehiculo`
        FOREIGN KEY (`id_vehiculo`)
        REFERENCES `vehiculos` (`id_vehiculo`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT `chk_ordenes_numero` CHECK (`numero_orden` >= 1),
    CONSTRAINT `chk_ordenes_costo` CHECK (`costo_total` >= 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;