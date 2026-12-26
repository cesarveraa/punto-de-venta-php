<?php
declare(strict_types=1);

const ROLES = ['cajero' => 'Caja', 'operativo' => 'Almacén', 'administrador' => 'Administración'];

// Qué puestos usan cada dirección. Lo leen las rutas y el menú.
const CAJA = ['cajero', 'administrador'];
const ALMACEN = ['operativo', 'administrador'];
const TODOS = ['cajero', 'operativo', 'administrador'];
const ADMIN = ['administrador'];

function abrirSesion(): void
{
    session_name('caja');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']),
        'use_strict_mode' => true,
    ]);
}

/** Quién está usando el sistema. Se lee en cada visita: si la cuenta se desactiva, deja de funcionar al instante. */
function yo(): ?array
{
    static $yo = false;
    if ($yo !== false) return $yo;
    $yo = uno(
        'SELECT f.id, f.usuario, f.nombre, f.rol, f.sucursal_id, s.zona
         FROM funcionario f JOIN sucursal s ON s.id = f.sucursal_id WHERE f.id = ? AND f.activo',
        [$_SESSION['funcionario'] ?? 0],
    );
    // Administración puede trabajar con cualquier sucursal.
    if ($yo && $yo['rol'] === 'administrador' && isset($_SESSION['sucursal'])) {
        $s = uno('SELECT id AS sucursal_id, zona FROM sucursal WHERE id = ? AND activa', [$_SESSION['sucursal']]);
        if ($s) $yo = [...$yo, ...$s];
    }
    return $yo;
}

/** Campo oculto que demuestra que el formulario salió de esta página. */
function sello(): string
{
    $_SESSION['sello'] ??= bin2hex(random_bytes(24));
    return '<input type="hidden" name="sello" value="' . $_SESSION['sello'] . '">';
}

function traeSello(): bool
{
    $s = $_POST['sello'] ?? null;
    return is_string($s) && isset($_SESSION['sello']) && hash_equals($_SESSION['sello'], $s);
}
