-- Sistema de control de préstamos de equipo tecnológico
-- Taller de Bases de Datos · Proyecto Integrador 2026 · Ulises Moreno
--
-- Reconstruye la base completa: tablas, función, procedimiento, trigger,
-- datos de prueba, consultas y pruebas de transacciones.
-- Se ejecuta sobre una base ya creada (en el servidor es la que te asignan):
--   mariadb -u <usuario> -p <nombre_de_la_base> < database/base_datos.sql
--
-- Ojo: borra y vuelve a crear todo, no lo corras sobre datos que quieras conservar.
-- Los usuarios, roles y privilegios de MariaDB van aparte en admin_usuarios_roles.sql.
--
-- Usuarios de prueba de la aplicación (contraseña de todos: Prueba2026)
--   admin y lgarcia -> Administrador · consulta -> solo consulta · erios -> inactivo

SET NAMES utf8mb4;


-- 1. Limpieza
-- Primero lo procedural y luego las tablas, de la más dependiente a la menos.

DROP TRIGGER IF EXISTS trg_prestamos_antes_insertar;
DROP PROCEDURE IF EXISTS sp_registrar_prestamo;
DROP FUNCTION IF EXISTS fn_dias_retraso;

DROP TABLE IF EXISTS devoluciones;
DROP TABLE IF EXISTS prestamos;
DROP TABLE IF EXISTS mantenimientos;
DROP TABLE IF EXISTS equipos;
DROP TABLE IF EXISTS solicitantes;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS departamentos;
DROP TABLE IF EXISTS categorias;


-- 2. Tablas
-- Todas las llaves foráneas son RESTRICT: no se borra nada que tenga historial (Situación 4).

