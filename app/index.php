<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/sesion.php';
require_once __DIR__ . '/includes/funciones.php';
requiere_sesion();

// Cuántos equipos hay en cada estado, con GROUP BY
$resumen = ['DISPONIBLE' => 0, 'PRESTADO' => 0, 'MANTENIMIENTO' => 0, 'BAJA' => 0];
$filas = $pdo->query('SELECT estado, COUNT(*) AS total FROM equipos GROUP BY estado')->fetchAll();
foreach ($filas as $fila) {
    $resumen[$fila['estado']] = (int) $fila['total'];
}

$vencidos = $pdo->query(
    "SELECT e.num_inventario, e.descripcion, s.nombre AS solicitante, p.fecha_prevista_devolucion
       FROM prestamos p
      INNER JOIN equipos e      ON e.id_equipo = p.id_equipo
      INNER JOIN solicitantes s ON s.id_solicitante = p.id_solicitante
      WHERE p.estado = 'ACTIVO' AND p.fecha_prevista_devolucion < NOW()
      ORDER BY p.fecha_prevista_devolucion"
)->fetchAll();

$enMantenimiento = $pdo->query(
    "SELECT num_inventario, descripcion FROM equipos WHERE estado = 'MANTENIMIENTO' ORDER BY num_inventario"
)->fetchAll();

// Últimos movimientos: UNION ALL junta préstamos, devoluciones y mantenimientos en una sola lista
$movimientos = $pdo->query(
    "SELECT p.fecha_prestamo AS fecha, 'PRESTAMO' AS tipo, e.num_inventario, e.descripcion, s.nombre AS detalle
       FROM prestamos p
      INNER JOIN equipos e      ON e.id_equipo = p.id_equipo
      INNER JOIN solicitantes s ON s.id_solicitante = p.id_solicitante
     UNION ALL
     SELECT dv.fecha_devolucion, 'DEVOLUCION', e.num_inventario, e.descripcion, s.nombre
       FROM devoluciones dv
      INNER JOIN prestamos p    ON p.id_prestamo = dv.id_prestamo
      INNER JOIN equipos e      ON e.id_equipo = p.id_equipo
      INNER JOIN solicitantes s ON s.id_solicitante = p.id_solicitante
     UNION ALL
     SELECT m.fecha_ingreso, 'MANTENIMIENTO', e.num_inventario, e.descripcion, m.motivo
       FROM mantenimientos m
      INNER JOIN equipos e ON e.id_equipo = m.id_equipo
      ORDER BY fecha DESC
      LIMIT 6"
)->fetchAll();

$tiposMovimiento = [
    'PRESTAMO'      => '<span class="insignia insignia-prestado">Préstamo</span>',
    'DEVOLUCION'    => '<span class="insignia insignia-disponible">Devolución</span>',
    'MANTENIMIENTO' => '<span class="insignia insignia-mantenimiento">Mantenimiento</span>',
];

