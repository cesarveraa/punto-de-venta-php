<?php
prueba('la venta cobra el precio guardado y descuenta el stock', function () {
    $yo = conCaja('caja');
    poner(1, 50);
    poner(5, 50);
    $v = venta(vender($yo, [1 => '2', 5 => '10'], 'efectivo', '50'), 1);
    igual(['20.00', '50.00', 2], [$v['total'], $v['recibido'], count($v['lineas'])]);
    igual([48, 40], [stock(1), stock(5)]);
});
prueba('solo mueve el stock de su sucursal', function () {
    $yo = conCaja('caja');
    $otra = stock(1, 2);
    $v = vender($yo, [1 => 1], 'qr', '');
    igual($otra, stock(1, 2));
    igual(null, venta($v, 2));
});
prueba('sin stock no queda media venta', function () {
    $yo = conCaja('caja');
    poner(2, 3);
    $antes = [uno('SELECT count(*) AS n FROM venta')['n'], stock(1), uno('SELECT count(*) AS n FROM movimiento')['n']];
    avisa('stock', fn() => vender($yo, [1 => 1, 2 => 4], 'tarjeta', ''));
    igual($antes, [uno('SELECT count(*) AS n FROM venta')['n'], stock(1), uno('SELECT count(*) AS n FROM movimiento')['n']]);
});
prueba('rechaza pagos y listas que no cierran', function () {
    $yo = conCaja('caja');
    avisa('Faltan 1,00', fn() => vender($yo, [1 => 1], 'efectivo', '6'));
    avisa('al menos', fn() => vender($yo, [], 'efectivo', ''));
    avisa('cantidades', fn() => vender($yo, [1 => -3], 'efectivo', ''));
    avisa('no se vende', fn() => vender($yo, [99999 => 1], 'efectivo', ''));
    avisa('cómo paga', fn() => vender($yo, [1 => 1], 'cheque', ''));
    avisa('CI', fn() => vender($yo, [1 => 1], 'qr', '', "1' OR 1=1", 'X'));
});
prueba('doce cajas a la vez no venden lo mismo dos veces', function () {
    conCaja('caja');
    poner(3, 5);
    igual(5, aLaVez(12, '$yo = persona("caja"); try { vender($yo, [3 => 1], "qr", ""); echo 1; } catch (Aviso) { echo 0; }'));
    igual(0, stock(3));
    poner(3, 40);
});
prueba('dos ventas con los mismos productos en otro orden no se traban', function () {
    conCaja('caja');
    foreach ([1, 5, 9, 15] as $p) poner($p, 200);
    igual(16, aLaVez(8, '$yo = persona("caja"); $n = 0; foreach ([[1 => 1, 15 => 1, 5 => 1, 9 => 1], [9 => 1, 5 => 1, 15 => 1, 1 => 1]] as $l) $n += vender($yo, $l, "qr", "") > 0 ? 1 : 0; echo $n;'));
});
prueba('anular devuelve el stock una sola vez y pide un motivo', function () {
    $yo = conCaja('caja');
    $admin = persona('admin');
    $antes = stock(1);
    $id = vender($yo, [1 => 3], 'efectivo', '');
    igual('121.00', enCaja($yo));
    avisa('por qué', fn() => anular($admin, $id, ' '));
    avisa('No existe', fn() => anular(['sucursal_id' => 2] + $admin, $id, 'Prueba'));
    anular($admin, $id, 'Se registró dos veces');
    avisa('ya estaba', fn() => anular($admin, $id, 'Otra vez'));
    igual([$antes, '100.00'], [stock(1), enCaja($yo)]);
    avisa('anulada', fn() => devolver($yo, $id, [1 => 1], [], 'Prueba'));
});
prueba('con la caja cerrada se devuelve, no se anula', function () {
    $yo = conCaja('caja');
    $id = vender($yo, [1 => 1], 'efectivo', '');
    cerrarTurno($yo, [], '');
    avisa('ya se cerró', fn() => anular(persona('admin'), $id, 'Tarde'));
    avisa('Abre tu caja', fn() => devolver($yo, $id, [1 => 1], [], 'Prueba'));
    conCaja('caja');
    devolver($yo, $id, [1 => 1], [], 'Vencido');
    igual('93.00', enCaja($yo));
});
prueba('una devolución no pasa de lo vendido, y lo dañado no vuelve al estante', function () {
    $yo = conCaja('caja', '200');
    $id = vender($yo, [1 => 4, 5 => 10], 'efectivo', '');
    $antes = [stock(1), stock(5)];
    devolver($yo, $id, [1 => 1, 5 => 4], [1 => '1'], 'Producto en mal estado');
    igual([$antes[0], $antes[1] + 4], [stock(1), stock(5)]);
    avisa('solo se pueden devolver 3', fn() => devolver($yo, $id, [1 => 4], [], 'Prueba'));
    avisa('no está en esa venta', fn() => devolver($yo, $id, [2 => 1], [], 'Prueba'));
    avisa('cuántas', fn() => devolver($yo, $id, [1 => 0], [], 'Prueba'));
    devolver($yo, $id, [1 => 3], [], 'Cambió de idea');
    $v = venta($id, 1);
    igual([4, 4, 2], [array_column($v['lineas'], 'devueltas', 'producto_id')[1], array_column($v['lineas'], 'devueltas', 'producto_id')[5], count($v['devoluciones'])]);
    avisa('no se puede anular', fn() => anular(persona('admin'), $id, 'Prueba'));
});
prueba('después de una semana, la devolución la registra administración', function () {
    $yo = conCaja('caja', '300');
    $vieja = uno("SELECT v.id, d.producto_id AS p FROM venta v JOIN venta_producto d ON d.venta_id = v.id
        WHERE v.sucursal_id = 1 AND NOT v.anulada AND v.fecha < now() - interval '9 days' AND NOT EXISTS (SELECT 1 FROM devolucion WHERE venta_id = v.id) LIMIT 1");
    avisa('Pasaron más de 7', fn() => devolver($yo, $vieja['id'], [$vieja['p'] => 1], [], 'Tarde'));
    devolver(conCaja('admin', '300'), $vieja['id'], [$vieja['p'] => 1], [], 'Tarde');
});
prueba('sin efectivo en la caja no se promete una devolución', function () {
    $yo = conCaja('caja', '500');
    $id = vender($yo, [1 => 2], 'efectivo', '');
    conCaja('caja', '5');
    avisa('No hay 14,00', fn() => devolver($yo, $id, [1 => 2], [], 'Prueba'));
});
prueba('las ventas se buscan por ticket, cliente, producto, persona y pago', function () {
    $yo = conCaja('caja');
    $ci = 'P' . random_int(100000, 999999);
    $id = vender($yo, [19 => 1, 5 => 2], 'tarjeta', '', $ci, 'Clienta de prueba');
    $hoy = ['desde' => date('Y-m-d'), 'hasta' => date('Y-m-d')];
    $ids = fn(array $f, int $s = 1) => array_column(buscarVentas($s, $f + $hoy, 1)['filas'], 'id');
    foreach ([(string) $id, $ci, 'clienta de', 'quinua real'] as $b) igual(true, in_array($id, $ids(['buscar' => $b]), true));
    igual([], $ids(['buscar' => $ci], 2));
    igual([], $ids(['buscar' => $ci, 'pago' => 'qr']));
    igual([$id], $ids(['buscar' => $ci, 'cajero' => $yo['id']]));
    igual([], $ids(['buscar' => $ci, 'cajero' => persona('tarde')['id']]));
    igual([], $ids(['buscar' => $ci, 'estado' => 'anuladas']));
    igual([], buscarVentas(1, ['buscar' => $ci, 'desde' => '2020-01-01', 'hasta' => '2020-12-31'], 1)['filas']);
    igual(['16.20', 1], [buscarVentas(1, ['buscar' => $ci] + $hoy, 1)['suma']['total'], buscarVentas(1, ['buscar' => $ci] + $hoy, 1)['suma']['ventas']]);
});
