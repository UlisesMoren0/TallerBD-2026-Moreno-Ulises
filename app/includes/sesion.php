<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requiere_sesion(): void
{
    if (empty($_SESSION['usuario'])) {
        header('Location: login.php');
        exit;
    }
}

function es_admin(): bool
{
    return ($_SESSION['usuario']['rol'] ?? '') === 'ADMINISTRADOR';
}

// Situación 5: el rol CONSULTA solo puede ver
function requiere_admin(): void
{
    requiere_sesion();
    if (!es_admin()) {
        mensaje('error', 'Tu usuario es de solo consulta; no puede registrar ni modificar información.');
        header('Location: index.php');
        exit;
    }
}

function usuario_actual(): array
{
    return $_SESSION['usuario'];
}

// Mensaje que sobrevive a una redirección y se muestra una sola vez
function mensaje(string $tipo, string $texto): void
{
    $_SESSION['mensaje'] = ['tipo' => $tipo, 'texto' => $texto];
}

function mostrar_mensaje(): void
{
    if (empty($_SESSION['mensaje'])) {
        return;
    }
    $m = $_SESSION['mensaje'];
    unset($_SESSION['mensaje']);
    echo '<div class="mensaje mensaje-' . $m['tipo'] . '" role="status">' . htmlspecialchars($m['texto']) . '</div>';
}
