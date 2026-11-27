<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/sesion.php';
require_once __DIR__ . '/includes/funciones.php';
requiere_admin();

// Mismo formulario para alta (sin id) y edición (?id=)
$idEquipo = entero($_GET['id'] ?? $_POST['id_equipo'] ?? '');
$errores = [];
$equipo = [
    'num_inventario' => '',
    'descripcion'    => '',
    'id_categoria'   => '',
    'marca'          => '',
    'modelo'         => '',
    'estado'         => 'DISPONIBLE',
];

if ($idEquipo && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $consulta = $pdo->prepare(
        'SELECT num_inventario, descripcion, id_categoria, marca, modelo, estado
           FROM equipos
          WHERE id_equipo = :id'
    );
    $consulta->execute(['id' => $idEquipo]);
    $equipo = $consulta->fetch();

    if (!$equipo) {
        mensaje('error', 'El equipo que buscas no existe.');
        redirigir('equipos.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $equipo['num_inventario'] = trim($_POST['num_inventario'] ?? '');
    $equipo['descripcion']    = trim($_POST['descripcion'] ?? '');
    $equipo['id_categoria']   = entero($_POST['id_categoria'] ?? '');
    $equipo['marca']          = trim($_POST['marca'] ?? '');
    $equipo['modelo']         = trim($_POST['modelo'] ?? '');

    // PHP vuelve a validar aunque el navegador ya lo haya hecho
    if ($equipo['num_inventario'] === '') { $errores[] = 'Escribe el número de inventario.'; }
    if ($equipo['descripcion'] === '')    { $errores[] = 'Escribe la descripción.'; }
    if (!$equipo['id_categoria'])         { $errores[] = 'Selecciona una categoría.'; }
    if ($equipo['marca'] === '')          { $errores[] = 'Escribe la marca.'; }

    if (!$errores) {
        $datos = [
            'num_inventario' => $equipo['num_inventario'],
            'descripcion'    => $equipo['descripcion'],
            'id_categoria'   => $equipo['id_categoria'],
            'marca'          => $equipo['marca'],
            'modelo'         => $equipo['modelo'] === '' ? null : $equipo['modelo'],
        ];

        try {
            if ($idEquipo) {
                $datos['id'] = $idEquipo;
                $sql = 'UPDATE equipos
                           SET num_inventario = :num_inventario, descripcion = :descripcion,
                               id_categoria = :id_categoria, marca = :marca, modelo = :modelo
                         WHERE id_equipo = :id';
            } else {
                // el estado no se manda: la columna tiene DEFAULT 'DISPONIBLE'
                $sql = 'INSERT INTO equipos (num_inventario, descripcion, id_categoria, marca, modelo)
                        VALUES (:num_inventario, :descripcion, :id_categoria, :marca, :modelo)';
            }
            $pdo->prepare($sql)->execute($datos);

            mensaje('exito', $idEquipo ? 'Equipo actualizado.' : 'Equipo registrado como disponible.');
            redirigir('equipos.php');
        } catch (PDOException $e) {
            if (codigo_error($e) === 1062) {
                $errores[] = 'Ya existe un equipo con el número de inventario ' . $equipo['num_inventario'] . '.';
            } elseif (codigo_error($e) === 1406) {
                $errores[] = 'Algún dato es demasiado largo.';
            } else {
                throw $e;
            }
        }
    }

    // para volver a mostrar la insignia al editar
    if ($idEquipo) {
        $consulta = $pdo->prepare('SELECT estado FROM equipos WHERE id_equipo = :id');
        $consulta->execute(['id' => $idEquipo]);
        $equipo['estado'] = $consulta->fetchColumn() ?: 'DISPONIBLE';
    }
}

$categorias = $pdo->query('SELECT id_categoria, nombre FROM categorias ORDER BY nombre')->fetchAll();

$titulo = $idEquipo ? 'Editar equipo' : 'Nuevo equipo';
$activa = 'equipos.php';
$estilos = ['formularios'];
$scripts = ['validacion'];
require __DIR__ . '/includes/encabezado.php';
?>
        <div class="encabezado-pagina">
            <h1><?= $titulo ?></h1>
            <p><?= $idEquipo ? 'Corrige los datos del equipo.' : 'Registra un equipo bajo resguardo.' ?></p>
        </div>

        <div class="formulario-layout">
            <section class="tarjeta">
                <?php if ($errores): ?>
                    <div class="mensaje mensaje-error" role="alert">
                        No se guardó el equipo:
                        <ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <form class="formulario" method="post" action="equipo-form.php" data-validar novalidate>
                    <input type="hidden" name="id_equipo" value="<?= $idEquipo ?: '' ?>">
                    <div class="campo">
                        <label for="num_inventario">Número de inventario <span class="obligatorio">*</span></label>
                        <input type="text" id="num_inventario" name="num_inventario" maxlength="30"
                               placeholder="INV-0011" value="<?= e($equipo['num_inventario']) ?>" required>
                        <p class="ayuda">Cada pieza lleva su propio número, aunque sea del mismo modelo.</p>
                    </div>
                    <div class="campo">
                        <label for="id_categoria">Categoría <span class="obligatorio">*</span></label>
                        <select id="id_categoria" name="id_categoria" required>
                            <option value="">Selecciona una categoría</option>
                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?= $categoria['id_categoria'] ?>"
                                    <?= (int) $equipo['id_categoria'] === (int) $categoria['id_categoria'] ? 'selected' : '' ?>>
                                    <?= e($categoria['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo campo-completo">
                        <label for="descripcion">Descripción <span class="obligatorio">*</span></label>
                        <input type="text" id="descripcion" name="descripcion" maxlength="150"
                               placeholder="Ej. Laptop de préstamo 05" value="<?= e($equipo['descripcion']) ?>" required>
                    </div>
                    <div class="campo">
                        <label for="marca">Marca <span class="obligatorio">*</span></label>
                        <input type="text" id="marca" name="marca" maxlength="50" placeholder="Ej. Dell"
                               value="<?= e($equipo['marca']) ?>" required>
                    </div>
                    <div class="campo">
                        <label for="modelo">Modelo</label>
                        <input type="text" id="modelo" name="modelo" maxlength="50" placeholder="Ej. Latitude 5420"
                               value="<?= e($equipo['modelo']) ?>">
                    </div>
                    <div class="campo campo-completo">
                        <span class="campo-etiqueta">Estado</span>
                        <div><?= insignia_estado($equipo['estado']) ?></div>
                        <p class="ayuda">
                            <?= $idEquipo
                                ? 'El estado cambia con los préstamos, devoluciones, mantenimientos y bajas.'
                                : 'Todo equipo nuevo entra como disponible.' ?>
                        </p>
                    </div>
                    <div class="acciones-formulario">
                        <button class="boton boton-primario" type="submit">Guardar equipo</button>
                        <a class="boton boton-secundario" href="equipos.php">Cancelar</a>
                    </div>
                </form>
            </section>

            <aside class="nota">
                <h3>Qué se registra</h3>
                <ul>
                    <li>Un registro por cada pieza física, con su número de inventario único.</li>
                    <li>Un equipo en <strong>Baja</strong> ya no se presta, pero conserva todo su historial.</li>
                    <li>Un equipo <strong>En mantenimiento</strong> no puede prestarse hasta que vuelva a estar disponible.</li>
                </ul>
            </aside>
        </div>
<?php require __DIR__ . '/includes/pie.php'; ?>
