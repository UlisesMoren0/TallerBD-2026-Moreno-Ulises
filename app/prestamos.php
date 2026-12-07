<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/sesion.php';
require_once __DIR__ . '/includes/funciones.php';
requiere_sesion();

// Consulta 3: préstamos activos y quién tiene cada equipo (JOIN de 5 tablas)
$activos = $pdo->query(
    "SELECT p.id_prestamo, p.fecha_prestamo, p.fecha_prevista_devolucion,
            e.num_inventario, e.descripcion,
            s.nombre AS solicitante, d.nombre AS departamento,
            u.nombre_completo AS registro,
            p.fecha_prevista_devolucion < NOW() AS vencido
       FROM prestamos p
      INNER JOIN equipos e       ON e.id_equipo = p.id_equipo
      INNER JOIN solicitantes s  ON s.id_solicitante = p.id_solicitante
      INNER JOIN departamentos d ON d.id_departamento = s.id_departamento
      INNER JOIN usuarios u      ON u.id_usuario = p.id_usuario_entrega
      WHERE p.estado = 'ACTIVO'
      ORDER BY p.fecha_prevista_devolucion"
)->fetchAll();

// Consulta 4: préstamos cuya fecha prevista ya pasó; los días los calcula la función almacenada
$vencidos = $pdo->query(
    "SELECT p.id_prestamo, p.fecha_prevista_devolucion,
            e.num_inventario, e.descripcion,
            s.nombre AS solicitante, d.nombre AS departamento,
            fn_dias_retraso(p.id_prestamo) AS dias_retraso
       FROM prestamos p
      INNER JOIN equipos e       ON e.id_equipo = p.id_equipo
      INNER JOIN solicitantes s  ON s.id_solicitante = p.id_solicitante
      INNER JOIN departamentos d ON d.id_departamento = s.id_departamento
      WHERE p.estado = 'ACTIVO'
        AND p.fecha_prevista_devolucion < NOW()
      ORDER BY p.fecha_prevista_devolucion"
)->fetchAll();

function texto_retraso(int $dias): string
{
    if ($dias < 1) {
        return 'Menos de 1 día';
    }
    return $dias === 1 ? '1 día' : $dias . ' días';
}

$titulo = 'Préstamos activos y vencidos';
$activa = 'prestamos.php';
$estilos = ['tablas', 'pestanas'];
$scripts = ['pestanas'];
require __DIR__ . '/includes/encabezado.php';
?>
        <div class="encabezado-pagina">
            <h1>Préstamos activos y vencidos</h1>
            <p>Quién tiene cada equipo y cuándo debe regresar.</p>
        </div>

        <section class="tarjeta" data-pestanas>
            <div class="pestanas" role="tablist" aria-label="Tipo de préstamo">
                <button class="pestana" type="button" role="tab" id="pestana-activos" aria-controls="activos" aria-selected="true">
                    Activos <span class="insignia insignia-prestado"><?= count($activos) ?></span>
                </button>
                <button class="pestana" type="button" role="tab" id="pestana-vencidos" aria-controls="vencidos" aria-selected="false" tabindex="-1">
                    Vencidos <span class="insignia insignia-vencido"><?= count($vencidos) ?></span>
                </button>
            </div>

            <!-- Préstamos activos -->
            <div class="panel-pestana" id="activos" role="tabpanel" aria-labelledby="pestana-activos">
                <div class="tarjeta-encabezado">
                    <h2>Préstamos activos</h2>
                    <?php if (es_admin()): ?>
                        <a class="boton boton-primario" href="prestamo-form.php">Nuevo préstamo</a>
                    <?php endif; ?>
                </div>
                <div class="tabla-contenedor">
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th>Préstamo</th>
                                <th>Equipo</th>
                                <th>Solicitante</th>
                                <th>Entrega</th>
                                <th>Devolución prevista</th>
                                <th>Estado</th>
                                <th>Registró</th>
                                <th class="columna-acciones">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activos as $prestamo): ?>
                            <tr<?= $prestamo['vencido'] ? ' class="fila-vencida"' : '' ?>>
                                <td data-label="Préstamo"><span class="codigo">#<?= $prestamo['id_prestamo'] ?></span></td>
                                <td data-label="Equipo"><span class="codigo"><?= e($prestamo['num_inventario']) ?></span><span class="texto-secundario"><?= e($prestamo['descripcion']) ?></span></td>
                                <td data-label="Solicitante"><?= e($prestamo['solicitante']) ?><span class="texto-secundario"><?= e($prestamo['departamento']) ?></span></td>
                                <td data-label="Entrega"><?= fecha_mx($prestamo['fecha_prestamo']) ?></td>
                                <td data-label="Devolución prevista"><?= fecha_mx($prestamo['fecha_prevista_devolucion']) ?></td>
                                <td data-label="Estado">
                                    <?= $prestamo['vencido']
                                        ? '<span class="insignia insignia-vencido">Vencido</span>'
                                        : '<span class="insignia insignia-disponible">Al corriente</span>' ?>
                                </td>
                                <td data-label="Registró"><?= e($prestamo['registro']) ?></td>
                                <td class="columna-acciones" data-label="Acciones">
                                    <?php if (es_admin()): ?>
                                        <a class="boton boton-primario boton-chico" href="devolucion-form.php?id_prestamo=<?= $prestamo['id_prestamo'] ?>">Registrar devolución</a>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$activos): ?>
                                <tr><td colspan="8">No hay préstamos activos.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Préstamos vencidos -->
            <div class="panel-pestana" id="vencidos" role="tabpanel" aria-labelledby="pestana-vencidos" hidden>
                <div class="tarjeta-encabezado">
                    <h2>Devoluciones vencidas</h2>
                </div>
                <div class="tabla-contenedor">
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th>Préstamo</th>
                                <th>Equipo</th>
                                <th>Solicitante</th>
                                <th>Debía regresar</th>
                                <th>Días de retraso</th>
                                <th class="columna-acciones">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vencidos as $prestamo): ?>
                            <tr class="fila-vencida">
                                <td data-label="Préstamo"><span class="codigo">#<?= $prestamo['id_prestamo'] ?></span></td>
                                <td data-label="Equipo"><span class="codigo"><?= e($prestamo['num_inventario']) ?></span><span class="texto-secundario"><?= e($prestamo['descripcion']) ?></span></td>
                                <td data-label="Solicitante"><?= e($prestamo['solicitante']) ?><span class="texto-secundario"><?= e($prestamo['departamento']) ?></span></td>
                                <td data-label="Debía regresar"><?= fecha_mx($prestamo['fecha_prevista_devolucion']) ?></td>
                                <td data-label="Días de retraso"><span class="insignia insignia-vencido"><?= texto_retraso((int) $prestamo['dias_retraso']) ?></span></td>
                                <td class="columna-acciones" data-label="Acciones">
                                    <?php if (es_admin()): ?>
                                        <a class="boton boton-primario boton-chico" href="devolucion-form.php?id_prestamo=<?= $prestamo['id_prestamo'] ?>">Registrar devolución</a>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$vencidos): ?>
                                <tr><td colspan="6">No hay devoluciones vencidas.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
