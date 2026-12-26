<?php
declare(strict_types=1);

/** Lo que se puede vender en una sucursal, con su stock. */
function catalogo(int $sucursal): array
{
    return consultar(
        'SELECT p.*, coalesce(i.cantidad, 0) AS cantidad, coalesce(i.minimo, 0) AS minimo
         FROM producto p LEFT JOIN inventario i ON i.producto_id = p.id AND i.sucursal_id = ?
         WHERE p.activo ORDER BY p.categoria, p.nombre',
        [$sucursal],
    );
}

function categorias(): array
{
    return array_column(consultar('SELECT DISTINCT categoria FROM producto ORDER BY categoria'), 'categoria');
}

function productos(string $buscar, string $categoria, ?int $proveedor, bool $retirados): array
{
    $p = parecido($buscar);
    [$donde, $datos] = donde([
        '(p.nombre ILIKE ? OR p.codigo = ?)' => $p ? [$p, trim($buscar)] : null,
        'p.categoria = ?' => $categoria,
        'p.proveedor_id = ?' => $proveedor,
        'p.activo = ?' => $retirados ? 'false' : 'true',
    ]);
    return consultar(
        "SELECT p.*, v.nombre AS proveedor, round((p.precio_venta - p.precio_compra) / p.precio_venta * 100) AS margen,
                (SELECT coalesce(sum(cantidad), 0) FROM inventario WHERE producto_id = p.id) AS cantidad
         FROM producto p JOIN proveedor v ON v.id = p.proveedor_id $donde ORDER BY p.categoria, p.nombre",
        $datos,
    );
}

function guardarProducto(array $yo, array $d): void
{
    $id = ($d['id'] ?? '') === '' ? null : entero($d['id'], 1, 'Ese producto no existe.');
    $codigo = opcional($d['codigo'] ?? '', 'El código tiene hasta 20 números o letras.', 20);
    if ($codigo !== '' && !preg_match('/^[0-9A-Za-z-]+$/', $codigo)) throw new Aviso('El código solo lleva números, letras o guiones.');
    $nombre = texto($d['nombre'] ?? '', 'Escribe el nombre del producto.');
    $compra = decimal(centavos((string) ($d['precio_compra'] ?? '')));
    $venta = decimal(centavos((string) ($d['precio_venta'] ?? '')));
    if ((float) $venta <= 0) throw new Aviso('El precio de venta tiene que ser mayor que cero.');
    $valores = [$codigo ?: null, $nombre, texto($d['categoria'] ?? '', 'Escribe la categoría.', 40), $compra, $venta, entero($d['proveedor'] ?? '', 1, 'Elige un proveedor.')];
    try {
        transaccion(function () use ($yo, $id, $valores, $nombre, $compra, $venta) {
            if (!$id) {
                consultar('INSERT INTO producto (codigo, nombre, categoria, precio_compra, precio_venta, proveedor_id) VALUES (?, ?, ?, ?, ?, ?)', $valores);
                anotar($yo, 'Productos', "Agregó $nombre a " . bs($venta));
                return;
            }
            $antes = uno('SELECT * FROM producto WHERE id = ? FOR UPDATE', [$id]) ?? throw new Aviso('Ese producto no existe.');
            consultar('UPDATE producto SET codigo = ?, nombre = ?, categoria = ?, precio_compra = ?, precio_venta = ?, proveedor_id = ? WHERE id = ?', [...$valores, $id]);
            if ($antes['precio_venta'] !== $venta) anotar($yo, 'Precios', "$nombre: de " . bs($antes['precio_venta']) . ' a ' . bs($venta));
            if ($antes['precio_compra'] !== $compra) anotar($yo, 'Costos', "$nombre: de " . bs($antes['precio_compra']) . ' a ' . bs($compra));
        });
    } catch (PDOException $e) {
        throw match (true) {
            esErrorBd($e, '23505') => new Aviso(str_contains($e->getMessage(), 'codigo') ? 'Ese código ya es de otro producto.' : 'Ya hay un producto con ese nombre.'),
            esErrorBd($e, '23503') => new Aviso('Ese proveedor no existe.'),
            default => $e,
        };
    }
}

/** Un producto con ventas no se borra: deja de venderse y su historia queda. */
function retirarProducto(array $yo, int $id, bool $activo): void
{
    $p = uno('UPDATE producto SET activo = ? WHERE id = ? RETURNING nombre', [$activo ? 'true' : 'false', $id]) ?? throw new Aviso('Ese producto no existe.');
    anotar($yo, 'Productos', ($activo ? 'Volvió a vender ' : 'Retiró ') . $p['nombre']);
}
