<?php
declare(strict_types=1);

const ESTADOS_PEDIDO = ['pendiente' => 'Pendiente', 'parcial' => 'Llegó una parte', 'recibido' => 'Recibido', 'cancelado' => 'Cancelado'];

function proveedores(bool $todos = false): array
{
    return consultar(
        "SELECT v.*, (SELECT count(*) FROM producto p WHERE p.proveedor_id = v.id AND p.activo) AS productos,
                (SELECT count(*) FROM pedido d WHERE d.proveedor_id = v.id AND d.estado IN ('pendiente', 'parcial')) AS abiertos
         FROM proveedor v " . ($todos ? '' : 'WHERE v.activo ') . 'ORDER BY NOT v.activo, v.nombre',
    );
}

function guardarProveedor(array $yo, array $d): void
{
    $id = ($d['id'] ?? '') === '' ? null : entero($d['id'], 1, 'Ese proveedor no existe.');
    $correo = opcional($d['correo'] ?? '', 'El correo es demasiado largo.');
    if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) throw new Aviso('Revisa el correo.');
    $dias = entero($d['dias_entrega'] ?? '', 0, 'Escribe en cuántos días entrega.');
    if ($dias > 90) throw new Aviso('La entrega puede tardar hasta 90 días.');
    $valores = [
        texto($d['nombre'] ?? '', 'Escribe el nombre del proveedor.'),
        opcional($d['contacto'] ?? '', 'El nombre del contacto es demasiado largo.'),
        opcional($d['telefono'] ?? '', 'Revisa el teléfono.', 30),
        $correo,
        $dias,
    ];
    try {
        if ($id) consultar('UPDATE proveedor SET nombre = ?, contacto = ?, telefono = ?, correo = ?, dias_entrega = ? WHERE id = ?', [...$valores, $id]);
        else consultar('INSERT INTO proveedor (nombre, contacto, telefono, correo, dias_entrega) VALUES (?, ?, ?, ?, ?)', $valores);
    } catch (PDOException $e) {
        throw esErrorBd($e, '23505') ? new Aviso('Ya hay un proveedor con ese nombre.') : $e;
    }
    anotar($yo, 'Proveedores', ($id ? 'Cambió los datos de ' : 'Agregó ') . $valores[0]);
}

function activarProveedor(array $yo, int $id, bool $activo): void
{
    if (!$activo && uno('SELECT 1 FROM producto WHERE proveedor_id = ? AND activo', [$id])) {
        throw new Aviso('Todavía hay productos a la venta de ese proveedor. Cámbialos o retíralos primero.');
    }
    $v = uno('UPDATE proveedor SET activo = ? WHERE id = ? RETURNING nombre', [$activo ? 'true' : 'false', $id]) ?? throw new Aviso('Ese proveedor no existe.');
    anotar($yo, 'Proveedores', ($activo ? 'Volvió a trabajar con ' : 'Dejó de trabajar con ') . $v['nombre']);
}

/**
 * Los productos de un proveedor y cuánto conviene pedir de cada uno: lo que se vende en dos semanas
 * más el mínimo, menos lo que ya hay y lo que viene en camino.
 */
function sugerirPedido(int $sucursal, int $proveedor): array
{
    return consultar(
        "SELECT p.id, p.nombre, p.categoria, p.dibujo, p.precio_compra, coalesce(i.cantidad, 0) AS cantidad, coalesce(i.minimo, 0) AS minimo,
                coalesce(e.cantidad, 0) AS en_camino, coalesce(n.vendidas, 0)::int AS vendidas,
                greatest(coalesce(n.vendidas, 0) + coalesce(i.minimo, 0) - coalesce(i.cantidad, 0) - coalesce(e.cantidad, 0), 0)::int AS sugerido
         FROM producto p
         LEFT JOIN inventario i ON i.producto_id = p.id AND i.sucursal_id = ?
         LEFT JOIN en_camino e ON e.producto_id = p.id AND e.sucursal_id = ?
         LEFT JOIN (SELECT producto_id, sum(cantidad) AS vendidas FROM venta_neta
                    WHERE sucursal_id = ? AND fecha >= current_date - 14 GROUP BY producto_id) n ON n.producto_id = p.id
         WHERE p.activo AND p.proveedor_id = ? ORDER BY p.categoria, p.nombre",
        [$sucursal, $sucursal, $sucursal, $proveedor],
    );
}

