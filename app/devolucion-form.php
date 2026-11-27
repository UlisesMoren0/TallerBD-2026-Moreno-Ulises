<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/sesion.php';
require_once __DIR__ . '/includes/funciones.php';
requiere_admin();

$errores = [];
$devolucion = [
    'id_prestamo'      => entero($_GET['id_prestamo'] ?? ''),
    'fecha_devolucion' => '',
    'condicion'        => 'ADECUADA',
    'observaciones'    => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $devolucion['id_prestamo']      = entero($_POST['id_prestamo'] ?? '');
    $devolucion['fecha_devolucion'] = $_POST['fecha_devolucion'] ?? '';
    $devolucion['condicion']        = $_POST['condicion'] ?? '';
    $devolucion['observaciones']    = trim($_POST['observaciones'] ?? '');

    $fechaDevolucion = fecha_formulario($devolucion['fecha_devolucion']);

    if (!$devolucion['id_prestamo']) { $errores[] = 'Selecciona el préstamo que se devuelve.'; }
    if (!$fechaDevolucion)           { $errores[] = 'La fecha de devolución no es válida.'; }
    if (!in_array($devolucion['condicion'], ['ADECUADA', 'CON_FALLA'], true)) {
        $errores[] = 'Indica en qué condición regresó el equipo.';
    }

    if (!$errores) {
        // Tres tablas cambian juntas: devoluciones, prestamos y equipos (y mantenimientos si hay falla)
        $pdo->beginTransaction();
        try {
            $consulta = $pdo->prepare(
                "SELECT p.id_equipo, p.fecha_prestamo, e.num_inventario
                   FROM prestamos p
                  INNER JOIN equipos e ON e.id_equipo = p.id_equipo
                  WHERE p.id_prestamo = :id AND p.estado = 'ACTIVO'
                    FOR UPDATE"
            );
            $consulta->execute(['id' => $devolucion['id_prestamo']]);
            $prestamo = $consulta->fetch();

            if (!$prestamo) {
                $errores[] = 'Ese préstamo no existe o ya se había devuelto.';
            } elseif ($fechaDevolucion < $prestamo['fecha_prestamo']) {
                $errores[] = 'La devolución no puede ser antes de la fecha del préstamo (' . fecha_mx($prestamo['fecha_prestamo']) . ').';
            }

            if ($errores) {
                $pdo->rollBack();
            } else {
                $idUsuario = usuario_actual()['id'];
                $observaciones = $devolucion['observaciones'] === '' ? null : $devolucion['observaciones'];

                $pdo->prepare(
                    'INSERT INTO devoluciones (id_prestamo, id_usuario_recibe, fecha_devolucion, condicion, observaciones)
                     VALUES (:id_prestamo, :id_usuario, :fecha, :condicion, :observaciones)'
                )->execute([
                    'id_prestamo'   => $devolucion['id_prestamo'],
                    'id_usuario'    => $idUsuario,
                    'fecha'         => $fechaDevolucion,
                    'condicion'     => $devolucion['condicion'],
                    'observaciones' => $observaciones,
                ]);

                // el préstamo no se borra, solo se cierra: así se conserva el historial
                $pdo->prepare("UPDATE prestamos SET estado = 'DEVUELTO' WHERE id_prestamo = :id")
                    ->execute(['id' => $devolucion['id_prestamo']]);

                if ($devolucion['condicion'] === 'ADECUADA') {
                    $pdo->prepare("UPDATE equipos SET estado = 'DISPONIBLE' WHERE id_equipo = :id")
                        ->execute(['id' => $prestamo['id_equipo']]);
                    $texto = 'El equipo ' . $prestamo['num_inventario'] . ' quedó disponible.';
                } else {
                    // con falla: pasa directo a mantenimiento y no se puede volver a prestar
                    $pdo->prepare("UPDATE equipos SET estado = 'MANTENIMIENTO' WHERE id_equipo = :id")
                        ->execute(['id' => $prestamo['id_equipo']]);
                    $pdo->prepare(
                        'INSERT INTO mantenimientos (id_equipo, id_usuario, motivo, observaciones)
                         VALUES (:id_equipo, :id_usuario, :motivo, :observaciones)'
                    )->execute([
                        'id_equipo'     => $prestamo['id_equipo'],
                        'id_usuario'    => $idUsuario,
                        'motivo'        => 'Falla reportada al devolver el préstamo #' . $devolucion['id_prestamo'],
                        'observaciones' => $observaciones,
                    ]);
                    $texto = 'El equipo ' . $prestamo['num_inventario'] . ' pasó a mantenimiento.';
                }

                $pdo->commit();
                mensaje('exito', 'Devolución del préstamo #' . $devolucion['id_prestamo'] . ' registrada. ' . $texto);
                redirigir('prestamos.php');
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (codigo_error($e) === 1062) {
                $errores[] = 'Ese préstamo ya tiene una devolución registrada.';
            } else {
                throw $e;
            }
        }
    }
}

$prestamosActivos = $pdo->query(
    "SELECT p.id_prestamo, e.num_inventario, e.descripcion, s.nombre AS solicitante,
            p.fecha_prevista_devolucion < NOW() AS vencido
       FROM prestamos p
      INNER JOIN equipos e      ON e.id_equipo = p.id_equipo
      INNER JOIN solicitantes s ON s.id_solicitante = p.id_solicitante
      WHERE p.estado = 'ACTIVO'
      ORDER BY p.id_prestamo"
)->fetchAll();

$titulo = 'Registrar devolución';
$activa = 'devolucion-form.php';
$estilos = ['formularios'];
$scripts = ['validacion'];
require __DIR__ . '/includes/encabezado.php';
?>
        <div class="encabezado-pagina">
            <h1>Registrar devolución</h1>
            <p>Registra el regreso de un equipo y en qué condición llegó.</p>
        </div>

        <div class="formulario-layout">
            <section class="tarjeta">
                <?php if ($errores): ?>
                    <div class="mensaje mensaje-error" role="alert">
                        No se registró la devolución:
                        <ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <form class="formulario" method="post" action="devolucion-form.php" data-validar novalidate>
                    <div class="campo campo-completo">
                        <label for="id_prestamo">Préstamo activo <span class="obligatorio">*</span></label>
                        <select id="id_prestamo" name="id_prestamo" required>
                            <option value="">Selecciona el préstamo que se devuelve</option>
                            <?php foreach ($prestamosActivos as $prestamo): ?>
                                <option value="<?= $prestamo['id_prestamo'] ?>"
                                    <?= (int) $devolucion['id_prestamo'] === (int) $prestamo['id_prestamo'] ? 'selected' : '' ?>>
                                    #<?= $prestamo['id_prestamo'] ?> · <?= e($prestamo['num_inventario'] . ' ' . $prestamo['descripcion']) ?>
                                    · <?= e($prestamo['solicitante']) ?><?= $prestamo['vencido'] ? ' (vencido)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="ayuda">Solo aparecen los préstamos que aún no se han devuelto.</p>
                    </div>
                    <div class="campo">
                        <label for="fecha_devolucion">Fecha y hora de recepción <span class="obligatorio">*</span></label>
                        <input type="datetime-local" id="fecha_devolucion" name="fecha_devolucion"
                               value="<?= e($devolucion['fecha_devolucion']) ?>" data-ahora required>
                    </div>
                    <div class="campo">
                        <label for="usuario_recibe">Recibe el equipo</label>
                        <input type="text" id="usuario_recibe" value="<?= e(usuario_actual()['nombre']) ?>" readonly>
                    </div>
                    <div class="campo campo-completo">
                        <span class="campo-etiqueta" id="etiqueta-condicion">Condición en que regresó el equipo</span>
                        <div class="opciones" role="radiogroup" aria-labelledby="etiqueta-condicion">
                            <label class="opcion"><input type="radio" name="condicion" value="ADECUADA"
                                <?= $devolucion['condicion'] !== 'CON_FALLA' ? 'checked' : '' ?>> Condiciones adecuadas</label>
                            <label class="opcion"><input type="radio" name="condicion" value="CON_FALLA"
                                <?= $devolucion['condicion'] === 'CON_FALLA' ? 'checked' : '' ?>> Con falla</label>
                        </div>
                    </div>
                    <div class="campo campo-completo">
                        <label for="observaciones">Observaciones</label>
                        <textarea id="observaciones" name="observaciones" maxlength="255"
                                  placeholder="Describe la falla o cualquier detalle del equipo al regresar."><?= e($devolucion['observaciones']) ?></textarea>
                    </div>
                    <div class="acciones-formulario">
                        <button class="boton boton-primario" type="submit">Registrar devolución</button>
                        <a class="boton boton-secundario" href="prestamos.php">Cancelar</a>
                    </div>
                </form>
            </section>

            <aside class="nota">
                <h3>Qué pasa al devolver</h3>
                <ul>
                    <li>El préstamo pasa a <strong>Devuelto</strong> y se conserva en el historial.</li>
                    <li>Si regresó en condiciones adecuadas, el equipo queda <strong>Disponible</strong>.</li>
                    <li>Si regresó con falla, pasa a <strong>Mantenimiento</strong> y no podrá prestarse.</li>
                    <li>Todo se guarda en una sola operación: si algo falla, no se guarda nada a medias.</li>
                </ul>
            </aside>
        </div>
<?php require __DIR__ . '/includes/pie.php'; ?>
