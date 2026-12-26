<?php
declare(strict_types=1);

const MOTIVOS = ['Conteo', 'Vencido', 'Roto', 'Pérdida o robo', 'Uso de la tienda'];

function existencias(int $sucursal, string $buscar = '', string $categoria = '', string $estado = ''): array
{
    $p = parecido($buscar);
    [$donde, $datos] = donde([
        '(p.activo OR coalesce(i.cantidad, 0) > ?)' => 0,
        '(p.nombre ILIKE ? OR p.codigo = ?)' => $p ? [$p, trim($buscar)] : null,
        'p.categoria = ?' => $categoria,
        'coalesce(i.cantidad, 0) <= ? * coalesce(i.minimo, 0)' => ['pocos' => 1, 'agotados' => 0][$estado] ?? null,
    ]);
    return consultar(
        "SELECT p.id, p.nombre, p.categoria, p.codigo, p.dibujo, p.precio_venta, coalesce(i.cantidad, 0) AS cantidad, coalesce(i.minimo, 0) AS minimo,
                coalesce(e.cantidad, 0) AS en_camino, coalesce(i.cantidad, 0) * p.precio_compra AS valor
         FROM producto p LEFT JOIN inventario i ON i.producto_id = p.id AND i.sucursal_id = ?
         LEFT JOIN en_camino e ON e.producto_id = p.id AND e.sucursal_id = ?
         $donde ORDER BY coalesce(i.cantidad, 0) > coalesce(i.minimo, 0), p.categoria, p.nombre",
        [$sucursal, $sucursal, ...$datos],
    );
}

/** Un producto con su stock en esta sucursal y en las demás. */
function ficha(int $sucursal, int $producto): ?array
{
    $p = uno(
        'SELECT p.*, v.nombre AS proveedor, coalesce(i.cantidad, 0) AS cantidad, coalesce(i.minimo, 0) AS minimo, coalesce(e.cantidad, 0) AS en_camino
         FROM producto p JOIN proveedor v ON v.id = p.proveedor_id
         LEFT JOIN inventario i ON i.producto_id = p.id AND i.sucursal_id = ?
         LEFT JOIN en_camino e ON e.producto_id = p.id AND e.sucursal_id = ? WHERE p.id = ?',
        [$sucursal, $sucursal, $producto],
    );
    if ($p) {
        $p['otras'] = consultar(
            'SELECT s.zona, coalesce(i.cantidad, 0) AS cantidad FROM sucursal s LEFT JOIN inventario i ON i.sucursal_id = s.id AND i.producto_id = ?
             WHERE s.activa AND s.id <> ? ORDER BY s.zona',
            [$producto, $sucursal],
        );
    }
    return $p;
}

function kardex(int $sucursal, int $producto, int $pagina = 1, ?int $porPagina = 40): array
{
    return consultar(
        'SELECT m.id, m.fecha, m.tipo, m.cantidad, m.saldo, m.documento, m.motivo, f.nombre AS quien
         FROM movimiento m JOIN funcionario f ON f.id = m.funcionario_id
         WHERE m.sucursal_id = ? AND m.producto_id = ? ORDER BY m.id DESC' . ($porPagina ? ' LIMIT ? OFFSET ?' : ''),
        $porPagina ? [$sucursal, $producto, $porPagina + 1, ($pagina - 1) * $porPagina] : [$sucursal, $producto],
    );
}

/** Corrige el stock con lo que se contó. Devuelve la diferencia. */
function ajustar(array $yo, int $producto, int $hay, string $motivo): int
{
    if (!in_array($motivo, MOTIVOS, true)) throw new Aviso('Elige el motivo del cambio.');
    uno('SELECT 1 FROM producto WHERE id = ?', [$producto]) ?? throw new Aviso('Ese producto no existe.');
    return uno('SELECT contar(?, ?, ?, ?, ?) AS diferencia', [$yo['sucursal_id'], $producto, $hay, $yo['id'], $motivo])['diferencia'];
}

