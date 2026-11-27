<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/sesion.php';
require_once __DIR__ . '/includes/funciones.php';
requiere_admin();

$idSolicitante = entero($_GET['id'] ?? $_POST['id_solicitante'] ?? '');
$errores = [];
$persona = [
    'nombre'            => '',
    'num_institucional' => '',
    'id_departamento'   => '',
    'activo'            => 1,
];

if ($idSolicitante && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $consulta = $pdo->prepare(
        'SELECT nombre, num_institucional, id_departamento, activo
           FROM solicitantes
          WHERE id_solicitante = :id'
    );
    $consulta->execute(['id' => $idSolicitante]);
    $persona = $consulta->fetch();

    if (!$persona) {
        mensaje('error', 'El solicitante que buscas no existe.');
        redirigir('solicitantes.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $persona['nombre']            = trim($_POST['nombre'] ?? '');
    $persona['num_institucional'] = trim($_POST['num_institucional'] ?? '');
    $persona['id_departamento']   = entero($_POST['id_departamento'] ?? '');
    $persona['activo']            = ($_POST['activo'] ?? '1') === '0' ? 0 : 1;

    if ($persona['nombre'] === '')            { $errores[] = 'Escribe el nombre completo.'; }
    if ($persona['num_institucional'] === '') { $errores[] = 'Escribe el número institucional.'; }
    if (!$persona['id_departamento'])         { $errores[] = 'Selecciona un departamento.'; }

    if (!$errores) {
        $datos = [
            'nombre'            => $persona['nombre'],
            'num_institucional' => $persona['num_institucional'],
            'id_departamento'   => $persona['id_departamento'],
            'activo'            => $persona['activo'],
        ];

        try {
            if ($idSolicitante) {
                $datos['id'] = $idSolicitante;
                $sql = 'UPDATE solicitantes
                           SET nombre = :nombre, num_institucional = :num_institucional,
                               id_departamento = :id_departamento, activo = :activo
                         WHERE id_solicitante = :id';
            } else {
                $sql = 'INSERT INTO solicitantes (nombre, num_institucional, id_departamento, activo)
                        VALUES (:nombre, :num_institucional, :id_departamento, :activo)';
            }
            $pdo->prepare($sql)->execute($datos);

            mensaje('exito', $idSolicitante ? 'Solicitante actualizado.' : 'Solicitante registrado.');
            redirigir('solicitantes.php');
        } catch (PDOException $e) {
            if (codigo_error($e) === 1062) {
                $errores[] = 'El número institucional ' . $persona['num_institucional'] . ' ya está registrado.';
            } elseif (codigo_error($e) === 1406) {
                $errores[] = 'Algún dato es demasiado largo.';
            } else {
                throw $e;
            }
        }
    }
}

$departamentos = $pdo->query('SELECT id_departamento, nombre FROM departamentos ORDER BY nombre')->fetchAll();

$titulo = $idSolicitante ? 'Editar solicitante' : 'Nuevo solicitante';
$activa = 'solicitantes.php';
$estilos = ['formularios'];
$scripts = ['validacion'];
require __DIR__ . '/includes/encabezado.php';
?>
        <div class="encabezado-pagina">
            <h1><?= $titulo ?></h1>
            <p><?= $idSolicitante ? 'Corrige los datos de la persona.' : 'Registra a una persona que podrá solicitar equipo.' ?></p>
        </div>

        <div class="formulario-layout">
            <section class="tarjeta">
                <?php if ($errores): ?>
                    <div class="mensaje mensaje-error" role="alert">
                        No se guardó el solicitante:
                        <ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <form class="formulario" method="post" action="solicitante-form.php" data-validar novalidate>
                    <input type="hidden" name="id_solicitante" value="<?= $idSolicitante ?: '' ?>">
                    <div class="campo campo-completo">
                        <label for="nombre">Nombre completo <span class="obligatorio">*</span></label>
                        <input type="text" id="nombre" name="nombre" maxlength="100"
                               placeholder="Ej. Laura Hernández Ruiz" value="<?= e($persona['nombre']) ?>" required>
                    </div>
                    <div class="campo">
                        <label for="num_institucional">Número institucional o de empleado <span class="obligatorio">*</span></label>
                        <input type="text" id="num_institucional" name="num_institucional" maxlength="20"
                               placeholder="Ej. E-1042" value="<?= e($persona['num_institucional']) ?>" required>
                    </div>
                    <div class="campo">
                        <label for="id_departamento">Departamento o área <span class="obligatorio">*</span></label>
                        <select id="id_departamento" name="id_departamento" required>
                            <option value="">Selecciona un departamento</option>
                            <?php foreach ($departamentos as $departamento): ?>
                                <option value="<?= $departamento['id_departamento'] ?>"
                                    <?= (int) $persona['id_departamento'] === (int) $departamento['id_departamento'] ? 'selected' : '' ?>>
                                    <?= e($departamento['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo campo-completo">
                        <label for="activo">Estado</label>
                        <select id="activo" name="activo">
                            <option value="1" <?= $persona['activo'] ? 'selected' : '' ?>>Activo</option>
                            <option value="0" <?= $persona['activo'] ? '' : 'selected' ?>>Inactivo</option>
                        </select>
                        <p class="ayuda">Una persona inactiva conserva su historial pero ya no puede solicitar equipo.</p>
                    </div>
                    <div class="acciones-formulario">
                        <button class="boton boton-primario" type="submit">Guardar solicitante</button>
                        <a class="boton boton-secundario" href="solicitantes.php">Cancelar</a>
                    </div>
                </form>
            </section>

            <aside class="nota">
                <h3>Qué se registra</h3>
                <ul>
                    <li>Nombre, número institucional (único) y departamento.</li>
                    <li>Una misma persona puede solicitar varios equipos; cada préstamo queda ligado a ella.</li>
                    <li>Los datos se usan en el historial de préstamos de cada persona.</li>
                </ul>
            </aside>
        </div>
<?php require __DIR__ . '/includes/pie.php'; ?>
