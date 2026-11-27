<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/sesion.php';
require_once __DIR__ . '/includes/funciones.php';
requiere_admin();

$idUsuario = entero($_GET['id'] ?? $_POST['id_usuario'] ?? '');
$esMiCuenta = $idUsuario === usuario_actual()['id'];
$errores = [];
$formulario = ['nombre_completo' => '', 'nombre_usuario' => '', 'rol' => '', 'activo' => 1];

if ($idUsuario && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $consulta = $pdo->prepare('SELECT nombre_completo, nombre_usuario, rol, activo FROM usuarios WHERE id_usuario = :id');
    $consulta->execute(['id' => $idUsuario]);
    $formulario = $consulta->fetch();

    if (!$formulario) {
        mensaje('error', 'El usuario que buscas no existe.');
        redirigir('usuarios.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formulario['nombre_completo'] = trim($_POST['nombre_completo'] ?? '');
    $formulario['nombre_usuario']  = trim($_POST['nombre_usuario'] ?? '');
    $formulario['rol']             = $_POST['rol'] ?? '';
    $formulario['activo']          = ($_POST['activo'] ?? '1') === '0' ? 0 : 1;
    $password = $_POST['password'] ?? '';

    if ($formulario['nombre_completo'] === '') { $errores[] = 'Escribe el nombre completo.'; }
    if ($formulario['nombre_usuario'] === '')  { $errores[] = 'Escribe el nombre de usuario.'; }
    if (!in_array($formulario['rol'], ['ADMINISTRADOR', 'CONSULTA'], true)) { $errores[] = 'Selecciona un rol.'; }
    // al editar, la contraseña vacía significa "no cambiarla"
    if ((!$idUsuario || $password !== '') && strlen($password) < 8) {
        $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
    }
    // evita que un administrador se quite el acceso a sí mismo
    if ($esMiCuenta && ($formulario['rol'] !== 'ADMINISTRADOR' || !$formulario['activo'])) {
        $errores[] = 'No puedes quitarte el rol de administrador ni desactivar tu propia cuenta.';
    }

    if (!$errores) {
        $datos = [
            'nombre_completo' => $formulario['nombre_completo'],
            'nombre_usuario'  => $formulario['nombre_usuario'],
            'rol'             => $formulario['rol'],
            'activo'          => $formulario['activo'],
        ];

        try {
            if ($idUsuario) {
                $datos['id'] = $idUsuario;
                $sql = 'UPDATE usuarios
                           SET nombre_completo = :nombre_completo, nombre_usuario = :nombre_usuario,
                               rol = :rol, activo = :activo';
                if ($password !== '') {
                    $sql .= ', password_hash = :hash';
                    $datos['hash'] = password_hash($password, PASSWORD_DEFAULT);
                }
                $sql .= ' WHERE id_usuario = :id';
            } else {
                // solo se guarda el hash, nunca la contraseña
                $datos['hash'] = password_hash($password, PASSWORD_DEFAULT);
                $sql = 'INSERT INTO usuarios (nombre_completo, nombre_usuario, rol, activo, password_hash)
                        VALUES (:nombre_completo, :nombre_usuario, :rol, :activo, :hash)';
            }
            $pdo->prepare($sql)->execute($datos);

            if ($esMiCuenta) {
                $_SESSION['usuario']['nombre'] = $formulario['nombre_completo'];
            }
            mensaje('exito', $idUsuario ? 'Usuario actualizado.' : 'Usuario creado.');
            redirigir('usuarios.php');
        } catch (PDOException $e) {
            if (codigo_error($e) === 1062) {
                $errores[] = 'El usuario ' . $formulario['nombre_usuario'] . ' ya existe.';
            } elseif (codigo_error($e) === 1406) {
                $errores[] = 'Algún dato es demasiado largo.';
            } else {
                throw $e;
            }
        }
    }
}

$usuarios = $pdo->query(
    'SELECT id_usuario, nombre_completo, nombre_usuario, rol, activo
       FROM usuarios
      ORDER BY activo DESC, nombre_completo'
)->fetchAll();

$titulo = 'Usuarios del sistema';
$activa = 'usuarios.php';
$estilos = ['tablas', 'formularios'];
$scripts = ['validacion'];
require __DIR__ . '/includes/encabezado.php';
?>
        <div class="encabezado-pagina">
            <h1>Usuarios del sistema</h1>
            <p>Personas que usan la aplicación y qué pueden hacer en ella. Solo disponible para administradores.</p>
        </div>

        <div class="formulario-layout">
            <section class="tarjeta">
                <div class="tarjeta-encabezado">
                    <h2>Usuarios registrados</h2>
                </div>
                <div class="tabla-contenedor">
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Usuario</th>
                                <th>Rol</th>
                                <th>Estado</th>
                                <th class="columna-acciones">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $fila): ?>
                            <tr>
                                <td data-label="Nombre"><?= e($fila['nombre_completo']) ?></td>
                                <td data-label="Usuario"><span class="codigo"><?= e($fila['nombre_usuario']) ?></span></td>
                                <td data-label="Rol"><span class="insignia insignia-info"><?= $fila['rol'] === 'ADMINISTRADOR' ? 'Administrador' : 'Consulta' ?></span></td>
                                <td data-label="Estado">
                                    <?= $fila['activo']
                                        ? '<span class="insignia insignia-disponible">Activo</span>'
                                        : '<span class="insignia insignia-baja">Inactivo</span>' ?>
                                </td>
                                <td class="columna-acciones" data-label="Acciones"><div class="acciones-fila">
                                    <a class="boton boton-secundario boton-chico" href="usuarios.php?id=<?= $fila['id_usuario'] ?>">Editar</a>
                                </div></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="tarjeta">
                <h2><?= $idUsuario ? 'Editar usuario' : 'Nuevo usuario' ?></h2>
                <?php if ($errores): ?>
                    <div class="mensaje mensaje-error" role="alert">
                        <ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>
                <form class="formulario formulario-una-columna" method="post" action="usuarios.php" data-validar novalidate>
                    <input type="hidden" name="id_usuario" value="<?= $idUsuario ?: '' ?>">
                    <div class="campo">
                        <label for="nombre_completo">Nombre completo <span class="obligatorio">*</span></label>
                        <input type="text" id="nombre_completo" name="nombre_completo" maxlength="100"
                               value="<?= e($formulario['nombre_completo']) ?>" required>
                    </div>
                    <div class="campo">
                        <label for="nombre_usuario">Usuario <span class="obligatorio">*</span></label>
                        <input type="text" id="nombre_usuario" name="nombre_usuario" maxlength="30" autocomplete="off"
                               value="<?= e($formulario['nombre_usuario']) ?>" required>
                    </div>
                    <div class="campo">
                        <label for="password">Contraseña <?= $idUsuario ? '' : '<span class="obligatorio">*</span>' ?></label>
                        <input type="password" id="password" name="password" minlength="8" autocomplete="new-password"
                               <?= $idUsuario ? '' : 'required' ?>>
                        <p class="ayuda">
                            <?= $idUsuario ? 'Déjala vacía para conservar la actual. ' : '' ?>Mínimo 8 caracteres. Se guarda cifrada, nunca en texto plano.
                        </p>
                    </div>
                    <div class="campo">
                        <label for="rol">Rol <span class="obligatorio">*</span></label>
                        <select id="rol" name="rol" required>
                            <option value="">Selecciona un rol</option>
                            <option value="ADMINISTRADOR" <?= $formulario['rol'] === 'ADMINISTRADOR' ? 'selected' : '' ?>>Administrador</option>
                            <option value="CONSULTA" <?= $formulario['rol'] === 'CONSULTA' ? 'selected' : '' ?>>Consulta</option>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="activo">Estado</label>
                        <select id="activo" name="activo">
                            <option value="1" <?= $formulario['activo'] ? 'selected' : '' ?>>Activo</option>
                            <option value="0" <?= $formulario['activo'] ? '' : 'selected' ?>>Inactivo</option>
                        </select>
                        <p class="ayuda">Un usuario inactivo ya no puede iniciar sesión.</p>
                    </div>
                    <div class="acciones-formulario">
                        <button class="boton boton-primario" type="submit"><?= $idUsuario ? 'Guardar cambios' : 'Crear usuario' ?></button>
                        <?php if ($idUsuario): ?>
                            <a class="boton boton-secundario" href="usuarios.php">Cancelar</a>
                        <?php endif; ?>
                    </div>
                </form>
                <div class="nota">
                    <h3>Roles</h3>
                    <ul>
                        <li><strong>Administrador:</strong> registra y modifica equipos, solicitantes, préstamos y devoluciones.</li>
                        <li><strong>Consulta:</strong> solo puede ver la información.</li>
                    </ul>
                </div>
            </section>
        </div>
<?php require __DIR__ . '/includes/pie.php'; ?>