function pedir(array $yo, int $proveedor, array $lista, ?string $entrega, string $nota = ''): int
{
    $cantidades = cantidades($lista) ?: throw new Aviso('Escribe cuántas unidades quieres de algún producto.');
    if (!$entrega || $entrega < date('Y-m-d')) throw new Aviso('La entrega tiene que ser desde hoy en adelante.');
    $nota = opcional($nota, 'La nota es demasiado larga.', 200);
    return transaccion(function () use ($yo, $proveedor, $cantidades, $entrega, $nota) {
        $costos = array_column(
            consultar('SELECT id, precio_compra FROM producto WHERE activo AND proveedor_id = ? AND id IN (' . signos($cantidades) . ')', [$proveedor, ...array_keys($cantidades)]),
            'precio_compra',
            'id',
        );
        if (count($costos) !== count($cantidades)) throw new Aviso('Uno de los productos no es de ese proveedor.');
        $id = uno('INSERT INTO pedido (entrega, sucursal_id, funcionario_id, proveedor_id, nota) VALUES (?, ?, ?, ?, ?) RETURNING id',
            [$entrega, $yo['sucursal_id'], $yo['id'], $proveedor, $nota])['id'];
        foreach ($cantidades as $p => $n) {
            consultar('INSERT INTO pedido_producto (pedido_id, producto_id, cantidad, costo) VALUES (?, ?, ?, ?)', [$id, $p, $n, $costos[$p]]);
        }
        return $id;
    });
}

function pedidos(int $sucursal, string $estado, ?int $proveedor, int $pagina, int $porPagina = 30): array
{
    [$donde, $datos] = donde([
        'd.sucursal_id = ?' => $sucursal,
        'd.estado = ?' => isset(ESTADOS_PEDIDO[$estado]) ? $estado : null,
        'd.proveedor_id = ?' => $proveedor,
    ]);
    return consultar(
        "SELECT d.*, v.nombre AS proveedor, f.nombre AS pidio, l.productos, l.unidades, l.llego, l.total,
                d.estado IN ('pendiente', 'parcial') AS abierto, d.estado IN ('pendiente', 'parcial') AND d.entrega < current_date AS atrasado
         FROM pedido d JOIN proveedor v ON v.id = d.proveedor_id JOIN funcionario f ON f.id = d.funcionario_id
         JOIN (SELECT pedido_id, count(*) AS productos, sum(cantidad) AS unidades, sum(llego) AS llego, sum(cantidad * costo) AS total
               FROM pedido_linea GROUP BY 1) l ON l.pedido_id = d.id
         $donde ORDER BY d.estado NOT IN ('pendiente', 'parcial'), CASE WHEN d.estado IN ('pendiente', 'parcial') THEN d.entrega END, d.id DESC
         LIMIT ? OFFSET ?",
        [...$datos, $porPagina + 1, ($pagina - 1) * $porPagina],
    );
}

function pedido(int $id, int $sucursal): ?array
{
    $d = uno(
        "SELECT d.*, v.nombre AS proveedor, v.contacto, v.telefono, f.nombre AS pidio,
                d.estado IN ('pendiente', 'parcial') AS abierto, d.estado IN ('pendiente', 'parcial') AND d.entrega < current_date AS atrasado
         FROM pedido d JOIN proveedor v ON v.id = d.proveedor_id JOIN funcionario f ON f.id = d.funcionario_id WHERE d.id = ? AND d.sucursal_id = ?",
        [$id, $sucursal],
    );
    if (!$d) return null;
    $d['lineas'] = consultar('SELECT l.*, p.nombre FROM pedido_linea l JOIN producto p ON p.id = l.producto_id WHERE l.pedido_id = ? ORDER BY p.nombre', [$id]);
    $d['entregas'] = consultar(
        'SELECT r.id, r.fecha, f.nombre AS recibio, sum(x.cantidad)::int AS unidades, sum(x.cantidad * x.costo) AS total
         FROM recepcion r JOIN recepcion_producto x ON x.recepcion_id = r.id JOIN funcionario f ON f.id = r.funcionario_id
         WHERE r.pedido_id = ? GROUP BY r.id, f.nombre ORDER BY r.id',
        [$id],
    );
    return $d;
}

