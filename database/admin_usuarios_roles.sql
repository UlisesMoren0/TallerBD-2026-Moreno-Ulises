-- Usuarios, roles y privilegios de MariaDB para el sistema de préstamos.
-- Necesita un usuario con permisos de administración (root), por eso va separado de base_datos.sql.
-- Se ejecuta después de base_datos.sql, porque da permiso sobre la función que ahí se crea:
--   sudo mariadb < database/admin_usuarios_roles.sql
-- Si vuelves a correr base_datos.sql, corre este otra vez: al borrar la función se pierde su permiso.
--
-- Antes de correrlo:
--   1. Cambia db_inventario por el nombre de tu base si es otro.
--   2. Cambia las contraseñas de ejemplo; las reales no se suben a GitHub.

-- Dos roles: uno opera el sistema y otro solo consulta (Situación 5)
CREATE ROLE IF NOT EXISTS rol_prestamos_admin;
CREATE ROLE IF NOT EXISTS rol_prestamos_consulta;

-- Administración: lee y modifica datos y ejecuta la función y el procedimiento.
-- No puede crear ni borrar tablas: eso solo lo hace quien instala.
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON db_inventario.* TO rol_prestamos_admin;

-- Consulta: solo lectura. Necesita EXECUTE de la función porque la usan los vencidos y el historial.
GRANT SELECT ON db_inventario.* TO rol_prestamos_consulta;
GRANT EXECUTE ON FUNCTION db_inventario.fn_dias_retraso TO rol_prestamos_consulta;

-- Un usuario de MariaDB por rol
CREATE USER IF NOT EXISTS 'prestamos_app'@'localhost' IDENTIFIED BY 'cambia_esta_clave_1';
CREATE USER IF NOT EXISTS 'prestamos_consulta'@'localhost' IDENTIFIED BY 'cambia_esta_clave_2';

GRANT rol_prestamos_admin TO 'prestamos_app'@'localhost';
GRANT rol_prestamos_consulta TO 'prestamos_consulta'@'localhost';

-- Sin rol por defecto, el usuario tendría el rol asignado pero no activo al conectarse
SET DEFAULT ROLE rol_prestamos_admin FOR 'prestamos_app'@'localhost';
SET DEFAULT ROLE rol_prestamos_consulta FOR 'prestamos_consulta'@'localhost';

-- Para revisar lo que quedó
SHOW GRANTS FOR rol_prestamos_admin;
SHOW GRANTS FOR rol_prestamos_consulta;
SHOW GRANTS FOR 'prestamos_app'@'localhost';
SHOW GRANTS FOR 'prestamos_consulta'@'localhost';

-- En config.php:
--   DB_USUARIO = prestamos_app            (administradores de la aplicación)
--   DB_USUARIO_CONSULTA = prestamos_consulta  (usuarios con rol Consulta; es opcional)
--
-- Prueba rápida de que el rol de consulta no puede modificar:
--   mariadb -u prestamos_consulta -p db_inventario
--   UPDATE equipos SET estado = 'BAJA' WHERE id_equipo = 1;
--   -> ERROR 1142: UPDATE command denied to user 'prestamos_consulta'@'localhost'
