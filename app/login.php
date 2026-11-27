<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/sesion.php';
require_once __DIR__ . '/includes/funciones.php';

if (!empty($_SESSION['usuario'])) {
    redirigir('index.php');
}

$error = '';
$nombreUsuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombreUsuario = trim($_POST['nombre_usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    // SELECT parametrizado: lo que escribe el usuario nunca se pega dentro del SQL
    $consulta = $pdo->prepare(
        'SELECT id_usuario, nombre_completo, password_hash, rol
           FROM usuarios
          WHERE nombre_usuario = :usuario AND activo = 1'
    );
    $consulta->execute(['usuario' => $nombreUsuario]);
    $usuario = $consulta->fetch();

    // password_verify compara contra el hash; la contraseña real nunca se guarda
    if ($usuario && password_verify($password, $usuario['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id'     => (int) $usuario['id_usuario'],
            'nombre' => $usuario['nombre_completo'],
            'rol'    => $usuario['rol'],
        ];
        redirigir('index.php');
    }

    $error = 'Usuario o contraseña incorrectos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión · Control de préstamos de equipo</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/formularios.css">
    <link rel="stylesheet" href="css/login.css">
    <script src="js/validacion.js" defer></script>
</head>
<body class="pagina-login">

<!-- Fondo decorativo animado -->
<div class="fondo-cielo" aria-hidden="true">
    <span class="nube nube-1"></span>
    <span class="nube nube-2"></span>
    <span class="nube nube-3"></span>
</div>

<main class="login">

    <!-- Panel de marca -->
    <section class="login-marca">
        <span class="login-logo" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M7 18a4 4 0 0 1-.6-7.96A5.5 5.5 0 0 1 17 8.5a4.5 4.5 0 0 1 .5 9.5H7z"/>
                <path d="M9.5 13.5l2 2 3.5-4"/>
            </svg>
        </span>
        <h1>Control de préstamos</h1>
        <p>Departamento de Soporte y Servicios Tecnológicos</p>
        <ul>
            <li>Sabe qué equipos están disponibles, prestados o en mantenimiento.</li>
            <li>Registra préstamos y devoluciones sin perder el historial.</li>
            <li>Detecta a tiempo las devoluciones vencidas.</li>
        </ul>
    </section>

    <!-- Formulario de acceso -->
    <section class="login-formulario">
        <h2>Iniciar sesión</h2>
        <p class="texto-suave">Ingresa con tu usuario del sistema.</p>

        <?php if ($error): ?>
            <div class="mensaje mensaje-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form class="formulario formulario-una-columna" method="post" action="login.php" data-validar novalidate>
            <div class="campo">
                <label for="nombre_usuario">Usuario <span class="obligatorio">*</span></label>
                <input type="text" id="nombre_usuario" name="nombre_usuario" maxlength="30"
                       autocomplete="username" placeholder="Tu usuario"
                       value="<?= e($nombreUsuario) ?>" required>
            </div>
            <div class="campo">
                <label for="password">Contraseña <span class="obligatorio">*</span></label>
                <input type="password" id="password" name="password"
                       autocomplete="current-password" placeholder="Tu contraseña" required>
            </div>
            <div class="acciones-formulario">
                <button class="boton boton-primario boton-bloque" type="submit">Entrar</button>
            </div>
        </form>

        <p class="ayuda">Los usuarios con rol <strong>Consulta</strong> solo pueden ver la información; los <strong>Administradores</strong> pueden registrar y modificar.</p>
    </section>

</main>

</body>
</html>
