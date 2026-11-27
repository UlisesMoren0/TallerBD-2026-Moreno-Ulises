<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/sesion.php';
require_once __DIR__ . '/includes/funciones.php';
requiere_sesion();

$errores = [];
$formulario = ['id_equipo' => '', 'motivo' => '', 'observaciones' => ''];
$accion = $_POST['accion'] ?? '';

// Enviar a mantenimiento (Situación 3): se registra la falla y el equipo deja de poder prestarse
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'enviar') {
    requiere_admin();
    $formulario['id_equipo']     = entero($_POST['id_equipo'] ?? '');
    $formulario['motivo']        = trim($_POST['motivo'] ?? '');
    $formulario['observaciones'] = trim($_POST['observaciones'] ?? '');

    if (!$formulario['id_equipo'])     { $errores[] = 'Selecciona un equipo.'; }
    if ($formulario['motivo'] === '')  { $errores[] = 'Escribe el motivo.'; }

    if (!$errores) {
        $pdo->beginTransaction();
        try {
            $consulta = $pdo->prepare('SELECT estado FROM equipos WHERE id_equipo = :id FOR UPDATE');
            $consulta->execute(['id' => $formulario['id_equipo']]);

            if ($consulta->fetchColumn() !== 'DISPONIBLE') {
                $pdo->rollBack();
                $errores[] = 'Solo se puede enviar a mantenimiento un equipo disponible.';
            } else {
                $pdo->prepare(
                    'INSERT INTO mantenimientos (id_equipo, id_usuario, motivo, observaciones)
                     VALUES (:id_equipo, :id_usuario, :motivo, :observaciones)'
                )->execute([
                    'id_equipo'     => $formulario['id_equipo'],
                    'id_usuario'    => usuario_actual()['id'],
                    'motivo'        => $formulario['motivo'],
                    'observaciones' => $formulario['observaciones'] === '' ? null : $formulario['observaciones'],
                ]);
                $pdo->prepare("UPDATE equipos SET estado = 'MANTENIMIENTO' WHERE id_equipo = :id")
                    ->execute(['id' => $formulario['id_equipo']]);

                $pdo->commit();
                mensaje('exito', 'El equipo pasó a mantenimiento y ya no se puede prestar.');
                redirigir('mantenimiento.php');
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (codigo_error($e) !== 1406) {
                throw $e;
            }
            $errores[] = 'El motivo o las observaciones son demasiado largos.';
        }
    }
}

// Registrar salida: se cierra el mantenimiento y el equipo vuelve a estar disponible
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'salida') {
    requiere_admin();
    $idMantenimiento = entero($_POST['id_mantenimiento'] ?? '');

    $pdo->beginTransaction();
    try {
        $consulta = $pdo->prepare(
            'SELECT id_equipo FROM mantenimientos
              WHERE id_mantenimiento = :id AND fecha_salida IS NULL
                FOR UPDATE'
        );
        $consulta->execute(['id' => $idMantenimiento]);
        $idEquipo = $consulta->fetchColumn();

        if (!$idEquipo) {
            $pdo->rollBack();
            mensaje('error', 'Ese mantenimiento no existe o ya tenía salida.');
        } else {
            $pdo->prepare('UPDATE mantenimientos SET fecha_salida = NOW() WHERE id_mantenimiento = :id')
                ->execute(['id' => $idMantenimiento]);
            // si mientras tanto se dio de baja, no se reactiva
            $pdo->prepare("UPDATE equipos SET estado = 'DISPONIBLE' WHERE id_equipo = :id AND estado = 'MANTENIMIENTO'")
                ->execute(['id' => $idEquipo]);

            $pdo->commit();
            mensaje('exito', 'Salida registrada. El equipo vuelve a estar disponible.');
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    redirigir('mantenimiento.php');
}

// Los abiertos primero (fecha_salida IS NULL da 1), luego los más recientes
$mantenimientos = $pdo->query(
    'SELECT m.id_mantenimiento, m.fecha_ingreso, m.fecha_salida, m.motivo,
            e.num_inventario, e.descripcion
       FROM mantenimientos m
      INNER JOIN equipos e ON e.id_equipo = m.id_equipo
      ORDER BY m.fecha_salida IS NULL DESC, m.fecha_ingreso DESC'
)->fetchAll();

$disponibles = $pdo->query(
    "SELECT id_equipo, num_inventario, descripcion FROM equipos WHERE estado = 'DISPONIBLE' ORDER BY num_inventario"
)->fetchAll();

$titulo = 'Mantenimiento';
$activa = 'mantenimiento.php';
$estilos = ['tablas', 'formularios'];
$scripts = ['validacion'];
require __DIR__ . '/includes/encabezado.php';
?>
        <div class="encabezado-pagina">
            <h1>Mantenimiento</h1>
            <p>Equipos retirados del servicio por una falla o revisión.</p>
        </div>

        <section class="tarjeta">
            <div class="tarjeta-encabezado">
                <h2>Registro de mantenimientos</h2>
            </div>
            <div class="tabla-contenedor">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>Equipo</th>
                            <th>Motivo</th>
                            <th>Ingreso</th>
                            <th>Salida</th>
                            <th>Estado</th>
                            <th class="columna-acciones">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mantenimientos as $fila): ?>
                        <tr>
                            <td data-label="Equipo"><span class="codigo"><?= e($fila['num_inventario']) ?></span><span class="texto-secundario"><?= e($fila['descripcion']) ?></span></td>
                            <td data-label="Motivo"><?= e($fila['motivo']) ?></td>
                            <td data-label="Ingreso"><?= fecha_mx($fila['fecha_ingreso']) ?></td>
                            <td data-label="Salida"><?= fecha_mx($fila['fecha_salida']) ?></td>
                            <td data-label="Estado">
                                <?= $fila['fecha_salida']
                                    ? '<span class="insignia insignia-disponible">Resuelto</span>'
                                    : '<span class="insignia insignia-mantenimiento">En revisión</span>' ?>
                            </td>
                            <td class="columna-acciones" data-label="Acciones">
                                <?php if (!$fila['fecha_salida'] && es_admin()): ?>
                                    <form class="form-en-linea" method="post" action="mantenimiento.php"
                                          data-confirmar="¿Registrar la salida de <?= e($fila['num_inventario']) ?>? Volverá a estar disponible.">
                                        <input type="hidden" name="accion" value="salida">
                                        <input type="hidden" name="id_mantenimiento" value="<?= $fila['id_mantenimiento'] ?>">
                                        <button class="boton boton-primario boton-chico" type="submit">Registrar salida</button>
                                    </form>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$mantenimientos): ?>
                            <tr><td colspan="6">No hay mantenimientos registrados.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php if (es_admin()): ?>
        <div class="formulario-layout">
            <section class="tarjeta">
                <h2>Enviar equipo a mantenimiento</h2>
                <?php if ($errores): ?>
                    <div class="mensaje mensaje-error" role="alert">
                        <ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>
                <form class="formulario" method="post" action="mantenimiento.php" data-validar novalidate>
                    <input type="hidden" name="accion" value="enviar">
                    <div class="campo">
                        <label for="id_equipo">Equipo <span class="obligatorio">*</span></label>
                        <select id="id_equipo" name="id_equipo" required>
                            <option value="">Selecciona un equipo disponible</option>
                            <?php foreach ($disponibles as $equipo): ?>
                                <option value="<?= $equipo['id_equipo'] ?>" <?= (int) $formulario['id_equipo'] === (int) $equipo['id_equipo'] ? 'selected' : '' ?>>
                                    <?= e($equipo['num_inventario'] . ' · ' . $equipo['descripcion']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="motivo">Motivo <span class="obligatorio">*</span></label>
                        <input type="text" id="motivo" name="motivo" maxlength="255" placeholder="Ej. No enciende"
                               value="<?= e($formulario['motivo']) ?>" required>
                    </div>
                    <div class="campo campo-completo">
                        <label for="observaciones">Observaciones</label>
                        <textarea id="observaciones" name="observaciones" maxlength="255"><?= e($formulario['observaciones']) ?></textarea>
                    </div>
                    <div class="acciones-formulario">
                        <button class="boton boton-primario" type="submit">Enviar a mantenimiento</button>
                    </div>
                </form>
            </section>

            <aside class="nota">
                <h3>Cómo funciona</h3>
                <ul>
                    <li>Mientras un equipo esté en mantenimiento, el sistema no permite prestarlo.</li>
                    <li>Si un equipo regresa con falla en una devolución, aparece aquí solo.</li>
                    <li>Al registrar la salida, vuelve a quedar disponible.</li>
                </ul>
            </aside>
        </div>
        <?php endif; ?>
<?php require __DIR__ . '/includes/pie.php'; ?>
