-- Consultas que pide la solicitud, las mismas que usa la aplicación en PHP.
-- En PHP los valores llegan como parámetros (:id); aquí se simulan con variables (@id).

-- 1. Listado general de equipos y su situación actual
SELECT e.num_inventario, e.descripcion, c.nombre AS categoria,
       e.marca, e.modelo, e.estado
  FROM equipos e
 INNER JOIN categorias c ON c.id_categoria = e.id_categoria
 ORDER BY e.num_inventario;

-- 2. Equipos disponibles
SELECT e.num_inventario, e.descripcion, c.nombre AS categoria
  FROM equipos e
 INNER JOIN categorias c ON c.id_categoria = e.id_categoria
 WHERE e.estado = 'DISPONIBLE'
 ORDER BY e.num_inventario;

-- 3. Préstamos activos y quién tiene cada equipo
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

-- 4. Préstamos vencidos y días de retraso
SELECT p.id_prestamo, e.num_inventario, s.nombre AS solicitante,
       p.fecha_prevista_devolucion,
       TIMESTAMPDIFF(DAY, p.fecha_prevista_devolucion, NOW()) AS dias_retraso
  FROM prestamos p
 INNER JOIN equipos e      ON e.id_equipo = p.id_equipo
 INNER JOIN solicitantes s ON s.id_solicitante = p.id_solicitante
 WHERE p.estado = 'ACTIVO'
   AND p.fecha_prevista_devolucion < NOW()
 ORDER BY p.fecha_prevista_devolucion;

-- 5a. Historial de una persona (LEFT JOIN: también salen los que no se han devuelto)
SET @id_solicitante = 1;
SELECT p.id_prestamo, e.num_inventario, e.descripcion,
       p.fecha_prestamo, p.fecha_prevista_devolucion, p.estado,
       dv.fecha_devolucion, dv.condicion
  FROM prestamos p
 INNER JOIN equipos e      ON e.id_equipo = p.id_equipo
  LEFT JOIN devoluciones dv ON dv.id_prestamo = p.id_prestamo
 WHERE p.id_solicitante = @id_solicitante
 ORDER BY p.fecha_prestamo DESC;

-- 5b. Historial de un equipo
SET @id_equipo = 4;
SELECT p.id_prestamo, s.nombre AS solicitante,
       p.fecha_prestamo, p.fecha_prevista_devolucion, p.estado,
       dv.fecha_devolucion, dv.condicion
  FROM prestamos p
 INNER JOIN solicitantes s ON s.id_solicitante = p.id_solicitante
  LEFT JOIN devoluciones dv ON dv.id_prestamo = p.id_prestamo
 WHERE p.id_equipo = @id_equipo
 ORDER BY p.fecha_prestamo DESC;

-- Resumen del panel: equipos por estado
SELECT estado, COUNT(*) AS total
  FROM equipos
 GROUP BY estado;

-- Solicitantes con cuántos préstamos tienen activos
SELECT s.nombre, d.nombre AS departamento,
       COUNT(p.id_prestamo) AS total_prestamos,
       SUM(CASE WHEN p.estado = 'ACTIVO' THEN 1 ELSE 0 END) AS prestamos_activos
  FROM solicitantes s
 INNER JOIN departamentos d ON d.id_departamento = s.id_departamento
  LEFT JOIN prestamos p ON p.id_solicitante = s.id_solicitante
 GROUP BY s.id_solicitante, s.nombre, d.nombre
 ORDER BY s.nombre;
