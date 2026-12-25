<?php
declare(strict_types=1);

const PAGOS = ['efectivo' => 'Efectivo', 'tarjeta' => 'Tarjeta', 'qr' => 'QR'];
const ROLES = ['administrador' => 'Administración', 'cajero' => 'Caja', 'operativo' => 'Almacén'];

function catalogo(int $sucursal): array
{
    return consultar(
        'SELECT p.*, v.nombre AS proveedor, coalesce(i.cantidad, 0) AS cantidad, coalesce(i.minimo, 0) AS minimo
         FROM producto p JOIN proveedor v ON v.id = p.proveedor_id
         LEFT JOIN inventario i ON i.producto_id = p.id AND i.sucursal_id = ?
         WHERE p.activo ORDER BY p.categoria, p.nombre',
        [$sucursal],
    );
}

/**
 * Registra una venta y devuelve su número. Los precios salen de la base de datos, nunca del navegador.
 *
 * @param array<int|string, mixed> $lista cantidad por producto
 */
function vender(array $funcionario, array $lista, string $pago, string $recibido, string $ci = '', string $nombre = ''): int
{
    if (!$lista) throw new Aviso('Agrega al menos un producto.');
    if (!isset(PAGOS[$pago])) throw new Aviso('Elige cómo paga.');
    $cantidades = [];
    foreach ($lista as $id => $n) {
        $cantidades[entero($id, 1, 'Ese producto no existe.')] = entero($n, 1, 'Revisa las cantidades.');
    }
    ksort($cantidades); // Mismo orden de bloqueo en todas las cajas.
    $ci = trim($ci);
    if ($ci !== '' && !preg_match('/^[0-9A-Za-z-]{4,15}$/', $ci)) throw new Aviso('Revisa el CI o NIT.');

    try {
        return transaccion(function () use ($funcionario, $cantidades, $pago, $recibido, $ci, $nombre) {
            $marcas = implode(',', array_fill(0, count($cantidades), '?'));
            $precios = array_column(
                consultar("SELECT id, precio_venta FROM producto WHERE activo AND id IN ($marcas)", array_keys($cantidades)),
                'precio_venta',
                'id',
            );
            if (count($precios) !== count($cantidades)) throw new Aviso('Uno de los productos ya no se vende.');
            $total = 0;
            foreach ($cantidades as $id => $n) $total += centavos($precios[$id]) * $n;
            $pagado = $pago === 'efectivo' && trim($recibido) !== '' ? centavos($recibido) : $total;
            if ($pagado < $total) throw new Aviso('Faltan ' . bs(decimal($total - $pagado)) . ' para completar el pago.');

            if ($ci !== '') {
                consultar('INSERT INTO cliente VALUES (?, ?) ON CONFLICT (ci) DO UPDATE SET nombre = EXCLUDED.nombre',
                    [$ci, texto($nombre, 'Escribe el nombre del cliente.')]);
            }
            $venta = uno(
                'INSERT INTO venta (sucursal_id, funcionario_id, cliente_ci, pago, total, recibido) VALUES (?, ?, ?, ?, ?, ?) RETURNING id',
                [$funcionario['sucursal_id'], $funcionario['id'], $ci ?: null, $pago, decimal($total), decimal($pagado)],
            )['id'];
            foreach ($cantidades as $id => $n) {
                consultar('INSERT INTO venta_producto VALUES (?, ?, ?, ?)', [$venta, $id, $n, $precios[$id]]);
            }
            return $venta;
        });
    } catch (PDOException $e) {
        if (esErrorBd($e, '23514') && str_contains($e->getMessage(), 'inventario')) {
            throw new Aviso('No alcanza el stock de uno de los productos. Revisa la lista.');
        }
        throw $e;
    }
}

