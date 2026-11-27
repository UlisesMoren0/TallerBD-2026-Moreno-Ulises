-- Datos de prueba para desarrollo.
-- Se ejecuta después de 01_ddl_estructura.sql, sobre las tablas vacías:
--   mariadb -u <usuario> -p db_inventario < database/02_datos_prueba.sql
--
-- Usuarios de prueba (contraseña de los tres: Prueba2026)
--   admin     -> Administrador
--   lgarcia   -> Administrador
--   consulta  -> solo consulta
-- Son datos de prueba; en el servidor de la evaluación conviene cambiar la contraseña.

SET NAMES utf8mb4;

START TRANSACTION;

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

-- El estado de cada equipo coincide con los préstamos y mantenimientos de abajo
INSERT INTO equipos (id_equipo, num_inventario, descripcion, id_categoria, marca, modelo, estado, fecha_alta, fecha_baja) VALUES
    (1, 'INV-0001', 'Laptop de préstamo 01', 1, 'Dell', 'Latitude 5420', 'DISPONIBLE', '2026-08-17 09:00:00', NULL),
    (2, 'INV-0002', 'Laptop de préstamo 02', 1, 'Dell', 'Latitude 5420', 'PRESTADO', '2026-08-17 09:00:00', NULL),
    (3, 'INV-0003', 'Laptop de préstamo 03', 1, 'Dell', 'Latitude 5420', 'MANTENIMIENTO', '2026-08-17 09:00:00', NULL),
    (4, 'INV-0004', 'Proyector de sala', 2, 'Epson', 'PowerLite X49', 'PRESTADO', '2026-08-17 09:00:00', NULL),
    (5, 'INV-0005', 'Proyector portátil', 2, 'BenQ', 'MS550', 'DISPONIBLE', '2026-08-17 09:00:00', NULL),
    (6, 'INV-0006', 'Kit Arduino básico', 3, 'Arduino', 'Starter Kit', 'DISPONIBLE', '2026-08-17 09:00:00', NULL),
    (7, 'INV-0007', 'Switch de 8 puertos', 4, 'TP-Link', 'TL-SG108', 'DISPONIBLE', '2026-08-17 09:00:00', NULL),
    (8, 'INV-0008', 'Multímetro digital', 5, 'Fluke', '117', 'PRESTADO', '2026-08-17 09:00:00', NULL),
    (9, 'INV-0009', 'Adaptador USB-C a HDMI', 6, 'Anker', '7 en 1', 'DISPONIBLE', '2026-08-17 09:00:00', NULL),
    (10, 'INV-0010', 'Laptop de préstamo 04', 1, 'HP', 'ProBook 450', 'BAJA', '2026-08-17 09:00:00', '2026-10-15 10:00:00');

-- Préstamos ya devueltos (historial)
INSERT INTO prestamos (id_prestamo, id_equipo, id_solicitante, id_usuario_entrega, fecha_prestamo, fecha_prevista_devolucion, estado, observaciones) VALUES
    (1, 10, 3, 1, '2026-09-01 09:00:00', '2026-09-05 17:00:00', 'DEVUELTO', NULL),
    (2, 7, 1, 1, '2026-09-15 10:00:00', '2026-09-18 17:00:00', 'DEVUELTO', 'Con cable de red'),
    (3, 1, 2, 2, '2026-09-22 09:00:00', '2026-09-25 17:00:00', 'DEVUELTO', 'Incluye cargador'),
    (4, 5, 1, 1, '2026-09-28 09:00:00', '2026-09-30 17:00:00', 'DEVUELTO', NULL),
    (5, 4, 4, 2, '2026-10-05 09:00:00', '2026-10-06 17:00:00', 'DEVUELTO', NULL),
    (6, 4, 2, 1, '2026-10-28 08:30:00', '2026-10-30 17:00:00', 'DEVUELTO', 'Con control remoto'),
    (7, 3, 5, 1, '2026-11-10 09:00:00', '2026-11-14 18:00:00', 'DEVUELTO', 'Incluye cargador'),
    (8, 1, 2, 2, '2026-11-12 10:00:00', '2026-11-19 17:00:00', 'DEVUELTO', 'Incluye cargador');

-- Préstamos activos con fechas relativas a hoy, para que siempre haya uno vencido y dos al corriente
INSERT INTO prestamos (id_prestamo, id_equipo, id_solicitante, id_usuario_entrega, fecha_prestamo, fecha_prevista_devolucion, estado, observaciones) VALUES
    (9, 4, 1, 1, NOW() - INTERVAL 15 DAY, NOW() - INTERVAL 11 DAY, 'ACTIVO', 'Con control remoto'),
    (10, 8, 4, 2, NOW() - INTERVAL 8 DAY, NOW() + INTERVAL 3 DAY, 'ACTIVO', 'Con puntas de prueba'),
    (11, 2, 5, 1, NOW() - INTERVAL 1 DAY, NOW() + INTERVAL 2 DAY, 'ACTIVO', 'Incluye cargador');

INSERT INTO devoluciones (id_devolucion, id_prestamo, id_usuario_recibe, fecha_devolucion, condicion, observaciones) VALUES
    (1, 1, 1, '2026-09-05 12:00:00', 'ADECUADA', NULL),
    (2, 2, 1, '2026-09-18 16:30:00', 'ADECUADA', NULL),
    (3, 3, 2, '2026-09-24 12:10:00', 'ADECUADA', NULL),
    (4, 4, 1, '2026-09-30 09:50:00', 'CON_FALLA', 'La lámpara no enciende'),
    (5, 5, 2, '2026-10-06 12:00:00', 'ADECUADA', NULL),
    (6, 6, 1, '2026-10-30 15:10:00', 'ADECUADA', NULL),
    (7, 7, 1, '2026-11-14 16:20:00', 'CON_FALLA', 'Pantalla con líneas'),
    (8, 8, 2, '2026-11-19 08:40:00', 'ADECUADA', NULL);

-- El mantenimiento 2 sigue abierto (fecha_salida NULL), por eso INV-0003 está en MANTENIMIENTO
INSERT INTO mantenimientos (id_mantenimiento, id_equipo, id_usuario, fecha_ingreso, fecha_salida, motivo, observaciones) VALUES
    (1, 5, 1, '2026-09-30 10:00:00', '2026-10-03 13:30:00', 'Cambio de lámpara', 'Falla reportada al devolver el préstamo #4'),
    (2, 3, 1, '2026-11-14 16:25:00', NULL, 'Falla de pantalla', 'Falla reportada al devolver el préstamo #7');

COMMIT;
