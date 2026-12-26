<?php
declare(strict_types=1);

const INTENTOS = 5;
const ESPERA = 10; // Minutos sin poder entrar después de fallar tantas veces.

function entrar(string $usuario, string $clave): ?array
{
    $usuario = mb_substr(trim($usuario), 0, 60);
    if (uno("SELECT 1 FROM intento WHERE usuario = ? AND fallos >= ? AND ultimo > now() - ? * interval '1 minute'", [$usuario, INTENTOS, ESPERA])) {
        throw new Aviso('Demasiados intentos. Espera ' . ESPERA . ' minutos o pide a administración una clave nueva.');
    }
    $f = uno('SELECT * FROM funcionario WHERE usuario = ? AND activo', [$usuario]);
    // Se compara siempre, para que un usuario inexistente tarde lo mismo.
    $guardada = $f['clave'] ?? '$2y$10$ks3QOHo0Lxa0SJo/x./j6uoO0qFXaF6lV7GrExpiZT9SHya2ph3A.';
    if (password_verify($clave, $guardada) && $f) {
        consultar('DELETE FROM intento WHERE usuario = ?', [$usuario]);
        return $f;
    }
    consultar(
        "INSERT INTO intento (usuario, fallos) VALUES (?, 1) ON CONFLICT (usuario) DO UPDATE
         SET ultimo = now(), fallos = CASE WHEN intento.ultimo > now() - ? * interval '1 minute' THEN intento.fallos + 1 ELSE 1 END",
        [$usuario, ESPERA],
    );
    consultar("DELETE FROM intento WHERE ultimo < now() - interval '1 day'");
    return null;
}

function cifrar(mixed $clave): string
{
    $clave = is_string($clave) ? $clave : '';
    if (mb_strlen($clave) < 8) throw new Aviso('La clave necesita al menos 8 caracteres.');
    if (strlen($clave) > 72) throw new Aviso('La clave es demasiado larga.');
    return password_hash($clave, PASSWORD_BCRYPT, ['cost' => 10]);
}

function anotar(array $yo, string $tema, string $detalle): void
{
    consultar('INSERT INTO bitacora (funcionario_id, tema, detalle) VALUES (?, ?, ?)', [$yo['id'], $tema, $detalle]);
}

function bitacora(?int $quien, ?string $tema, int $pagina, int $porPagina = 50): array
{
    [$donde, $datos] = donde(['b.funcionario_id = ?' => $quien, 'b.tema = ?' => $tema]);
    return consultar(
        "SELECT b.fecha, b.tema, b.detalle, f.nombre FROM bitacora b JOIN funcionario f ON f.id = b.funcionario_id
         $donde ORDER BY b.id DESC LIMIT ? OFFSET ?",
        [...$datos, $porPagina + 1, ($pagina - 1) * $porPagina],
    );
}

function personal(): array
{
    return consultar(
        'SELECT f.id, f.usuario, f.nombre, f.rol, f.sucursal_id, f.activo, s.zona
         FROM funcionario f JOIN sucursal s ON s.id = f.sucursal_id ORDER BY NOT f.activo, f.nombre',
    );
}

/** Crea una cuenta o, si trae número, la cambia. Al cambiarla, la clave vacía deja la que tenía. */
function guardarFuncionario(array $yo, array $d): void
{
    $id = ($d['id'] ?? '') === '' ? null : entero($d['id'], 1, 'Esa cuenta no existe.');
    $rol = $d['rol'] ?? '';
    if (!is_string($rol) || !isset(ROLES[$rol])) throw new Aviso('Elige un puesto.');
    if ($id === $yo['id'] && $rol !== 'administrador') throw new Aviso('No puedes quitarte la administración a ti.');
    $usuario = $d['usuario'] ?? '';
    if (!is_string($usuario) || !preg_match('/^[a-z0-9._-]{3,30}$/', $usuario)) {
        throw new Aviso('El usuario va en minúsculas, sin espacios y con 3 letras o más.');
    }
    $nombre = texto($d['nombre'] ?? '', 'Escribe el nombre.');
    $sucursal = entero($d['sucursal'] ?? '', 1, 'Elige una sucursal.');
    $clave = $id && ($d['clave'] ?? '') === '' ? null : cifrar($d['clave'] ?? '');
    try {
        transaccion(function () use ($yo, $id, $usuario, $nombre, $rol, $sucursal, $clave) {
            if (!$id) {
                consultar('INSERT INTO funcionario (usuario, nombre, rol, sucursal_id, clave) VALUES (?, ?, ?, ?, ?)', [$usuario, $nombre, $rol, $sucursal, $clave]);
                anotar($yo, 'Personal', "Agregó a $nombre ($usuario) en " . ROLES[$rol]);
                return;
            }
            $antes = uno('SELECT * FROM funcionario WHERE id = ? FOR UPDATE', [$id]) ?? throw new Aviso('Esa cuenta no existe.');
            consultar('UPDATE funcionario SET usuario = ?, nombre = ?, rol = ?, sucursal_id = ?, clave = coalesce(?, clave) WHERE id = ?',
                [$usuario, $nombre, $rol, $sucursal, $clave, $id]);
            if ($clave) consultar('DELETE FROM intento WHERE usuario = ?', [$usuario]);
            $cambios = array_keys(array_filter([
                'el usuario' => $antes['usuario'] !== $usuario,
                'el nombre' => $antes['nombre'] !== $nombre,
                'el puesto a ' . ROLES[$rol] => $antes['rol'] !== $rol,
                'la sucursal' => $antes['sucursal_id'] !== $sucursal,
                'la clave' => $clave !== null,
            ]));
            if ($cambios) anotar($yo, 'Personal', "Cambió de $nombre: " . implode(', ', $cambios));
        });
    } catch (PDOException $e) {
        throw match (true) {
            esErrorBd($e, '23505') => new Aviso('Ese usuario ya existe.'),
            esErrorBd($e, '23503') => new Aviso('Esa sucursal no existe.'),
            default => $e,
        };
    }
}

