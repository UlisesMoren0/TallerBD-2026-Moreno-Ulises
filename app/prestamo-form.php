<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/sesion.php';
require_once __DIR__ . '/includes/funciones.php';
requiere_admin();

$errores = [];
$prestamo = [
    'id_equipo'                 => entero($_GET['id_equipo'] ?? ''),
    'id_solicitante'            => '',
    'fecha_prestamo'            => '',
    'fecha_prevista_devolucion' => '',
    'observaciones'             => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prestamo['id_equipo']                 = entero($_POST['id_equipo'] ?? '');
    $prestamo['id_solicitante']            = entero($_POST['id_solicitante'] ?? '');
    $prestamo['fecha_prestamo']            = $_POST['fecha_prestamo'] ?? '';
    $prestamo['fecha_prevista_devolucion'] = $_POST['fecha_prevista_devolucion'] ?? '';
    $prestamo['observaciones']             = trim($_POST['observaciones'] ?? '');

    $fechaPrestamo = fecha_formulario($prestamo['fecha_prestamo']);
    $fechaPrevista = fecha_formulario($prestamo['fecha_prevista_devolucion']);

    if (!$prestamo['id_equipo'])      { $errores[] = 'Selecciona un equipo.'; }
    if (!$prestamo['id_solicitante']) { $errores[] = 'Selecciona al solicitante.'; }
    if (!$fechaPrestamo)              { $errores[] = 'La fecha del préstamo no es válida.'; }
    if (!$fechaPrevista)              { $errores[] = 'La fecha prevista de devolución no es válida.'; }
    if ($fechaPrestamo && $fechaPrevista && $fechaPrevista < $fechaPrestamo) {
        $errores[] = 'La devolución prevista no puede ser antes del préstamo.';
    }

    if (!$errores) {
        // Situación 2: el INSERT y el UPDATE se guardan juntos o no se guarda nada
        $pdo->beginTransaction();
        try {
            // Situación 1: FOR UPDATE bloquea la fila del equipo hasta el COMMIT.
            // Si otro encargado intenta prestar el mismo equipo, espera y luego lo ve PRESTADO.
            $consulta = $pdo->prepare('SELECT estado FROM equipos WHERE id_equipo = :id FOR UPDATE');
            $consulta->execute(['id' => $prestamo['id_equipo']]);
            $estado = $consulta->fetchColumn();

            $consulta = $pdo->prepare('SELECT activo FROM solicitantes WHERE id_solicitante = :id');
            $consulta->execute(['id' => $prestamo['id_solicitante']]);
            $solicitanteActivo = $consulta->fetchColumn();

            // Situación 3: solo se presta lo que está DISPONIBLE
            if ($estado === false) {
                $errores[] = 'El equipo no existe.';
            } elseif ($estado === 'PRESTADO') {
                $errores[] = 'Ese equipo ya está prestado. Primero hay que registrar su devolución.';
            } elseif ($estado === 'MANTENIMIENTO') {
                $errores[] = 'Ese equipo está en mantenimiento y no se puede prestar.';
            } elseif ($estado === 'BAJA') {
                $errores[] = 'Ese equipo está dado de baja.';
            }
            if ((string) $solicitanteActivo !== '1') {
                $errores[] = 'El solicitante no existe o está inactivo.';
            }

            if ($errores) {
                $pdo->rollBack();
            } else {
                $insertar = $pdo->prepare(
                    'INSERT INTO prestamos (id_equipo, id_solicitante, id_usuario_entrega,
                                            fecha_prestamo, fecha_prevista_devolucion, observaciones)
                     VALUES (:id_equipo, :id_solicitante, :id_usuario, :fecha_prestamo, :fecha_prevista, :observaciones)'
                );
                $insertar->execute([
                    'id_equipo'      => $prestamo['id_equipo'],
                    'id_solicitante' => $prestamo['id_solicitante'],
                    'id_usuario'     => usuario_actual()['id'], // quién registró la entrega
                    'fecha_prestamo' => $fechaPrestamo,
                    'fecha_prevista' => $fechaPrevista,
                    'observaciones'  => $prestamo['observaciones'] === '' ? null : $prestamo['observaciones'],
                ]);
                $idPrestamo = $pdo->lastInsertId();

                $pdo->prepare("UPDATE equipos SET estado = 'PRESTADO' WHERE id_equipo = :id")
                    ->execute(['id' => $prestamo['id_equipo']]);

                $pdo->commit();
                mensaje('exito', 'Préstamo #' . $idPrestamo . ' registrado. El equipo ya aparece como prestado.');
                redirigir('prestamos.php');
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // 1062: el UNIQUE de equipo_activo detuvo un segundo préstamo activo del mismo equipo
            if (codigo_error($e) === 1062) {
                $errores[] = 'Ese equipo ya tiene un préstamo activo.';
            } elseif (codigo_error($e) === 4025) {
                $errores[] = 'La devolución prevista no puede ser antes del préstamo.';
            } else {
                throw $e;
            }
        }
    }
}