/**
 * Registra lo que llegó de un pedido, completo o en parte. Si cambió el costo, el producto queda con el nuevo.
 *
 * @param array<int|string, mixed> $lista cuántas unidades llegaron de cada producto
 * @param array<int|string, mixed> $costos costo por unidad, si cambió
 * @return list<string> productos que ahora cuestan más de lo que se cobran
 */
function recibir(array $yo, int $id, array $lista, array $costos): array
{
    $cantidades = cantidades($lista) ?: throw new Aviso('Escribe cuántas unidades llegaron.');
    return transaccion(function () use ($yo, $id, $cantidades, $costos) {
        $d = uno('SELECT estado FROM pedido WHERE id = ? AND sucursal_id = ? FOR UPDATE', [$id, $yo['sucursal_id']]) ?? throw new Aviso('No existe ese pedido en esta sucursal.');
        if (!in_array($d['estado'], ['pendiente', 'parcial'], true)) throw new Aviso('Ese pedido ya estaba cerrado.');
        $lineas = array_column(consultar('SELECT * FROM pedido_linea WHERE pedido_id = ?', [$id]), null, 'producto_id');
        $r = uno('INSERT INTO recepcion (pedido_id, funcionario_id) VALUES (?, ?) RETURNING id', [$id, $yo['id']])['id'];
        $caros = [];
        foreach ($cantidades as $p => $n) {
            $l = $lineas[$p] ?? throw new Aviso('Uno de los productos no está en ese pedido.');
            if ($n > $l['falta']) throw new Aviso('Llegaron más unidades de las que faltaban. Haz un pedido nuevo por la diferencia.');
            $costo = is_string($costos[$p] ?? null) && trim($costos[$p]) !== '' ? decimal(centavos($costos[$p])) : $l['costo'];
            consultar('INSERT INTO recepcion_producto (recepcion_id, producto_id, cantidad, costo) VALUES (?, ?, ?, ?)', [$r, $p, $n, $costo]);
            $antes = uno('SELECT nombre, precio_compra, precio_venta FROM producto WHERE id = ? FOR UPDATE', [$p]);
            if ($antes['precio_compra'] !== $costo) {
                consultar('UPDATE producto SET precio_compra = ? WHERE id = ?', [$costo, $p]);
                anotar($yo, 'Costos', "{$antes['nombre']}: de " . bs($antes['precio_compra']) . ' a ' . bs($costo) . " (pedido $id)");
            }
            if ((float) $costo >= (float) $antes['precio_venta']) $caros[] = $antes['nombre'];
        }
        $falta = uno('SELECT sum(falta) AS n FROM pedido_linea WHERE pedido_id = ?', [$id])['n'];
        consultar('UPDATE pedido SET estado = ? WHERE id = ?', [$falta > 0 ? 'parcial' : 'recibido', $id]);
        return $caros;
    });
}

/** Cierra un pedido que no va a llegar completo: cancelado si no llegó nada, recibido si llegó una parte. */
function cerrarPedido(array $yo, int $id): string
{
    $d = uno(
        "UPDATE pedido SET estado = CASE estado WHEN 'pendiente' THEN 'cancelado' ELSE 'recibido' END
         WHERE id = ? AND sucursal_id = ? AND estado IN ('pendiente', 'parcial') RETURNING estado",
        [$id, $yo['sucursal_id']],
    );
    return $d['estado'] ?? throw new Aviso('Ese pedido ya estaba cerrado.');
}
