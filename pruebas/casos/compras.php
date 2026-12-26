<?php
prueba('un pedido llega en partes y entra al inventario una sola vez', function () {
    $yo = persona('almacen');
    poner(16, 10);
    poner(18, 10);
    $id = pedir($yo, 4, [16 => '24', 18 => '12', 24 => '', 21 => '0'], date('Y-m-d'), 'Prueba');
    igual([2, 24], [count(pedido($id, 1)['lineas']), ficha(1, 16)['en_camino'] - (int) (uno("SELECT coalesce(sum(l.falta), 0) AS n FROM pedido p JOIN pedido_linea l ON l.pedido_id = p.id
        WHERE p.sucursal_id = 1 AND l.producto_id = 16 AND p.estado IN ('pendiente', 'parcial') AND p.id <> ?", [$id])['n'])]);
    recibir($yo, $id, [16 => '20'], []);
    igual([30, 10, 'parcial'], [stock(16), stock(18), pedido($id, 1)['estado']]);
    avisa('más unidades', fn() => recibir($yo, $id, [16 => 5], []));
    avisa('no está en ese pedido', fn() => recibir($yo, $id, [1 => 1], []));
    avisa('cuántas', fn() => recibir($yo, $id, [16 => ''], []));
    recibir($yo, $id, [16 => 4, 18 => 12], []);
    igual([34, 22, 'recibido', 2], [stock(16), stock(18), pedido($id, 1)['estado'], count(pedido($id, 1)['entregas'])]);
    avisa('cerrado', fn() => recibir($yo, $id, [16 => 1], []));
    avisa('cerrado', fn() => cerrarPedido($yo, $id));
});
prueba('dos personas no reciben la misma entrega dos veces', function () {
    poner(16, 0);
    $id = pedir(persona('almacen'), 4, [16 => 10], date('Y-m-d'));
    igual(1, aLaVez(6, "try { recibir(persona('almacen'), $id, [16 => 10], []); echo 1; } catch (Aviso) { echo 0; }"));
    igual(10, stock(16));
    poner(16, 60);
});
prueba('si llega más caro, cambia el costo, queda anotado y avisa cuando ya no deja ganancia', function () {
    $yo = persona('almacen');
    $antes = uno('SELECT precio_compra, precio_venta FROM producto WHERE id = 23');
    $id = pedir($yo, 4, [23 => 2], date('Y-m-d'));
    igual([], recibir($yo, $id, [23 => 1], [23 => '5,40']));
    igual('5.40', uno('SELECT precio_compra FROM producto WHERE id = 23')['precio_compra']);
    igual(['Mate de coca 25 u.'], recibir($yo, $id, [23 => 1], [23 => $antes['precio_venta']]));
    igual(true, str_contains(bitacora($yo['id'], 'Costos', 1)[1]['detalle'], "de 5,00\u{A0}Bs a 5,40\u{A0}Bs"));
    consultar('UPDATE producto SET precio_compra = ? WHERE id = 23', [$antes['precio_compra']]);
});
prueba('cerrar un pedido lo cancela si no llegó nada, o lo deja con lo que llegó', function () {
    $yo = persona('almacen');
    $a = pedir($yo, 4, [16 => 5], date('Y-m-d'));
    igual('cancelado', cerrarPedido($yo, $a));
    $b = pedir($yo, 4, [16 => 5], date('Y-m-d'));
    recibir($yo, $b, [16 => 2], []);
    igual('recibido', cerrarPedido($yo, $b));
    igual(3, pedido($b, 1)['lineas'][0]['falta']);
    igual(null, pedido($b, 2));
});
prueba('no se pide lo que no corresponde', function () {
    $yo = persona('almacen');
    avisa('no es de ese proveedor', fn() => pedir($yo, 4, [1 => 5], date('Y-m-d')));
    avisa('desde hoy', fn() => pedir($yo, 4, [16 => 5], '2020-01-01'));
    avisa('desde hoy', fn() => pedir($yo, 4, [16 => 5], fecha('2027-02-31')));
    avisa('algún producto', fn() => pedir($yo, 4, [16 => 0], date('Y-m-d')));
});
prueba('la cantidad sugerida cubre dos semanas sin contar lo que ya viene', function () {
    $yo = conCaja('caja');
    ponerMinimo(persona('almacen'), 32, 10);
    poner(32, 3);
    $linea = fn() => array_column(sugerirPedido(1, 5), null, 'id')[32];
    $p = $linea();
    igual($p['vendidas'] + 10 - 3 - $p['en_camino'], $p['sugerido']);
    $pedido = pedir(persona('almacen'), 5, [32 => 5], date('Y-m-d'));
    igual($p['sugerido'] - 5, $linea()['sugerido']);
    cerrarPedido(persona('almacen'), $pedido);
    poner(32, 500);
    igual(0, $linea()['sugerido']);
});
prueba('un proveedor con productos a la venta no se da de baja', function () {
    $yo = persona('admin');
    $n = 'Proveedor ' . bin2hex(random_bytes(3));
    guardarProveedor($yo, ['nombre' => $n, 'dias_entrega' => '3', 'correo' => 'a@b.example']);
    avisa('ese nombre', fn() => guardarProveedor($yo, ['nombre' => $n, 'dias_entrega' => '3']));
    avisa('correo', fn() => guardarProveedor($yo, ['nombre' => 'X', 'dias_entrega' => '3', 'correo' => 'a@b']));
    avisa('90 días', fn() => guardarProveedor($yo, ['nombre' => 'X', 'dias_entrega' => '91']));
    $id = uno('SELECT id FROM proveedor WHERE nombre = ?', [$n])['id'];
    activarProveedor($yo, $id, false);
    igual(false, in_array($id, array_column(proveedores(), 'id'), true));
    avisa('a la venta', fn() => activarProveedor($yo, 1, false));
});
