<?php
declare(strict_types=1);

/** Crea o cambia un cliente. En la caja solo se escribe el nombre, así que ahí no se tocan los demás datos. */
function guardarCliente(array $d, bool $soloNombre = false): string
{
    $ci = trim((string) ($d['ci'] ?? ''));
    if (!preg_match('/^[0-9A-Za-z-]{4,15}$/', $ci)) throw new Aviso('Revisa el CI o NIT.');
    $nombre = texto($d['nombre'] ?? '', 'Escribe el nombre del cliente.');
    if ($soloNombre) {
        consultar('INSERT INTO cliente (ci, nombre) VALUES (?, ?) ON CONFLICT (ci) DO UPDATE SET nombre = EXCLUDED.nombre', [$ci, $nombre]);
        return $ci;
    }
    $correo = opcional($d['correo'] ?? '', 'El correo es demasiado largo.');
    if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) throw new Aviso('Revisa el correo.');
    consultar(
        'INSERT INTO cliente (ci, nombre, telefono, correo) VALUES (?, ?, ?, ?)
         ON CONFLICT (ci) DO UPDATE SET nombre = EXCLUDED.nombre, telefono = EXCLUDED.telefono, correo = EXCLUDED.correo',
        [$ci, $nombre, opcional($d['telefono'] ?? '', 'Revisa el teléfono.', 30), $correo],
    );
    return $ci;
}

function clientes(string $buscar, int $pagina, int $porPagina = 40): array
{
    [$donde, $datos] = donde(['(c.nombre ILIKE ? OR c.ci LIKE ?)' => ($p = parecido($buscar)) ? [$p, $p] : null]);
    return consultar(
        "SELECT c.*, count(v.id) AS compras, coalesce(sum(v.total), 0) AS gastado, max(v.fecha) AS ultima
         FROM cliente c LEFT JOIN venta v ON v.cliente_ci = c.ci AND NOT v.anulada
         $donde GROUP BY c.ci ORDER BY max(v.fecha) DESC NULLS LAST, c.nombre LIMIT ? OFFSET ?",
        [...$datos, $porPagina + 1, ($pagina - 1) * $porPagina],
    );
}

function cliente(string $ci): ?array
{
    $c = uno('SELECT * FROM cliente WHERE ci = ?', [$ci]);
    if (!$c) return null;
    $c['ventas'] = consultar(
        'SELECT v.id, v.fecha, v.total, v.pago, v.anulada, v.sucursal_id, s.zona FROM venta v JOIN sucursal s ON s.id = v.sucursal_id
         WHERE v.cliente_ci = ? ORDER BY v.id DESC LIMIT 30',
        [$ci],
    );
    $c['favoritos'] = consultar(
        'SELECT p.nombre, sum(n.cantidad)::int AS unidades, sum(n.importe) AS importe FROM venta_neta n JOIN producto p ON p.id = n.producto_id
         WHERE n.cliente_ci = ? GROUP BY p.nombre HAVING sum(n.cantidad) > 0 ORDER BY unidades DESC, p.nombre LIMIT 8',
        [$ci],
    );
    return $c;
}