// Consulta 2: equipos disponibles
$equipos = $pdo->query(
    "SELECT id_equipo, num_inventario, descripcion
       FROM equipos
      WHERE estado = 'DISPONIBLE'
      ORDER BY num_inventario"
)->fetchAll();

$solicitantes = $pdo->query(
    'SELECT id_solicitante, nombre, num_institucional
       FROM solicitantes
      WHERE activo = 1
      ORDER BY nombre'
)->fetchAll();

$titulo = 'Nuevo préstamo';
$activa = 'prestamo-form.php';
$estilos = ['formularios'];
$scripts = ['validacion'];
require __DIR__ . '/includes/encabezado.php';
?>
        <div class="encabezado-pagina">
            <h1>Nuevo préstamo</h1>
            <p>Registra la entrega de un equipo a un solicitante.</p>
        </div>

        <div class="formulario-layout">
            <section class="tarjeta">
                <?php if ($errores): ?>
                    <div class="mensaje mensaje-error" role="alert">
                        No se registró el préstamo:
                        <ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <form class="formulario" method="post" action="prestamo-form.php" data-validar novalidate>
                    <div class="campo campo-completo">
                        <label for="id_equipo">Equipo disponible <span class="obligatorio">*</span></label>
                        <select id="id_equipo" name="id_equipo" required>
                            <option value="">Selecciona un equipo</option>
                            <?php foreach ($equipos as $equipo): ?>
                                <option value="<?= $equipo['id_equipo'] ?>"
                                    <?= (int) $prestamo['id_equipo'] === (int) $equipo['id_equipo'] ? 'selected' : '' ?>>
                                    <?= e($equipo['num_inventario'] . ' · ' . $equipo['descripcion']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="ayuda">Solo aparecen los equipos disponibles.</p>
                    </div>
                    <div class="campo campo-completo">
                        <label for="id_solicitante">Solicitante <span class="obligatorio">*</span></label>
                        <select id="id_solicitante" name="id_solicitante" required>
                            <option value="">Selecciona a quien recibe el equipo</option>
                            <?php foreach ($solicitantes as $persona): ?>
                                <option value="<?= $persona['id_solicitante'] ?>"
                                    <?= (int) $prestamo['id_solicitante'] === (int) $persona['id_solicitante'] ? 'selected' : '' ?>>
                                    <?= e($persona['nombre'] . ' · ' . $persona['num_institucional']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="fecha_prestamo">Fecha y hora del préstamo <span class="obligatorio">*</span></label>
                        <input type="datetime-local" id="fecha_prestamo" name="fecha_prestamo"
                               value="<?= e($prestamo['fecha_prestamo']) ?>" data-ahora required>
                    </div>
                    <div class="campo">
                        <label for="fecha_prevista_devolucion">Devolución prevista <span class="obligatorio">*</span></label>
                        <input type="datetime-local" id="fecha_prevista_devolucion" name="fecha_prevista_devolucion"
                               value="<?= e($prestamo['fecha_prevista_devolucion']) ?>" required>
                    </div>
                    <div class="campo campo-completo">
                        <label for="usuario_entrega">Registra la entrega</label>
                        <input type="text" id="usuario_entrega" value="<?= e(usuario_actual()['nombre']) ?>" readonly>
                        <p class="ayuda">Se toma del usuario que inició sesión.</p>
                    </div>
                    <div class="campo campo-completo">
                        <label for="observaciones">Observaciones</label>
                        <textarea id="observaciones" name="observaciones" maxlength="255"
                                  placeholder="Accesorios entregados, estado del equipo, etc."><?= e($prestamo['observaciones']) ?></textarea>
                    </div>
                    <div class="acciones-formulario">
                        <button class="boton boton-primario" type="submit">Registrar préstamo</button>
                        <a class="boton boton-secundario" href="prestamos.php">Cancelar</a>
                    </div>
                </form>
            </section>

            <aside class="nota">
                <h3>Reglas del préstamo</h3>
                <ul>
                    <li>Un equipo prestado no puede entregarse de nuevo hasta que se registre su devolución.</li>
                    <li>No se prestan equipos en mantenimiento ni dados de baja.</li>
                    <li>Al registrar el préstamo, el equipo deja de aparecer como disponible.</li>
                    <li>Si algo falla durante el registro, no se guarda nada a medias.</li>
                </ul>
            </aside>
        </div>
<?php require __DIR__ . '/includes/pie.php'; ?>