-- Catálogo de tipos de equipo
CREATE TABLE categorias (
    id_categoria  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nombre        VARCHAR(60)   NOT NULL,
    descripcion   VARCHAR(200)  NULL,
    CONSTRAINT pk_categorias        PRIMARY KEY (id_categoria),
    CONSTRAINT uq_categorias_nombre UNIQUE (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Categorías de equipo (laptop, proyector, red, etc.)';

-- Catálogo de áreas de la institución
CREATE TABLE departamentos (
    id_departamento INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre          VARCHAR(80)  NOT NULL,
    CONSTRAINT pk_departamentos        PRIMARY KEY (id_departamento),
    CONSTRAINT uq_departamentos_nombre UNIQUE (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Departamentos o áreas de la institución';

-- Quienes usan la aplicación; el rol separa a quien administra de quien solo consulta (Situación 5).
-- Solo se guarda el hash de la contraseña (password_hash de PHP).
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

-- Personas que piden equipo. No se borran si tienen préstamos: se desactivan (activo = 0).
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

-- Una fila por cada pieza física (cinco laptops iguales = cinco filas).
-- BAJA saca al equipo del inventario activo sin perder su historial.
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

-- Cada vez que un equipo sale de servicio (Situación 3). fecha_salida NULL = sigue en revisión.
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

-- Un préstamo une equipo, solicitante y el usuario que lo entregó.
-- equipo_activo vale id_equipo mientras el préstamo está ACTIVO y NULL al devolverse.
-- Con UNIQUE encima, MariaDB no acepta dos préstamos activos del mismo equipo (Situación 1);
-- los NULL no chocan entre sí, así que el historial puede repetir el equipo sin problema.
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

-- Una devolución cierra exactamente un préstamo (UNIQUE en id_prestamo). El préstamo no se borra.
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


-- 3. Función, procedimiento y trigger
-- DELIMITER cambia el fin de instrucción a $$ para que los ; de adentro no corten el bloque.

DELIMITER $$

-- Días completos de retraso de un préstamo.
-- Si sigue activo se compara contra hoy; si ya regresó, contra el día en que regresó.
-- Si todavía no vence o regresó a tiempo, devuelve 0.
-- La usan la pestaña de vencidos y el historial.
CREATE FUNCTION fn_dias_retraso(p_id_prestamo INT UNSIGNED)
RETURNS INT
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_prevista DATETIME;
    DECLARE v_regreso  DATETIME;

    SELECT p.fecha_prevista_devolucion, COALESCE(d.fecha_devolucion, NOW())
      INTO v_prevista, v_regreso
      FROM prestamos p
      LEFT JOIN devoluciones d ON d.id_prestamo = p.id_prestamo
     WHERE p.id_prestamo = p_id_prestamo;

    RETURN GREATEST(TIMESTAMPDIFF(DAY, v_prevista, v_regreso), 0);
END$$

-- Registra un préstamo completo en una sola transacción (Situaciones 1, 2 y 3).
-- Lo llama prestamo-form.php y devuelve el id del préstamo nuevo en p_id_prestamo.
CREATE PROCEDURE sp_registrar_prestamo(
    IN  p_id_equipo      INT UNSIGNED,
    IN  p_id_solicitante INT UNSIGNED,
    IN  p_id_usuario     INT UNSIGNED,
    IN  p_fecha_prestamo DATETIME,
    IN  p_fecha_prevista DATETIME,
    IN  p_observaciones  VARCHAR(255) CHARACTER SET utf8mb4,
    OUT p_id_prestamo    INT UNSIGNED
)
BEGIN
    DECLARE v_estado VARCHAR(20);
    DECLARE v_activo TINYINT;

    -- si algo falla a la mitad: se deshace todo y el error le llega a PHP tal cual
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- FOR UPDATE bloquea la fila del equipo hasta el COMMIT o ROLLBACK.
    -- Si otro encargado presta el mismo equipo al mismo tiempo, espera aquí y luego lo ve PRESTADO.
    SELECT estado INTO v_estado
      FROM equipos
     WHERE id_equipo = p_id_equipo
       FOR UPDATE;

    IF v_estado IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El equipo no existe.';
    ELSEIF v_estado = 'PRESTADO' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ese equipo ya está prestado. Primero hay que registrar su devolución.';
    ELSEIF v_estado = 'MANTENIMIENTO' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ese equipo está en mantenimiento y no se puede prestar.';
    ELSEIF v_estado = 'BAJA' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ese equipo está dado de baja.';
    END IF;

    SELECT activo INTO v_activo
      FROM solicitantes
     WHERE id_solicitante = p_id_solicitante;

    IF v_activo IS NULL OR v_activo = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El solicitante no existe o está inactivo.';
    END IF;

    INSERT INTO prestamos (id_equipo, id_solicitante, id_usuario_entrega,
                           fecha_prestamo, fecha_prevista_devolucion, observaciones)
    VALUES (p_id_equipo, p_id_solicitante, p_id_usuario,
            p_fecha_prestamo, p_fecha_prevista, p_observaciones);

    SET p_id_prestamo = LAST_INSERT_ID();

    UPDATE equipos SET estado = 'PRESTADO' WHERE id_equipo = p_id_equipo;

    COMMIT;
END$$

-- Situación 3 desde la propia base: aunque alguien inserte un préstamo directo en SQL
-- (sin pasar por la aplicación), no se abre uno para un equipo que no está DISPONIBLE.
-- Solo revisa los préstamos ACTIVO, así se puede cargar historial ya devuelto.
CREATE TRIGGER trg_prestamos_antes_insertar
BEFORE INSERT ON prestamos
FOR EACH ROW
BEGIN
    DECLARE v_estado VARCHAR(20);

    IF NEW.estado = 'ACTIVO' THEN
        SELECT estado INTO v_estado
          FROM equipos
         WHERE id_equipo = NEW.id_equipo;

        IF v_estado <> 'DISPONIBLE' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'El equipo no está disponible: no se puede abrir un préstamo.';
        END IF;
    END IF;
END$$

DELIMITER ;


-- 4. Datos de prueba

INSERT INTO categorias (id_categoria, nombre, descripcion) VALUES
    (1, 'Laptop', 'Computadoras portátiles'),
    (2, 'Proyector', 'Proyectores para aulas y eventos'),
    (3, 'Kit de electrónica', 'Kits de Arduino, sensores y componentes'),
    (4, 'Equipo de red', 'Switches, routers y puntos de acceso'),
    (5, 'Herramienta de diagnóstico', 'Multímetros, probadores de cable, etc.'),
    (6, 'Adaptador y accesorio', 'Adaptadores, cables y accesorios');

INSERT INTO departamentos (id_departamento, nombre) VALUES
    (1, 'Dirección Académica'),
    (2, 'Servicios Escolares'),
    (3, 'Recursos Humanos'),
    (4, 'Vinculación'),
    (5, 'Biblioteca'),
    (6, 'Administración');

-- El hash se generó con password_hash('Prueba2026', PASSWORD_DEFAULT) en PHP
INSERT INTO usuarios (id_usuario, nombre_usuario, nombre_completo, password_hash, rol, activo) VALUES
    (1, 'admin', 'Rosa Martínez', '$2y$10$5pcVD.XWBH4C2mKNVc5MOO/UFXnB2regSkNt/EAkN7Py4MUYjznWq', 'ADMINISTRADOR', 1),
    (2, 'lgarcia', 'Luis García', '$2y$10$5pcVD.XWBH4C2mKNVc5MOO/UFXnB2regSkNt/EAkN7Py4MUYjznWq', 'ADMINISTRADOR', 1),
    (3, 'consulta', 'Pedro Vega', '$2y$10$5pcVD.XWBH4C2mKNVc5MOO/UFXnB2regSkNt/EAkN7Py4MUYjznWq', 'CONSULTA', 1),
    (4, 'erios', 'Elena Ríos', '$2y$10$5pcVD.XWBH4C2mKNVc5MOO/UFXnB2regSkNt/EAkN7Py4MUYjznWq', 'CONSULTA', 0);

INSERT INTO solicitantes (id_solicitante, num_institucional, nombre, id_departamento, activo, fecha_registro) VALUES
    (1, 'E-1042', 'Laura Hernández Ruiz', 1, 1, '2026-08-20 09:00:00'),
    (2, 'E-0877', 'Carlos Mendoza Lara', 2, 1, '2026-08-20 09:00:00'),
    (3, 'E-1190', 'María Fernanda Ortiz', 3, 1, '2026-08-20 09:00:00'),
    (4, 'E-0653', 'Jorge Salinas Peña', 4, 1, '2026-08-20 09:00:00'),
    (5, 'E-1233', 'Ana Karen Torres', 5, 1, '2026-08-20 09:00:00'),
    (6, 'E-0412', 'Roberto Cuevas Díaz', 6, 0, '2026-08-20 09:00:00');

-- INV-0002, INV-0004 e INV-0008 entran disponibles: el procedimiento los presta más abajo
INSERT INTO equipos (id_equipo, num_inventario, descripcion, id_categoria, marca, modelo, estado, fecha_alta, fecha_baja) VALUES
    (1, 'INV-0001', 'Laptop de préstamo 01', 1, 'Dell', 'Latitude 5420', 'DISPONIBLE', '2026-08-17 09:00:00', NULL),
    (2, 'INV-0002', 'Laptop de préstamo 02', 1, 'Dell', 'Latitude 5420', 'DISPONIBLE', '2026-08-17 09:00:00', NULL),
    (3, 'INV-0003', 'Laptop de préstamo 03', 1, 'Dell', 'Latitude 5420', 'MANTENIMIENTO', '2026-08-17 09:00:00', NULL),
    (4, 'INV-0004', 'Proyector de sala', 2, 'Epson', 'PowerLite X49', 'DISPONIBLE', '2026-08-17 09:00:00', NULL),
    (5, 'INV-0005', 'Proyector portátil', 2, 'BenQ', 'MS550', 'DISPONIBLE', '2026-08-17 09:00:00', NULL),
    (6, 'INV-0006', 'Kit Arduino básico', 3, 'Arduino', 'Starter Kit', 'DISPONIBLE', '2026-08-17 09:00:00', NULL),
    (7, 'INV-0007', 'Switch de 8 puertos', 4, 'TP-Link', 'TL-SG108', 'DISPONIBLE', '2026-08-17 09:00:00', NULL),
    (8, 'INV-0008', 'Multímetro digital', 5, 'Fluke', '117', 'DISPONIBLE', '2026-08-17 09:00:00', NULL),
    (9, 'INV-0009', 'Adaptador USB-C a HDMI', 6, 'Anker', '7 en 1', 'DISPONIBLE', '2026-08-17 09:00:00', NULL),
    (10, 'INV-0010', 'Laptop de préstamo 04', 1, 'HP', 'ProBook 450', 'BAJA', '2026-08-17 09:00:00', '2026-10-15 10:00:00');

-- Historial: préstamos ya devueltos (el trigger no los revisa porque no son ACTIVO)
INSERT INTO prestamos (id_prestamo, id_equipo, id_solicitante, id_usuario_entrega, fecha_prestamo, fecha_prevista_devolucion, estado, observaciones) VALUES
    (1, 10, 3, 1, '2026-09-01 09:00:00', '2026-09-05 17:00:00', 'DEVUELTO', NULL),
    (2, 7, 1, 1, '2026-09-15 10:00:00', '2026-09-18 17:00:00', 'DEVUELTO', 'Con cable de red'),
    (3, 1, 2, 2, '2026-09-22 09:00:00', '2026-09-25 17:00:00', 'DEVUELTO', 'Incluye cargador'),
    (4, 5, 1, 1, '2026-09-28 09:00:00', '2026-09-30 17:00:00', 'DEVUELTO', NULL),
    (5, 4, 4, 2, '2026-10-05 09:00:00', '2026-10-06 17:00:00', 'DEVUELTO', NULL),
    (6, 4, 2, 1, '2026-10-28 08:30:00', '2026-10-30 17:00:00', 'DEVUELTO', 'Con control remoto'),
    (7, 3, 5, 1, '2026-11-10 09:00:00', '2026-11-14 18:00:00', 'DEVUELTO', 'Incluye cargador'),
    (8, 1, 2, 2, '2026-11-12 10:00:00', '2026-11-19 17:00:00', 'DEVUELTO', 'Incluye cargador');

-- La devolución 6 llegó un día tarde, para que el historial muestre un retraso
INSERT INTO devoluciones (id_devolucion, id_prestamo, id_usuario_recibe, fecha_devolucion, condicion, observaciones) VALUES
    (1, 1, 1, '2026-09-05 12:00:00', 'ADECUADA', NULL),
    (2, 2, 1, '2026-09-18 16:30:00', 'ADECUADA', NULL),
    (3, 3, 2, '2026-09-24 12:10:00', 'ADECUADA', NULL),
    (4, 4, 1, '2026-09-30 09:50:00', 'CON_FALLA', 'La lámpara no enciende'),
    (5, 5, 2, '2026-10-06 12:00:00', 'ADECUADA', NULL),
    (6, 6, 1, '2026-10-31 18:10:00', 'ADECUADA', 'Regresó un día tarde'),
    (7, 7, 1, '2026-11-14 16:20:00', 'CON_FALLA', 'Pantalla con líneas'),
    (8, 8, 2, '2026-11-19 08:40:00', 'ADECUADA', NULL);

-- El mantenimiento 2 sigue abierto (fecha_salida NULL): por eso INV-0003 está en MANTENIMIENTO
INSERT INTO mantenimientos (id_mantenimiento, id_equipo, id_usuario, fecha_ingreso, fecha_salida, motivo, observaciones) VALUES
    (1, 5, 1, '2026-09-30 10:00:00', '2026-10-03 13:30:00', 'Cambio de lámpara', 'Falla reportada al devolver el préstamo #4'),
    (2, 3, 1, '2026-11-14 16:25:00', NULL, 'Falla de pantalla', 'Falla reportada al devolver el préstamo #7');

-- Préstamos activos con el mismo procedimiento que usa la aplicación.
-- Las fechas son relativas a hoy para que siempre haya uno vencido y dos al corriente.
CALL sp_registrar_prestamo(4, 1, 1, NOW() - INTERVAL 15 DAY, NOW() - INTERVAL 11 DAY, 'Con control remoto', @id_prestamo);
CALL sp_registrar_prestamo(8, 4, 2, NOW() - INTERVAL 8 DAY, NOW() + INTERVAL 3 DAY, 'Con puntas de prueba', @id_prestamo);
CALL sp_registrar_prestamo(2, 5, 1, NOW() - INTERVAL 1 DAY, NOW() + INTERVAL 2 DAY, 'Incluye cargador', @id_prestamo);


-- 5. Consultas que pide la solicitud (las mismas que usa la aplicación)

-- Consulta 1: listado general de equipos y su situación actual
SELECT e.num_inventario, e.descripcion, c.nombre AS categoria,
       e.marca, e.modelo, e.estado
  FROM equipos e
 INNER JOIN categorias c ON c.id_categoria = e.id_categoria
 ORDER BY e.num_inventario;

-- Consulta 2: equipos disponibles
SELECT e.num_inventario, e.descripcion, c.nombre AS categoria
  FROM equipos e
 INNER JOIN categorias c ON c.id_categoria = e.id_categoria
 WHERE e.estado = 'DISPONIBLE'
 ORDER BY e.num_inventario;

-- Consulta 3: préstamos activos y quién tiene cada equipo
SELECT p.id_prestamo, e.num_inventario, e.descripcion,
       s.nombre AS solicitante, d.nombre AS departamento,
       p.fecha_prestamo, p.fecha_prevista_devolucion,
       u.nombre_completo AS registro
  FROM prestamos p
 INNER JOIN equipos e       ON e.id_equipo = p.id_equipo
 INNER JOIN solicitantes s  ON s.id_solicitante = p.id_solicitante
 INNER JOIN departamentos d ON d.id_departamento = s.id_departamento
 INNER JOIN usuarios u      ON u.id_usuario = p.id_usuario_entrega
 WHERE p.estado = 'ACTIVO'
 ORDER BY p.fecha_prevista_devolucion;

-- Consulta 4: préstamos vencidos y días de retraso (usa la función)
SELECT p.id_prestamo, e.num_inventario, s.nombre AS solicitante,
       p.fecha_prevista_devolucion,
       fn_dias_retraso(p.id_prestamo) AS dias_retraso
  FROM prestamos p
 INNER JOIN equipos e      ON e.id_equipo = p.id_equipo
 INNER JOIN solicitantes s ON s.id_solicitante = p.id_solicitante
 WHERE p.estado = 'ACTIVO'
   AND p.fecha_prevista_devolucion < NOW()
 ORDER BY p.fecha_prevista_devolucion;

-- Consulta 5a: historial de una persona.
-- LEFT JOIN para que también salgan los préstamos que no se han devuelto.
SET @id_solicitante = 1;
SELECT p.id_prestamo, e.num_inventario, e.descripcion,
       p.fecha_prestamo, p.fecha_prevista_devolucion, p.estado,
       dv.fecha_devolucion, dv.condicion,
       fn_dias_retraso(p.id_prestamo) AS dias_retraso
  FROM prestamos p
 INNER JOIN equipos e      ON e.id_equipo = p.id_equipo
  LEFT JOIN devoluciones dv ON dv.id_prestamo = p.id_prestamo
 WHERE p.id_solicitante = @id_solicitante
 ORDER BY p.fecha_prestamo DESC;

-- Consulta 5b: historial de un equipo
SET @id_equipo = 4;
SELECT p.id_prestamo, s.nombre AS solicitante,
       p.fecha_prestamo, p.fecha_prevista_devolucion, p.estado,
       dv.fecha_devolucion, dv.condicion,
       fn_dias_retraso(p.id_prestamo) AS dias_retraso
  FROM prestamos p
 INNER JOIN solicitantes s ON s.id_solicitante = p.id_solicitante
  LEFT JOIN devoluciones dv ON dv.id_prestamo = p.id_prestamo
 WHERE p.id_equipo = @id_equipo
 ORDER BY p.fecha_prestamo DESC;

-- Otras: equipos por estado (tarjetas del panel)
SELECT estado, COUNT(*) AS total
  FROM equipos
 GROUP BY estado;

-- Otras: préstamos de cada solicitante (listado de solicitantes)
SELECT s.nombre, d.nombre AS departamento,
       COUNT(p.id_prestamo) AS total_prestamos,
       SUM(CASE WHEN p.estado = 'ACTIVO' THEN 1 ELSE 0 END) AS prestamos_activos
  FROM solicitantes s
 INNER JOIN departamentos d ON d.id_departamento = s.id_departamento
  LEFT JOIN prestamos p ON p.id_solicitante = s.id_solicitante
 GROUP BY s.id_solicitante, s.nombre, d.nombre
 ORDER BY s.nombre;


-- 6. Operaciones y pruebas de transacciones
-- Esta parte corre sola y deja los datos igual que estaban, porque termina en ROLLBACK.

-- INSERT, UPDATE y DELETE dentro de una transacción que al final se deshace
START TRANSACTION;

INSERT INTO equipos (num_inventario, descripcion, id_categoria, marca, modelo)
VALUES ('INV-PRUEBA', 'Equipo de prueba', 1, 'Genérica', NULL);

UPDATE equipos
   SET descripcion = 'Equipo de prueba editado'
 WHERE num_inventario = 'INV-PRUEBA';

DELETE FROM solicitantes WHERE id_solicitante = 6;  -- Roberto no tiene préstamos, sí se puede

SELECT 'dentro de la transacción' AS momento,
       (SELECT COUNT(*) FROM equipos WHERE num_inventario = 'INV-PRUEBA') AS equipo_prueba,
       (SELECT COUNT(*) FROM solicitantes WHERE id_solicitante = 6) AS roberto;

ROLLBACK;

SELECT 'después del ROLLBACK' AS momento,
       (SELECT COUNT(*) FROM equipos WHERE num_inventario = 'INV-PRUEBA') AS equipo_prueba,
       (SELECT COUNT(*) FROM solicitantes WHERE id_solicitante = 6) AS roberto;

-- Las pruebas siguientes provocan errores a propósito, por eso van comentadas.
-- Para la demostración se copian una por una en la consola de MariaDB.
--
-- Prueba A · el procedimiento no presta un equipo en mantenimiento (Situación 3):
--   CALL sp_registrar_prestamo(3, 2, 1, NOW(), NOW() + INTERVAL 2 DAY, NULL, @id);
--   -> ERROR 1644: Ese equipo está en mantenimiento y no se puede prestar.
--
-- Prueba B · el trigger frena un INSERT directo que se salta la aplicación:
--   INSERT INTO prestamos (id_equipo, id_solicitante, id_usuario_entrega, fecha_prevista_devolucion)
--   VALUES (3, 2, 1, NOW() + INTERVAL 1 DAY);
--   -> ERROR 1644: El equipo no está disponible: no se puede abrir un préstamo.
--
-- Prueba C · aunque el estado del equipo estuviera mal, el UNIQUE de equipo_activo
-- no deja dos préstamos activos del mismo equipo (segunda línea de defensa):
--   START TRANSACTION;
--   UPDATE equipos SET estado = 'DISPONIBLE' WHERE id_equipo = 4;
--   INSERT INTO prestamos (id_equipo, id_solicitante, id_usuario_entrega, fecha_prevista_devolucion)
--   VALUES (4, 2, 1, NOW() + INTERVAL 1 DAY);
--   -> ERROR 1062: Duplicate entry '4' for key 'uq_prestamos_equipo_activo'
--   ROLLBACK;
--
-- Prueba D · un DELETE que la llave foránea impide (Situación 4):
--   DELETE FROM solicitantes WHERE id_solicitante = 1;
--   -> ERROR 1451: Cannot delete or update a parent row: a foreign key constraint fails
--
-- Prueba E · dos encargados al mismo tiempo (Situación 1). Se abren dos consolas:
--   Consola 1: START TRANSACTION;
--              SELECT estado FROM equipos WHERE id_equipo = 5 FOR UPDATE;
--              UPDATE equipos SET estado = 'PRESTADO' WHERE id_equipo = 5;
--   Consola 2: CALL sp_registrar_prestamo(5, 3, 2, NOW(), NOW() + INTERVAL 1 DAY, NULL, @id);
--              -> se queda esperando, porque la consola 1 tiene bloqueado el equipo
--   Consola 1: COMMIT;
--   Consola 2: -> ERROR 1644: Ese equipo ya está prestado. Primero hay que registrar su devolución.
--   Para dejarlo como estaba: UPDATE equipos SET estado = 'DISPONIBLE' WHERE id_equipo = 5;
--
-- Prueba F · un préstamo correcto con el procedimiento:
--   CALL sp_registrar_prestamo(5, 3, 1, NOW(), NOW() + INTERVAL 2 DAY, 'Prueba', @id);
--   SELECT @id;
--   SELECT estado FROM equipos WHERE id_equipo = 5;   -> PRESTADO
