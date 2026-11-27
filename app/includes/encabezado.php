<?php
// Antes de incluir este archivo, cada página define $titulo y $activa
// y, si los necesita, $estilos y $scripts (nombres sin extensión).
$estilos = $estilos ?? [];
$scripts = $scripts ?? [];
$usuario = usuario_actual();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · Control de préstamos de equipo</title>
    <link rel="stylesheet" href="css/styles.css">
<?php foreach ($estilos as $hoja): ?>
    <link rel="stylesheet" href="css/<?= $hoja ?>.css">
<?php endforeach; ?>
<?php foreach ($scripts as $script): ?>
    <script src="js/<?= $script ?>.js" defer></script>
<?php endforeach; ?>
</head>
<body>

<!-- Fondo decorativo animado -->
<div class="fondo-cielo" aria-hidden="true">
    <span class="nube nube-1"></span>
    <span class="nube nube-2"></span>
    <span class="nube nube-3"></span>
</div>

<!-- Casilla que abre y cierra el menú en pantallas pequeñas (solo CSS) -->
<input type="checkbox" id="menu-toggle" class="menu-toggle" aria-label="Mostrar u ocultar el menú">

<div class="app">

    <label for="menu-toggle" class="cortina" aria-hidden="true"></label>

    <!-- Menú lateral -->
    <aside class="menu">
        <a class="marca" href="index.php">
            <span class="marca-icono" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M7 18a4 4 0 0 1-.6-7.96A5.5 5.5 0 0 1 17 8.5a4.5 4.5 0 0 1 .5 9.5H7z"/>
                    <path d="M9.5 13.5l2 2 3.5-4"/>
                </svg>
            </span>
            <span class="marca-texto">
                <strong>Control de préstamos</strong>
                <small>Equipo tecnológico</small>
            </span>
        </a>

        <nav aria-label="Menú principal">
            <p class="menu-titulo">General</p>
            <?= enlace_menu('index.php', 'Panel principal', $activa) ?>

            <p class="menu-titulo">Inventario</p>
            <?= enlace_menu('equipos.php', 'Equipos', $activa) ?>
            <?= enlace_menu('mantenimiento.php', 'Mantenimiento', $activa) ?>

            <p class="menu-titulo">Préstamos</p>
<?php if (es_admin()): ?>
            <?= enlace_menu('prestamo-form.php', 'Nuevo préstamo', $activa) ?>
<?php endif; ?>
            <?= enlace_menu('prestamos.php', 'Activos y vencidos', $activa) ?>
<?php if (es_admin()): ?>
            <?= enlace_menu('devolucion-form.php', 'Registrar devolución', $activa) ?>
<?php endif; ?>
            <?= enlace_menu('historial.php', 'Historial', $activa) ?>

            <p class="menu-titulo">Personas</p>
            <?= enlace_menu('solicitantes.php', 'Solicitantes', $activa) ?>
<?php if (es_admin()): ?>
            <?= enlace_menu('usuarios.php', 'Usuarios del sistema', $activa) ?>
<?php endif; ?>
        </nav>
    </aside>

    <!-- Cabecera -->
    <header class="superior">
        <div class="superior-izquierda">
            <label for="menu-toggle" class="boton-menu" aria-hidden="true">
                <span></span><span></span><span></span>
            </label>
            <div class="superior-titulo">Departamento de Soporte y Servicios Tecnológicos</div>
        </div>
        <div class="usuario">
            <span class="usuario-avatar" aria-hidden="true"><?= e(iniciales($usuario['nombre'])) ?></span>
            <span class="usuario-nombre"><?= e($usuario['nombre']) ?></span>
            <span class="insignia insignia-info"><?= es_admin() ? 'Administrador' : 'Consulta' ?></span>
            <a class="boton boton-secundario boton-chico" href="logout.php">Cerrar sesión</a>
        </div>
    </header>

    <!-- Contenido -->
    <main class="contenido">
<?php mostrar_mensaje(); ?>
