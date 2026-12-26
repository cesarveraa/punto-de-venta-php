<?php
declare(strict_types=1);

const PAGOS = ['efectivo' => 'Efectivo', 'tarjeta' => 'Tarjeta', 'qr' => 'QR'];
const DIAS_DEVOLUCION = 7; // Después de esto, solo administración puede recibir una devolución.

/**
 * Registra una venta y devuelve su número. Los precios salen de la base de datos, nunca del navegador.
 *
 * @param array<int|string, mixed> $lista cantidad por producto
 */
function vender(array $yo, array $lista, string $pago, string $recibido, string $ci = '', string $nombre = ''): int
{
    if (!$lista) throw new Aviso('Agrega al menos un producto.');
    if (!isset(PAGOS[$pago])) throw new Aviso('Elige cómo paga.');
    $cantidades = [];
    foreach ($lista as $id => $n) {
        $cantidades[entero($id, 1, 'Ese producto no existe.')] = entero($n, 1, 'Revisa las cantidades.');
    }
    ksort($cantidades); // Mismo orden de bloqueo en todas las cajas.
    $ci = trim($ci);

    try {
        return transaccion(function () use ($yo, $cantidades, $pago, $recibido, $ci, $nombre) {
            $turno = turnoAbierto($yo, bloquear: true) ?? throw new Aviso('Abre tu caja antes de vender.');
            $productos = array_column(
                consultar('SELECT id, precio_venta, precio_compra FROM producto WHERE activo AND id IN (' . signos($cantidades) . ')', array_keys($cantidades)),
                null,
                'id',
            );
            if (count($productos) !== count($cantidades)) throw new Aviso('Uno de los productos ya no se vende.');
            $total = 0;
            foreach ($cantidades as $id => $n) $total += centavos($productos[$id]['precio_venta']) * $n;
            $pagado = $pago === 'efectivo' && trim($recibido) !== '' ? centavos($recibido) : $total;
            if ($pagado < $total) throw new Aviso('Faltan ' . bs(decimal($total - $pagado)) . ' para completar el pago.');

            if ($ci !== '') guardarCliente(['ci' => $ci, 'nombre' => $nombre], soloNombre: true);
            $venta = uno(
                'INSERT INTO venta (sucursal_id, funcionario_id, turno_id, cliente_ci, pago, total, recibido) VALUES (?, ?, ?, ?, ?, ?, ?) RETURNING id',
                [$yo['sucursal_id'], $yo['id'], $turno['id'], $ci ?: null, $pago, decimal($total), decimal($pagado)],
            )['id'];
            foreach ($cantidades as $id => $n) {
                consultar('INSERT INTO venta_producto (venta_id, producto_id, cantidad, precio, costo) VALUES (?, ?, ?, ?, ?)',
                    [$venta, $id, $n, $productos[$id]['precio_venta'], $productos[$id]['precio_compra']]);
            }
            return $venta;
        });
    } catch (PDOException $e) {
        throw faltaStock($e) ? new Aviso('No alcanza el stock de uno de los productos. Revisa la lista.') : $e;
    }
}

function venta(int $id, int $sucursal): ?array
{
    $v = uno(
        'SELECT v.*, f.nombre AS cajero, s.zona, s.direccion, s.telefono, c.nombre AS cliente, a.nombre AS anulo, t.cerrado IS NULL AS caja_abierta
         FROM venta v JOIN funcionario f ON f.id = v.funcionario_id JOIN sucursal s ON s.id = v.sucursal_id JOIN turno t ON t.id = v.turno_id
         LEFT JOIN cliente c ON c.ci = v.cliente_ci LEFT JOIN funcionario a ON a.id = v.anulada_por
         WHERE v.id = ? AND v.sucursal_id = ?',
        [$id, $sucursal],
    );
    if (!$v) return null;
    $v['lineas'] = consultar(
        'SELECT d.producto_id, p.nombre, d.cantidad, d.precio, d.cantidad * d.precio AS importe,
                coalesce((SELECT sum(x.cantidad) FROM devolucion r JOIN devolucion_producto x ON x.devolucion_id = r.id
                          WHERE r.venta_id = d.venta_id AND x.producto_id = d.producto_id), 0)::int AS devueltas
         FROM venta_producto d JOIN producto p ON p.id = d.producto_id WHERE d.venta_id = ? ORDER BY p.nombre',
        [$id],
    );
    $v['devoluciones'] = consultar(
        'SELECT r.*, f.nombre AS recibio FROM devolucion r JOIN funcionario f ON f.id = r.funcionario_id WHERE r.venta_id = ? ORDER BY r.id',
        [$id],
    );
    return $v;
}

/**
 * Busca ventas. Devuelve la página pedida y la suma de todas las que coinciden.
 *
 * @param array{desde: ?string, hasta: ?string, cajero?: ?int, pago?: ?string, buscar?: string, estado?: string} $f
 */