$titulo = 'Panel principal';
$activa = 'index.php';
$estilos = ['tablas', 'panel'];
require __DIR__ . '/includes/encabezado.php';
?>
        <section class="hero">
            <h1>Panel principal</h1>
            <p>Registro y control de préstamos de equipo tecnológico: qué hay disponible, quién lo tiene y cuándo debe regresar.</p>
            <div class="acciones">
                <?php if (es_admin()): ?>
                    <a class="boton boton-claro" href="prestamo-form.php">Registrar préstamo</a>
                    <a class="boton boton-fantasma" href="devolucion-form.php">Registrar devolución</a>
                <?php endif; ?>
                <a class="boton <?= es_admin() ? 'boton-fantasma' : 'boton-claro' ?>" href="equipos.php">Ver equipos</a>
            </div>
        </section>

        <section class="resumen" aria-label="Resumen del inventario">
        <article class="tarjeta tarjeta-interactiva tarjeta-resumen resumen-ok">
            <span class="resumen-icono" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.5"/></svg></span>
            <div>
                <p class="resumen-numero"><?= $resumen['DISPONIBLE'] ?></p>
                <p class="resumen-etiqueta">Equipos disponibles</p>
            </div>
            <a class="resumen-enlace" href="equipos.php">Ver equipos</a>
        </article>
        <article class="tarjeta tarjeta-interactiva tarjeta-resumen resumen-prestado">
            <span class="resumen-icono" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h13l-3-3"/><path d="M20 16H7l3 3"/></svg></span>
            <div>
                <p class="resumen-numero"><?= $resumen['PRESTADO'] ?></p>
                <p class="resumen-etiqueta">Equipos prestados</p>
            </div>
            <a class="resumen-enlace" href="prestamos.php">Ver préstamos activos</a>
        </article>
        <article class="tarjeta tarjeta-interactiva tarjeta-resumen resumen-mantenimiento">
            <span class="resumen-icono" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.1L4 16.7 7.3 20l5.3-5.3a4 4 0 0 0 5.1-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/></svg></span>
            <div>
                <p class="resumen-numero"><?= $resumen['MANTENIMIENTO'] ?></p>
                <p class="resumen-etiqueta">En mantenimiento</p>
            </div>
            <a class="resumen-enlace" href="mantenimiento.php">Ver mantenimiento</a>
        </article>
        <article class="tarjeta tarjeta-interactiva tarjeta-resumen resumen-vencido">
            <span class="resumen-icono" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
            <div>
                <p class="resumen-numero"><?= count($vencidos) ?></p>
                <p class="resumen-etiqueta">Devoluciones vencidas</p>
            </div>
            <a class="resumen-enlace" href="prestamos.php#vencidos">Ver vencidos</a>
        </article>
        </section>

        <div class="panel-columnas">
            <section class="tarjeta">
                <div class="tarjeta-encabezado">
                    <h2>Últimos movimientos</h2>
                    <a class="boton boton-secundario boton-chico" href="historial.php">Ver historial</a>
                </div>
                <div class="tabla-contenedor">
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Movimiento</th>
                                <th>Equipo</th>
                                <th>Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($movimientos as $movimiento): ?>
                        <tr>
                            <td data-label="Fecha"><?= fecha_mx($movimiento['fecha']) ?></td>
                            <td data-label="Movimiento"><?= $tiposMovimiento[$movimiento['tipo']] ?></td>
                            <td data-label="Equipo"><span class="codigo"><?= e($movimiento['num_inventario']) ?></span><span class="texto-secundario"><?= e($movimiento['descripcion']) ?></span></td>
                            <td data-label="Detalle"><?= e($movimiento['detalle']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$movimientos): ?>
                            <tr><td colspan="4">Todavía no hay movimientos.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="tarjeta">
                <h2>Requiere atención</h2>
                <?php if ($vencidos): ?>
                <div class="alerta alerta-peligro">
                    <strong><?= count($vencidos) === 1 ? '1 devolución vencida' : count($vencidos) . ' devoluciones vencidas' ?></strong>
                    <?php foreach (array_slice($vencidos, 0, 3) as $vencido): ?>
                        <p><?= e($vencido['descripcion']) ?> (<?= e($vencido['num_inventario']) ?>) con <?= e($vencido['solicitante']) ?>. Debía regresar el <?= fecha_mx($vencido['fecha_prevista_devolucion']) ?>.</p>
                    <?php endforeach; ?>
                    <a class="boton boton-peligro boton-chico" href="prestamos.php#vencidos">Ver vencidos</a>
                </div>
                <?php endif; ?>
                <?php if ($enMantenimiento): ?>
                <div class="alerta alerta-aviso">
                    <strong><?= count($enMantenimiento) === 1 ? '1 equipo fuera de servicio' : count($enMantenimiento) . ' equipos fuera de servicio' ?></strong>
                    <?php foreach (array_slice($enMantenimiento, 0, 3) as $equipo): ?>
                        <p><?= e($equipo['descripcion']) ?> (<?= e($equipo['num_inventario']) ?>) está en mantenimiento y no puede prestarse.</p>
                    <?php endforeach; ?>
                    <a class="boton boton-secundario boton-chico" href="mantenimiento.php">Ver mantenimiento</a>
                </div>
                <?php endif; ?>
                <?php if (!$vencidos && !$enMantenimiento): ?>
                    <p class="texto-suave">Todo en orden: no hay devoluciones vencidas ni equipos en mantenimiento.</p>
                <?php endif; ?>
            </section>
        </div>

        <section class="tarjeta">
            <h2>Estados de los equipos</h2>
            <p class="texto-suave">Así se identifica la situación de cada equipo en todo el sistema.</p>
            <div class="leyenda">
                <span class="insignia insignia-disponible">Disponible</span>
                <span class="insignia insignia-prestado">Prestado</span>
                <span class="insignia insignia-mantenimiento">En mantenimiento</span>
                <span class="insignia insignia-baja">Baja</span>
                <span class="insignia insignia-vencido">Devolución vencida</span>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
