<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/sesion.php';
require_once __DIR__ . '/includes/funciones.php';
requiere_sesion();

$idSolicitante = entero($_GET['id_solicitante'] ?? '');
$idEquipo = entero($_GET['id_equipo'] ?? '');

// Consulta 5: historial. LEFT JOIN con devoluciones para que también salgan los préstamos sin devolver.
$porPersona = [];
if ($idSolicitante) {
    $consulta = $pdo->prepare(
        'SELECT p.id_prestamo, p.fecha_prestamo, p.fecha_prevista_devolucion, p.estado,
                p.fecha_prevista_devolucion < NOW() AS vencido,
                e.num_inventario, e.descripcion,
                dv.fecha_devolucion, dv.condicion,
                fn_dias_retraso(p.id_prestamo) AS dias_retraso
           FROM prestamos p
          INNER JOIN equipos e      ON e.id_equipo = p.id_equipo
           LEFT JOIN devoluciones dv ON dv.id_prestamo = p.id_prestamo
          WHERE p.id_solicitante = :id
          ORDER BY p.fecha_prestamo DESC'
    );
    $consulta->execute(['id' => $idSolicitante]);
    $porPersona = $consulta->fetchAll();
}

$porEquipo = [];
if ($idEquipo) {
    $consulta = $pdo->prepare(
        'SELECT p.id_prestamo, p.fecha_prestamo, p.fecha_prevista_devolucion, p.estado,
                p.fecha_prevista_devolucion < NOW() AS vencido,
                s.nombre AS solicitante,
                dv.fecha_devolucion, dv.condicion,
                fn_dias_retraso(p.id_prestamo) AS dias_retraso
           FROM prestamos p
          INNER JOIN solicitantes s ON s.id_solicitante = p.id_solicitante
           LEFT JOIN devoluciones dv ON dv.id_prestamo = p.id_prestamo
          WHERE p.id_equipo = :id
          ORDER BY p.fecha_prestamo DESC'
    );
    $consulta->execute(['id' => $idEquipo]);
    $porEquipo = $consulta->fetchAll();
}

// Aquí sí salen inactivos y equipos dados de baja: su historial se conserva (Situación 4)
$solicitantes = $pdo->query('SELECT id_solicitante, nombre, num_institucional FROM solicitantes ORDER BY nombre')->fetchAll();
$equipos = $pdo->query('SELECT id_equipo, num_inventario, descripcion FROM equipos ORDER BY num_inventario')->fetchAll();

function insignia_prestamo(array $fila): string
{
    if ($fila['estado'] === 'DEVUELTO') {
        return '<span class="insignia insignia-baja">Devuelto</span>';
    }
    return $fila['vencido']
        ? '<span class="insignia insignia-vencido">Vencido</span>'
        : '<span class="insignia insignia-prestado">Activo</span>';
}

// fn_dias_retraso cuenta contra hoy si sigue activo, o contra el día en que regresó
function insignia_retraso(int $dias): string
{
    if ($dias === 0) {
        return '—';
    }
    return '<span class="insignia insignia-vencido">' . ($dias === 1 ? '1 día' : $dias . ' días') . '</span>';
}

function insignia_condicion(?string $condicion): string
{
    if ($condicion === 'ADECUADA') {
        return '<span class="insignia insignia-disponible">Adecuada</span>';
    }
    if ($condicion === 'CON_FALLA') {
        return '<span class="insignia insignia-vencido">Con falla</span>';
    }
    return '—';
}