function venta(int $id, array $funcionario): ?array
{
    $v = uno(
        'SELECT v.*, f.nombre AS cajero, s.zona, c.nombre AS cliente FROM venta v
         JOIN funcionario f ON f.id = v.funcionario_id JOIN sucursal s ON s.id = v.sucursal_id
         LEFT JOIN cliente c ON c.ci = v.cliente_ci WHERE v.id = ? AND v.sucursal_id = ?',
        [$id, $funcionario['sucursal_id']],
    );
    if ($v) {
        $v['lineas'] = consultar('SELECT p.nombre, d.cantidad, d.precio, d.cantidad * d.precio AS importe
            FROM venta_producto d JOIN producto p ON p.id = d.producto_id WHERE d.venta_id = ? ORDER BY p.nombre', [$id]);
    }
    return $v;
}

function ventasDelDia(int $sucursal, string $dia): array
{
    return consultar(
        "SELECT v.*, f.nombre AS cajero, (SELECT sum(cantidad) FROM venta_producto WHERE venta_id = v.id) AS unidades
         FROM venta v JOIN funcionario f ON f.id = v.funcionario_id
         WHERE v.sucursal_id = ? AND v.fecha >= ?::date AND v.fecha < ?::date + 1 ORDER BY v.fecha DESC",
        [$sucursal, $dia, $dia],
    );
}

function anular(int $id, int $sucursal): void
{
    if (!consultar('UPDATE venta SET anulada = true WHERE id = ? AND sucursal_id = ? AND NOT anulada RETURNING id', [$id, $sucursal])) {
        throw new Aviso('Esa venta ya estaba anulada.');
    }
}

function contar(int $sucursal, int $producto, int $cantidad, int $minimo): void
{
    consultar(
        'INSERT INTO inventario VALUES (?, ?, ?, ?)
         ON CONFLICT (sucursal_id, producto_id) DO UPDATE SET cantidad = EXCLUDED.cantidad, minimo = EXCLUDED.minimo',
        [$sucursal, $producto, $cantidad, $minimo],
    );
}

function pedir(array $funcionario, int $producto, int $cantidad, ?string $entrega): void
{
    if (!$entrega || $entrega < date('Y-m-d')) throw new Aviso('La entrega tiene que ser desde hoy en adelante.');
    consultar('INSERT INTO pedido (entrega, sucursal_id, funcionario_id, producto_id, cantidad) VALUES (?, ?, ?, ?, ?)',
        [$entrega, $funcionario['sucursal_id'], $funcionario['id'], $producto, $cantidad]);
}

function cerrarPedido(int $id, int $sucursal, string $estado): void
{
    if (!in_array($estado, ['entregado', 'cancelado'], true)) throw new Aviso('Ese estado no existe.');
    if (!consultar("UPDATE pedido SET estado = ? WHERE id = ? AND sucursal_id = ? AND estado = 'pendiente' RETURNING id", [$estado, $id, $sucursal])) {
        throw new Aviso('Ese pedido ya estaba cerrado.');
    }
}

function pedidos(int $sucursal): array
{
    return consultar(
        "SELECT d.*, p.nombre AS producto, v.nombre AS proveedor, f.nombre AS pidio FROM pedido d
         JOIN producto p ON p.id = d.producto_id JOIN proveedor v ON v.id = p.proveedor_id
         JOIN funcionario f ON f.id = d.funcionario_id
         WHERE d.sucursal_id = ? ORDER BY d.estado <> 'pendiente', d.entrega DESC, d.id DESC LIMIT 60",
        [$sucursal],
    );
}

function guardarProducto(array $d): void
{
    $valores = [
        texto($d['nombre'] ?? '', 'Escribe el nombre del producto.'),
        texto($d['categoria'] ?? '', 'Escribe la categoría.', 40),
        decimal(centavos($d['precio_compra'] ?? '')),
        decimal(centavos($d['precio_venta'] ?? '')),
        entero($d['proveedor'] ?? '', 1, 'Elige un proveedor.'),
    ];
    if ((float) $valores[3] <= 0) throw new Aviso('El precio de venta tiene que ser mayor que cero.');
    try {
        if (($d['id'] ?? '') === '') {
            consultar('INSERT INTO producto (nombre, categoria, precio_compra, precio_venta, proveedor_id) VALUES (?, ?, ?, ?, ?)', $valores);
        } else {
            consultar('UPDATE producto SET nombre = ?, categoria = ?, precio_compra = ?, precio_venta = ?, proveedor_id = ? WHERE id = ?',
                [...$valores, entero($d['id'], 1, 'Ese producto no existe.')]);
        }
    } catch (PDOException $e) {
        throw esErrorBd($e, '23505') ? new Aviso('Ya hay un producto con ese nombre.') : $e;
    }
}

function agregarFuncionario(array $d): void
{
    $clave = is_string($d['clave'] ?? null) ? $d['clave'] : '';
    if (mb_strlen($clave) < 8) throw new Aviso('La clave necesita al menos 8 caracteres.');
    if (strlen($clave) > 72) throw new Aviso('La clave es demasiado larga.');
    if (!isset(ROLES[$d['rol'] ?? ''])) throw new Aviso('Elige un puesto.');
    if (!preg_match('/^[a-z0-9._-]{3,30}$/', $d['usuario'] ?? '')) throw new Aviso('El usuario va en minúsculas, sin espacios y con 3 letras o más.');
    try {
        consultar('INSERT INTO funcionario (usuario, nombre, rol, clave, sucursal_id) VALUES (?, ?, ?, ?, ?)', [
            $d['usuario'], texto($d['nombre'] ?? '', 'Escribe el nombre.'), $d['rol'],
            password_hash($clave, PASSWORD_BCRYPT, ['cost' => 10]), entero($d['sucursal'] ?? '', 1, 'Elige una sucursal.'),
        ]);
    } catch (PDOException $e) {
        throw esErrorBd($e, '23505') ? new Aviso('Ese usuario ya existe.') : $e;
    }
}

function activarFuncionario(int $id, bool $activo, int $quien): void
{
    if ($id === $quien) throw new Aviso('No puedes desactivar tu propia cuenta.');
    consultar('UPDATE funcionario SET activo = ? WHERE id = ?', [$activo ? 'true' : 'false', $id]);
}

function entrar(string $usuario, string $clave): ?array
{
    $f = uno('SELECT * FROM funcionario WHERE usuario = ? AND activo', [$usuario]);
    // Se compara siempre, para que un usuario inexistente tarde lo mismo.
    $guardada = $f['clave'] ?? '$2y$10$ks3QOHo0Lxa0SJo/x./j6uoO0qFXaF6lV7GrExpiZT9SHya2ph3A.';
    return password_verify($clave, $guardada) && $f ? $f : null;
}

function resumen(int $sucursal): array
{
    return [
        'dias' => consultar(
            "SELECT d::date AS dia, coalesce(sum(v.total), 0) AS total, count(v.id) AS ventas
             FROM generate_series(current_date - 13, current_date, interval '1 day') d
             LEFT JOIN venta v ON v.sucursal_id = ? AND NOT v.anulada AND v.fecha >= d AND v.fecha < d + interval '1 day'
             GROUP BY d ORDER BY d",
            [$sucursal],
        ),
        'masVendidos' => consultar(
            'SELECT p.nombre, sum(d.cantidad) AS unidades, sum(d.cantidad * d.precio) AS total
             FROM venta_producto d JOIN venta v ON v.id = d.venta_id JOIN producto p ON p.id = d.producto_id
             WHERE v.sucursal_id = ? AND NOT v.anulada AND v.fecha >= current_date - 13
             GROUP BY p.nombre ORDER BY total DESC LIMIT 6',
            [$sucursal],
        ),
    ];
}
