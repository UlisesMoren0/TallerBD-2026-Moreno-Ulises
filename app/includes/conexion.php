<?php
// la sesión va primero para saber con qué usuario de MariaDB conectarse
require_once __DIR__ . '/sesion.php';

$archivoConfig = __DIR__ . '/../config.php';
if (!file_exists($archivoConfig)) {
    exit('Falta el archivo config.php. Cópialo desde config.ejemplo.php y pon tus datos.');
}
require_once $archivoConfig;

ini_set('display_errors', MOSTRAR_ERRORES ? '1' : '0');
error_reporting(E_ALL);
date_default_timezone_set('America/Mexico_City');

$dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PUERTO . ';dbname=' . DB_NOMBRE . ';charset=utf8mb4';

// Con rol Consulta se usa el usuario de solo lectura (rol_prestamos_consulta), si está configurado.
// Así, aunque alguien se saltara la revisión de PHP, MariaDB le negaría cualquier cambio.
$usuarioBd = DB_USUARIO;
$passwordBd = DB_PASSWORD;
if (($_SESSION['usuario']['rol'] ?? '') === 'CONSULTA'
    && defined('DB_USUARIO_CONSULTA') && DB_USUARIO_CONSULTA !== '') {
    $usuarioBd = DB_USUARIO_CONSULTA;
    $passwordBd = DB_PASSWORD_CONSULTA;
}

try {
    $pdo = new PDO($dsn, $usuarioBd, $passwordBd, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // un error de SQL lanza excepción
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // filas como arreglo con nombres de columna
        PDO::ATTR_EMULATE_PREPARES   => false,                  // preparadas reales en MariaDB
    ]);
    // misma hora que PHP para que NOW() no se desfase
    $pdo->exec("SET time_zone = '-06:00'");
} catch (PDOException $e) {
    http_response_code(500);
    $detalle = MOSTRAR_ERRORES ? '<br>' . htmlspecialchars($e->getMessage()) : '';
    exit('No se pudo conectar con la base de datos.' . $detalle);
}
