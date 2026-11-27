<?php
// Escapa texto antes de imprimirlo en HTML (evita XSS)
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

function redirigir(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// Convierte lo que llega de un formulario en un id válido, o 0 si no lo es
function entero($valor): int
{
    $numero = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $numero === false ? 0 : $numero;
}

// datetime-local manda "2026-11-27T10:30"; MariaDB espera "2026-11-27 10:30:00"
function fecha_formulario(string $valor): ?string
{
    $fecha = DateTime::createFromFormat('Y-m-d\TH:i', $valor);
    if (!$fecha || $fecha->format('Y-m-d\TH:i') !== $valor) {
        return null;
    }
    return $fecha->format('Y-m-d H:i:s');
}

function fecha_mx(?string $fecha): string
{
    return $fecha ? date('d/m/Y H:i', strtotime($fecha)) : '—';
}

// Número de error de MariaDB: 1062 duplicado, 1451 tiene registros ligados, 4025 falla un CHECK
function codigo_error(PDOException $e): int
{
    return (int) ($e->errorInfo[1] ?? 0);
}

function insignia_estado(string $estado): string
{
    $estados = [
        'DISPONIBLE'    => ['disponible', 'Disponible'],
        'PRESTADO'      => ['prestado', 'Prestado'],
        'MANTENIMIENTO' => ['mantenimiento', 'En mantenimiento'],
        'BAJA'          => ['baja', 'Baja'],
    ];
    [$clase, $texto] = $estados[$estado] ?? ['info', $estado];
    return '<span class="insignia insignia-' . $clase . '">' . $texto . '</span>';
}

function enlace_menu(string $archivo, string $texto, string $activa): string
{
    $actual = $archivo === $activa ? ' aria-current="page"' : '';
    return '<a class="enlace" href="' . $archivo . '"' . $actual . '>' . $texto . '</a>';
}

function iniciales(string $nombre): string
{
    preg_match_all('/(?<!\p{L})\p{L}/u', $nombre, $letras);
    return implode('', array_slice($letras[0], 0, 2));
}