function buscarVentas(int $sucursal, array $f, int $pagina, ?int $porPagina = 50): array
{
    $buscar = trim($f['buscar'] ?? '');
    $parte = parecido($buscar);
    [$donde, $datos] = donde([
        'v.sucursal_id = ?' => $sucursal,
        'v.fecha >= ?::date' => $f['desde'],
        'v.fecha < ?::date + 1' => $f['hasta'],
        'v.funcionario_id = ?' => $f['cajero'] ?? null,
        'v.pago = ?' => isset(PAGOS[$f['pago'] ?? '']) ? $f['pago'] : null,
        'v.anulada = ?' => ['anuladas' => 'true', 'vigentes' => 'false'][$f['estado'] ?? ''] ?? null,
        '(v.id::text = ? OR v.cliente_ci = ? OR c.nombre ILIKE ? OR EXISTS (SELECT 1 FROM venta_producto d JOIN producto p ON p.id = d.producto_id
          WHERE d.venta_id = v.id AND (p.nombre ILIKE ? OR p.codigo = ?)))' => $parte ? [$buscar, $buscar, $parte, $parte, $buscar] : null,
    ]);
    $de = "FROM venta v JOIN funcionario f ON f.id = v.funcionario_id LEFT JOIN cliente c ON c.ci = v.cliente_ci $donde";
    $suma = uno("SELECT count(*) FILTER (WHERE NOT v.anulada) AS ventas, count(*) FILTER (WHERE v.anulada) AS anuladas,
                        coalesce(sum(v.total) FILTER (WHERE NOT v.anulada), 0) AS total $de", $datos);
    $filas = consultar(
        "SELECT v.id, v.fecha, v.pago, v.total, v.anulada, f.nombre AS cajero, c.nombre AS cliente, v.cliente_ci,
                (SELECT sum(cantidad) FROM venta_producto WHERE venta_id = v.id) AS unidades,
                (SELECT coalesce(sum(total), 0) FROM devolucion WHERE venta_id = v.id) AS devuelto
         $de ORDER BY v.id DESC" . ($porPagina ? ' LIMIT ? OFFSET ?' : ''),
        $porPagina ? [...$datos, $porPagina + 1, ($pagina - 1) * $porPagina] : $datos,
    );
    return ['suma' => $suma, 'filas' => $filas];
}

/** Deshace una venta completa mientras su caja siga abierta. Después corresponde una devolución. */
function anular(array $yo, int $id, string $motivo): void
{
    $motivo = texto($motivo, 'Escribe por qué se anula.', 120);
    transaccion(function () use ($yo, $id, $motivo) {
        // Se bloquea el turno para que no se cierre a la mitad.
        $v = uno('SELECT v.anulada, t.cerrado FROM venta v JOIN turno t ON t.id = v.turno_id WHERE v.id = ? AND v.sucursal_id = ? FOR UPDATE', [$id, $yo['sucursal_id']])
            ?? throw new Aviso('No existe esa venta en esta sucursal.');
        if ($v['anulada']) throw new Aviso('Esa venta ya estaba anulada.');
        if ($v['cerrado']) throw new Aviso('La caja de esa venta ya se cerró. Registra una devolución.');
        if (uno('SELECT 1 FROM devolucion WHERE venta_id = ?', [$id])) throw new Aviso('Esa venta ya tiene una devolución, así que no se puede anular.');
        consultar('UPDATE venta SET anulada = true, anulada_por = ?, anulada_motivo = ?, anulada_fecha = now() WHERE id = ?', [$yo['id'], $motivo, $id]);
        anotar($yo, 'Ventas', "Anuló el ticket $id: $motivo");
    });
}

/**
 * Recibe de vuelta parte de una venta. El dinero sale de la caja de quien la registra.
 *
 * @param array<int|string, mixed> $lista cuántas unidades vuelven de cada producto
 * @param array<int|string, mixed> $danados productos que no regresan al estante
 */
function devolver(array $yo, int $id, array $lista, array $danados, string $motivo): int
{
    $cantidades = cantidades($lista) ?: throw new Aviso('Escribe cuántas unidades devuelve.');
    $motivo = texto($motivo, 'Escribe el motivo de la devolución.', 120);
    return transaccion(function () use ($yo, $id, $cantidades, $danados, $motivo) {
        $turno = turnoAbierto($yo, bloquear: true) ?? throw new Aviso('Abre tu caja antes de registrar una devolución.');
        uno('SELECT id FROM venta WHERE id = ? AND sucursal_id = ? FOR UPDATE', [$id, $yo['sucursal_id']]) ?? throw new Aviso('No existe esa venta en esta sucursal.');
        $v = venta($id, $yo['sucursal_id']);
        if ($v['anulada']) throw new Aviso('Esa venta está anulada.');
        if ($yo['rol'] !== 'administrador' && strtotime($v['fecha']) < strtotime('-' . DIAS_DEVOLUCION . ' days')) {
            throw new Aviso('Pasaron más de ' . DIAS_DEVOLUCION . ' días. Lo tiene que registrar administración.');
        }
        $lineas = array_column($v['lineas'], null, 'producto_id');
        $total = 0;
        foreach ($cantidades as $p => $n) {
            $l = $lineas[$p] ?? throw new Aviso('Uno de los productos no está en esa venta.');
            if ($n > $l['cantidad'] - $l['devueltas']) throw new Aviso("De {$l['nombre']} solo se pueden devolver " . ($l['cantidad'] - $l['devueltas']) . '.');
            $total += centavos($l['precio']) * $n;
        }
        if ($v['pago'] === 'efectivo' && !uno('SELECT 1 FROM turno_cuenta WHERE turno_id = ? AND en_caja >= ?', [$turno['id'], decimal($total)])) {
            throw new Aviso('No hay ' . bs(decimal($total)) . ' en tu caja para devolver.');
        }
        $r = uno('INSERT INTO devolucion (venta_id, turno_id, funcionario_id, motivo, total) VALUES (?, ?, ?, ?, ?) RETURNING id',
            [$id, $turno['id'], $yo['id'], $motivo, decimal($total)])['id'];
        foreach ($cantidades as $p => $n) {
            consultar('INSERT INTO devolucion_producto (devolucion_id, producto_id, cantidad, vuelve) VALUES (?, ?, ?, ?)',
                [$r, $p, $n, isset($danados[$p]) ? 'false' : 'true']);
        }
        return $r;
    });
}