function ponerMinimo(array $yo, int $producto, int $minimo): void
{
    uno('SELECT 1 FROM producto WHERE id = ?', [$producto]) ?? throw new Aviso('Ese producto no existe.');
    consultar(
        'INSERT INTO inventario (sucursal_id, producto_id, minimo) VALUES (?, ?, ?) ON CONFLICT (sucursal_id, producto_id) DO UPDATE SET minimo = EXCLUDED.minimo',
        [$yo['sucursal_id'], $producto, $minimo],
    );
}

/** Manda productos a otra sucursal. Salen del stock de aquí en este momento. */
function trasladar(array $yo, int $destino, array $lista): int
{
    $cantidades = cantidades($lista) ?: throw new Aviso('Escribe cuántas unidades envías.');
    if ($destino === $yo['sucursal_id']) throw new Aviso('Elige una sucursal distinta de esta.');
    uno('SELECT 1 FROM sucursal WHERE id = ? AND activa', [$destino]) ?? throw new Aviso('Elige a qué sucursal van.');
    try {
        return transaccion(function () use ($yo, $destino, $cantidades) {
            $id = uno('INSERT INTO traslado (origen_id, destino_id, enviado_por) VALUES (?, ?, ?) RETURNING id', [$yo['sucursal_id'], $destino, $yo['id']])['id'];
            foreach ($cantidades as $p => $n) consultar('INSERT INTO traslado_producto (traslado_id, producto_id, cantidad) VALUES (?, ?, ?)', [$id, $p, $n]);
            return $id;
        });
    } catch (PDOException $e) {
        throw match (true) {
            faltaStock($e) => new Aviso('No alcanza el stock de uno de los productos.'),
            esErrorBd($e, '23503') => new Aviso('Uno de los productos no existe.'),
            default => $e,
        };
    }
}

/** El destino confirma que llegó, o el origen lo cancela y los productos vuelven. */
function cerrarTraslado(array $yo, int $id, string $estado): void
{
    $lado = ['recibido' => 'destino_id', 'cancelado' => 'origen_id'][$estado] ?? throw new Aviso('Ese estado no existe.');
    if (!uno(
        "UPDATE traslado SET estado = ?, cerrado = now(), cerrado_por = ? WHERE id = ? AND $lado = ? AND estado = 'en camino' RETURNING id",
        [$estado, $yo['id'], $id, $yo['sucursal_id']],
    )) throw new Aviso($estado === 'recibido' ? 'Ese traslado ya se cerró o no viene a esta sucursal.' : 'Ese traslado ya se cerró o no salió de esta sucursal.');
}

const TRASLADO = 'SELECT t.*, o.zona AS origen, d.zona AS destino, e.nombre AS envio, c.nombre AS cerro,
    (SELECT sum(cantidad) FROM traslado_producto WHERE traslado_id = t.id) AS unidades
    FROM traslado t JOIN sucursal o ON o.id = t.origen_id JOIN sucursal d ON d.id = t.destino_id
    JOIN funcionario e ON e.id = t.enviado_por LEFT JOIN funcionario c ON c.id = t.cerrado_por ';

function traslados(int $sucursal, int $pagina, int $porPagina = 30): array
{
    return consultar(TRASLADO . "WHERE ? IN (t.origen_id, t.destino_id) ORDER BY t.estado <> 'en camino', t.id DESC LIMIT ? OFFSET ?",
        [$sucursal, $porPagina + 1, ($pagina - 1) * $porPagina]);
}

function traslado(int $id, int $sucursal): ?array
{
    $t = uno(TRASLADO . 'WHERE t.id = ? AND ? IN (t.origen_id, t.destino_id)', [$id, $sucursal]);
    if ($t) $t['lineas'] = consultar('SELECT p.nombre, p.codigo, d.cantidad FROM traslado_producto d JOIN producto p ON p.id = d.producto_id WHERE d.traslado_id = ? ORDER BY p.nombre', [$id]);
    return $t;
}
