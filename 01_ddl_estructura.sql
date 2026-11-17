-- =============================================================================
-- Taller de Bases de Datos - Proyecto Integrador 2026
-- Sistema de control de préstamos de equipo tecnológico
-- Avance 1 (16-nov-2026): Estructura de la base de datos (DDL)
--
-- Autor      : Ulises Moreno
-- Motor      : MariaDB 11.8.x (InnoDB, utf8mb4)
-- Contenido  : tablas, claves primarias, claves foráneas, restricciones
--              (UNIQUE / CHECK) e índices.
--
-- USO: este script NO crea la base de datos ni usa contraseñas. Se ejecuta
--      sobre una base ya existente (p. ej. db_inventario):
--
--          mariadb -u <usuario> -p db_inventario < database/01_ddl_estructura.sql
--
--      Si se tienen privilegios para crear bases de datos, se puede preparar
--      antes con:
--          CREATE DATABASE IF NOT EXISTS db_inventario
--              CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--
-- ADVERTENCIA: el script elimina (DROP) y vuelve a crear las tablas del
--      sistema para poder reconstruir la estructura desde cero. No ejecutarlo
--      sobre una base con datos que se quieran conservar.
-- =============================================================================

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- 0. Limpieza (orden inverso a las dependencias entre tablas)
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS devoluciones;
DROP TABLE IF EXISTS prestamos;
DROP TABLE IF EXISTS mantenimientos;
DROP TABLE IF EXISTS equipos;
DROP TABLE IF EXISTS solicitantes;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS departamentos;
DROP TABLE IF EXISTS categorias;

-- -----------------------------------------------------------------------------
-- 1. Tablas de catálogo
-- -----------------------------------------------------------------------------