function activarFuncionario(array $yo, int $id, bool $activo): void
{
    if ($id === $yo['id']) throw new Aviso('No puedes desactivar tu propia cuenta.');
    if (!$activo && uno('SELECT 1 FROM turno WHERE funcionario_id = ? AND cerrado IS NULL', [$id])) {
        throw new Aviso('Tiene una caja abierta. Tiene que cerrarla antes de desactivar la cuenta.');
    }
    $f = uno('UPDATE funcionario SET activo = ? WHERE id = ? RETURNING nombre', [$activo ? 'true' : 'false', $id]) ?? throw new Aviso('Esa cuenta no existe.');
    anotar($yo, 'Personal', ($activo ? 'Activó' : 'Desactivó') . " la cuenta de {$f['nombre']}");
}

function cambiarClave(array $yo, string $actual, string $nueva): void
{
    $f = uno('SELECT clave FROM funcionario WHERE id = ?', [$yo['id']]);
    if (!password_verify($actual, $f['clave'])) throw new Aviso('La clave actual no coincide.');
    consultar('UPDATE funcionario SET clave = ? WHERE id = ?', [cifrar($nueva), $yo['id']]);
}

function sucursales(bool $todas = false): array
{
    return consultar(
        'SELECT s.*, (SELECT count(*) FROM funcionario f WHERE f.sucursal_id = s.id AND f.activo) AS personal,
                (SELECT count(*) FROM turno t WHERE t.sucursal_id = s.id AND t.cerrado IS NULL) AS cajas
         FROM sucursal s ' . ($todas ? '' : 'WHERE s.activa ') . 'ORDER BY NOT s.activa, s.zona',
    );
}

function guardarSucursal(array $yo, array $d): void
{
    $id = ($d['id'] ?? '') === '' ? null : entero($d['id'], 1, 'Esa sucursal no existe.');
    $valores = [
        texto($d['zona'] ?? '', 'Escribe la zona.', 40),
        opcional($d['direccion'] ?? '', 'La dirección es demasiado larga.', 120),
        opcional($d['telefono'] ?? '', 'Revisa el teléfono.', 30),
    ];
    try {
        if ($id) consultar('UPDATE sucursal SET zona = ?, direccion = ?, telefono = ? WHERE id = ?', [...$valores, $id]);
        else consultar('INSERT INTO sucursal (zona, direccion, telefono) VALUES (?, ?, ?)', $valores);
    } catch (PDOException $e) {
        throw esErrorBd($e, '23505') ? new Aviso('Ya hay una sucursal en esa zona.') : $e;
    }
    anotar($yo, 'Sucursales', ($id ? 'Cambió los datos de ' : 'Agregó ') . $valores[0]);
}

function activarSucursal(array $yo, int $id, bool $activa): void
{
    if (!$activa) {
        if ($id === $yo['sucursal_id']) throw new Aviso('Estás trabajando en esa sucursal. Elige otra arriba antes de cerrarla.');
        if (uno('SELECT 1 FROM funcionario WHERE sucursal_id = ? AND activo', [$id])) throw new Aviso('Todavía tiene personal activo. Pásalo a otra sucursal primero.');
        if (uno('SELECT 1 FROM inventario WHERE sucursal_id = ? AND cantidad > 0', [$id])) throw new Aviso('Todavía tiene productos. Trasládalos a otra sucursal primero.');
    }
    $s = uno('UPDATE sucursal SET activa = ? WHERE id = ? RETURNING zona', [$activa ? 'true' : 'false', $id]) ?? throw new Aviso('Esa sucursal no existe.');
    anotar($yo, 'Sucursales', ($activa ? 'Abrió ' : 'Cerró ') . $s['zona']);
}