$titulo = 'Historial de préstamos';
$activa = 'historial.php';
$estilos = ['tablas', 'pestanas'];
$scripts = ['pestanas'];
require __DIR__ . '/includes/encabezado.php';
?>
        <div class="encabezado-pagina">
            <h1>Historial de préstamos</h1>
            <p>Consulta todos los préstamos de una persona o de un equipo, incluso los ya devueltos.</p>
        </div>

        <section class="tarjeta" data-pestanas>
            <div class="pestanas" role="tablist" aria-label="Tipo de consulta">
                <button class="pestana" type="button" role="tab" id="pestana-persona" aria-controls="por-persona" aria-selected="true">Por persona</button>
                <button class="pestana" type="button" role="tab" id="pestana-equipo" aria-controls="por-equipo" aria-selected="false" tabindex="-1">Por equipo</button>
            </div>

            <!-- Historial de una persona -->
            <div class="panel-pestana" id="por-persona" role="tabpanel" aria-labelledby="pestana-persona">
                <form class="barra-herramientas" method="get" action="historial.php#por-persona">
                    <label class="solo-lectores" for="id_solicitante">Solicitante</label>
                    <select id="id_solicitante" name="id_solicitante" required>
                        <option value="">Selecciona una persona</option>
                        <?php foreach ($solicitantes as $persona): ?>
                            <option value="<?= $persona['id_solicitante'] ?>" <?= $idSolicitante === (int) $persona['id_solicitante'] ? 'selected' : '' ?>>
                                <?= e($persona['nombre'] . ' · ' . $persona['num_institucional']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="boton boton-primario" type="submit">Consultar</button>
                </form>
                <div class="tabla-contenedor">
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th>Préstamo</th>
                                <th>Equipo</th>
                                <th>Entrega</th>
                                <th>Devolución prevista</th>
                                <th>Devolución</th>
                                <th>Condición</th>
                                <th>Retraso</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($porPersona as $fila): ?>
                            <tr>
                                <td data-label="Préstamo"><span class="codigo">#<?= $fila['id_prestamo'] ?></span></td>
                                <td data-label="Equipo"><span class="codigo"><?= e($fila['num_inventario']) ?></span><span class="texto-secundario"><?= e($fila['descripcion']) ?></span></td>
                                <td data-label="Entrega"><?= fecha_mx($fila['fecha_prestamo']) ?></td>
                                <td data-label="Devolución prevista"><?= fecha_mx($fila['fecha_prevista_devolucion']) ?></td>
                                <td data-label="Devolución"><?= fecha_mx($fila['fecha_devolucion']) ?></td>
                                <td data-label="Condición"><?= insignia_condicion($fila['condicion']) ?></td>
                                <td data-label="Retraso"><?= insignia_retraso((int) $fila['dias_retraso']) ?></td>
                                <td data-label="Estado"><?= insignia_prestamo($fila) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$porPersona): ?>
                                <tr><td colspan="8"><?= $idSolicitante ? 'Esta persona no tiene préstamos registrados.' : 'Selecciona una persona y presiona Consultar.' ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Historial de un equipo -->
            <div class="panel-pestana" id="por-equipo" role="tabpanel" aria-labelledby="pestana-equipo" hidden>
                <form class="barra-herramientas" method="get" action="historial.php#por-equipo">
                    <label class="solo-lectores" for="id_equipo">Equipo</label>
                    <select id="id_equipo" name="id_equipo" required>
                        <option value="">Selecciona un equipo</option>
                        <?php foreach ($equipos as $equipo): ?>
                            <option value="<?= $equipo['id_equipo'] ?>" <?= $idEquipo === (int) $equipo['id_equipo'] ? 'selected' : '' ?>>
                                <?= e($equipo['num_inventario'] . ' · ' . $equipo['descripcion']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="boton boton-primario" type="submit">Consultar</button>
                </form>
                <div class="tabla-contenedor">
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th>Préstamo</th>
                                <th>Solicitante</th>
                                <th>Entrega</th>
                                <th>Devolución prevista</th>
                                <th>Devolución</th>
                                <th>Condición</th>
                                <th>Retraso</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($porEquipo as $fila): ?>
                            <tr>
                                <td data-label="Préstamo"><span class="codigo">#<?= $fila['id_prestamo'] ?></span></td>
                                <td data-label="Solicitante"><?= e($fila['solicitante']) ?></td>
                                <td data-label="Entrega"><?= fecha_mx($fila['fecha_prestamo']) ?></td>
                                <td data-label="Devolución prevista"><?= fecha_mx($fila['fecha_prevista_devolucion']) ?></td>
                                <td data-label="Devolución"><?= fecha_mx($fila['fecha_devolucion']) ?></td>
                                <td data-label="Condición"><?= insignia_condicion($fila['condicion']) ?></td>
                                <td data-label="Retraso"><?= insignia_retraso((int) $fila['dias_retraso']) ?></td>
                                <td data-label="Estado"><?= insignia_prestamo($fila) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$porEquipo): ?>
                                <tr><td colspan="8"><?= $idEquipo ? 'Este equipo no tiene préstamos registrados.' : 'Selecciona un equipo y presiona Consultar.' ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