-- Tipos de equipo: laptop, proyector, kit de electrónica, equipo de red, etc.
CREATE TABLE categorias (
    id_categoria  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nombre        VARCHAR(60)   NOT NULL,
    descripcion   VARCHAR(200)  NULL,
    CONSTRAINT pk_categorias        PRIMARY KEY (id_categoria),
    CONSTRAINT uq_categorias_nombre UNIQUE (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Categorías de equipo (laptop, proyector, red, etc.)';

-- Departamentos o áreas a las que pertenecen los solicitantes.
CREATE TABLE departamentos (
    id_departamento INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre          VARCHAR(80)  NOT NULL,
    CONSTRAINT pk_departamentos        PRIMARY KEY (id_departamento),
    CONSTRAINT uq_departamentos_nombre UNIQUE (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Departamentos o áreas de la institución';

-- -----------------------------------------------------------------------------
-- 2. Usuarios del sistema (quienes operan la aplicación web)
--    El rol de aplicación distingue a quien administra los registros de quien
--    solo consulta (Situación 5). Es independiente de los roles/privilegios
--    de MariaDB, que se definirán en un script administrativo separado.
--    Solo se guarda el hash de la contraseña (password_hash de PHP), nunca la
--    contraseña en texto plano.
-- -----------------------------------------------------------------------------
CREATE TABLE usuarios (
    id_usuario      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nombre_usuario  VARCHAR(30)   NOT NULL,
    nombre_completo VARCHAR(100)  NOT NULL,
    password_hash   VARCHAR(255)  NOT NULL,
    rol             ENUM('ADMINISTRADOR','CONSULTA') NOT NULL DEFAULT 'CONSULTA',
    activo          TINYINT(1)    NOT NULL DEFAULT 1,
    fecha_alta      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_usuarios        PRIMARY KEY (id_usuario),
    CONSTRAINT uq_usuarios_nombre UNIQUE (nombre_usuario),
    CONSTRAINT ck_usuarios_activo CHECK (activo IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Usuarios de la aplicación web y su rol (administrador o consulta)';

-- -----------------------------------------------------------------------------
-- 3. Solicitantes
--    Una misma persona puede tener muchos préstamos (1:N con prestamos).
--    Se desactiva (activo = 0) en lugar de borrarse, para conservar el
--    historial.
-- -----------------------------------------------------------------------------
CREATE TABLE solicitantes (
    id_solicitante    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    num_institucional VARCHAR(20)  NOT NULL,
    nombre            VARCHAR(100) NOT NULL,
    id_departamento   INT UNSIGNED NOT NULL,
    activo            TINYINT(1)   NOT NULL DEFAULT 1,
    fecha_registro    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_solicitantes              PRIMARY KEY (id_solicitante),
    CONSTRAINT uq_solicitantes_num_inst     UNIQUE (num_institucional),
    CONSTRAINT ck_solicitantes_activo       CHECK (activo IN (0,1)),
    CONSTRAINT fk_solicitantes_departamento FOREIGN KEY (id_departamento)
        REFERENCES departamentos (id_departamento)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Personas que solicitan equipo en préstamo';

-- -----------------------------------------------------------------------------
-- 4. Equipos
--    Cada equipo físico es un registro distinto con su propio número de
--    inventario (cinco laptops iguales = cinco filas).
--    estado: DISPONIBLE | PRESTADO | MANTENIMIENTO (fuera de servicio) |
--            BAJA (retirado del inventario activo, se conserva su historial).
--    Los equipos NO se eliminan físicamente: se marcan como BAJA
--    (Situación 4).
-- -----------------------------------------------------------------------------
CREATE TABLE equipos (
    id_equipo      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    num_inventario VARCHAR(30)  NOT NULL,
    descripcion    VARCHAR(150) NOT NULL,
    id_categoria   INT UNSIGNED NOT NULL,
    marca          VARCHAR(50)  NOT NULL,
    modelo         VARCHAR(50)  NULL,
    estado         ENUM('DISPONIBLE','PRESTADO','MANTENIMIENTO','BAJA')
                   NOT NULL DEFAULT 'DISPONIBLE',
    fecha_alta     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_baja     DATETIME     NULL,
    CONSTRAINT pk_equipos                PRIMARY KEY (id_equipo),
    CONSTRAINT uq_equipos_num_inventario UNIQUE (num_inventario),
    CONSTRAINT fk_equipos_categoria      FOREIGN KEY (id_categoria)
        REFERENCES categorias (id_categoria)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    INDEX idx_equipos_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Equipos bajo resguardo, identificados individualmente';

-- -----------------------------------------------------------------------------
-- 5. Mantenimientos
--    Registro de cada ocasión en que un equipo se retira del servicio por
--    falla o revisión (Situación 3). fecha_salida NULL = sigue en revisión.
-- -----------------------------------------------------------------------------
CREATE TABLE mantenimientos (
    id_mantenimiento INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_equipo        INT UNSIGNED NOT NULL,
    id_usuario       INT UNSIGNED NOT NULL COMMENT 'Usuario que registró el mantenimiento',
    fecha_ingreso    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_salida     DATETIME     NULL,
    motivo           VARCHAR(255) NOT NULL,
    observaciones    VARCHAR(255) NULL,
    CONSTRAINT pk_mantenimientos         PRIMARY KEY (id_mantenimiento),
    CONSTRAINT fk_mantenimientos_equipo  FOREIGN KEY (id_equipo)
        REFERENCES equipos (id_equipo)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_mantenimientos_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios (id_usuario)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT ck_mantenimientos_fechas
        CHECK (fecha_salida IS NULL OR fecha_salida >= fecha_ingreso),
    INDEX idx_mantenimientos_equipo (id_equipo, fecha_salida)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Historial de mantenimientos o fallas de los equipos';

-- -----------------------------------------------------------------------------
-- 6. Préstamos
--    Un préstamo relaciona un equipo, un solicitante y el usuario que entregó.
--    estado: ACTIVO (aún no devuelto) | DEVUELTO.
--
--    Protección contra préstamo duplicado (Situación 1):
--    equipo_activo vale id_equipo mientras el préstamo está ACTIVO y NULL
--    cuando ya fue devuelto. Al tener un índice UNIQUE, MariaDB rechaza un
--    segundo préstamo ACTIVO del mismo equipo (los NULL no chocan entre sí),
--    aun si dos encargados registran a la vez.
-- -----------------------------------------------------------------------------
CREATE TABLE prestamos (
    id_prestamo               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_equipo                 INT UNSIGNED NOT NULL,
    id_solicitante            INT UNSIGNED NOT NULL,
    id_usuario_entrega        INT UNSIGNED NOT NULL COMMENT 'Usuario que registró la entrega',
    fecha_prestamo            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_prevista_devolucion DATETIME     NOT NULL,
    estado                    ENUM('ACTIVO','DEVUELTO') NOT NULL DEFAULT 'ACTIVO',
    observaciones             VARCHAR(255) NULL,
    equipo_activo             INT UNSIGNED
        GENERATED ALWAYS AS (IF(estado = 'ACTIVO', id_equipo, NULL)) STORED,
    CONSTRAINT pk_prestamos PRIMARY KEY (id_prestamo),
    CONSTRAINT fk_prestamos_equipo      FOREIGN KEY (id_equipo)
        REFERENCES equipos (id_equipo)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_prestamos_solicitante FOREIGN KEY (id_solicitante)
        REFERENCES solicitantes (id_solicitante)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_prestamos_usuario     FOREIGN KEY (id_usuario_entrega)
        REFERENCES usuarios (id_usuario)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT ck_prestamos_fechas
        CHECK (fecha_prevista_devolucion >= fecha_prestamo),
    CONSTRAINT uq_prestamos_equipo_activo UNIQUE (equipo_activo),
    INDEX idx_prestamos_solicitante (id_solicitante),
    INDEX idx_prestamos_vencimiento (estado, fecha_prevista_devolucion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Préstamos de equipo (activos e históricos)';

-- -----------------------------------------------------------------------------
-- 7. Devoluciones
--    Una devolución cierra exactamente un préstamo (relación 1:1, garantizada
--    por UNIQUE en id_prestamo). El préstamo original no se borra, por lo que
--    el historial se conserva.
-- -----------------------------------------------------------------------------
CREATE TABLE devoluciones (
    id_devolucion     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_prestamo       INT UNSIGNED NOT NULL,
    id_usuario_recibe INT UNSIGNED NOT NULL COMMENT 'Usuario que recibió el equipo',
    fecha_devolucion  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    condicion         ENUM('ADECUADA','CON_FALLA') NOT NULL DEFAULT 'ADECUADA',
    observaciones     VARCHAR(255) NULL,
    CONSTRAINT pk_devoluciones          PRIMARY KEY (id_devolucion),
    CONSTRAINT uq_devoluciones_prestamo UNIQUE (id_prestamo),
    CONSTRAINT fk_devoluciones_prestamo FOREIGN KEY (id_prestamo)
        REFERENCES prestamos (id_prestamo)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_devoluciones_usuario  FOREIGN KEY (id_usuario_recibe)
        REFERENCES usuarios (id_usuario)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Devoluciones de equipo: fecha, quién recibió y condición';

-- =============================================================================
-- Fin del script de estructura (DDL).
-- Pendiente en avances posteriores: datos iniciales, procedimiento almacenado,
-- función, trigger y script administrativo de usuarios, roles y privilegios.
-- =============================================================================
