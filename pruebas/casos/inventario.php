<?php
prueba('corregir el stock anota la diferencia y el motivo', function () {
    $yo = persona('almacen');
    poner(4, 20);
    igual(-3, ajustar($yo, 4, 17, 'Vencido'));
    $m = kardex(1, 4)[0];
    igual(['ajuste', -3, 17, 'Vencido', $yo['nombre']], [$m['tipo'], $m['cantidad'], $m['saldo'], $m['motivo'], $m['quien']]);
    igual(0, ajustar($yo, 4, 17, 'Conteo'));
    igual($m['id'], kardex(1, 4)[0]['id']);
    avisa('motivo', fn() => ajustar($yo, 4, 10, 'Porque sí'));
    avisa('no existe', fn() => ajustar($yo, 99999, 10, 'Conteo'));
});
prueba('el kardex no se puede cambiar ni borrar', function () {
    foreach (["UPDATE movimiento SET cantidad = 1 WHERE id = 1", 'DELETE FROM movimiento WHERE id = 1', 'DELETE FROM bitacora'] as $sql) {
        try {
            consultar($sql);
        } catch (PDOException $e) {
            igual(true, str_contains($e->getMessage(), 'solo acepta filas nuevas'));
            continue;
        }
        throw new Exception("se pudo: $sql");
    }
});
prueba('un traslado sale al enviarlo y entra cuando el destino confirma', function () {
    [$a, $b] = [persona('almacen'), persona('almacen2')];
    poner(8, 30);
    poner(8, 5, 2);
    $id = trasladar($a, 2, [8 => '12']);
    igual([18, 5, 12], [stock(8), stock(8, 2), ficha(2, 8)['en_camino']]);
    avisa('no viene a esta', fn() => cerrarTraslado($a, $id, 'recibido'));
    avisa('no salió de esta', fn() => cerrarTraslado($b, $id, 'cancelado'));
    cerrarTraslado($b, $id, 'recibido');
    avisa('ya se cerró', fn() => cerrarTraslado($b, $id, 'recibido'));
    avisa('ya se cerró', fn() => cerrarTraslado($a, $id, 'cancelado'));
    igual([18, 17, 0], [stock(8), stock(8, 2), ficha(2, 8)['en_camino']]);
});
prueba('un traslado cancelado vuelve, y no se envía lo que no hay', function () {
    $a = persona('almacen');
    poner(8, 10);
    $id = trasladar($a, 2, [8 => 4]);
    cerrarTraslado($a, $id, 'cancelado');
    igual(10, stock(8));
    avisa('stock', fn() => trasladar($a, 2, [8 => 11]));
    avisa('distinta', fn() => trasladar($a, 1, [8 => 1]));
    avisa('qué sucursal', fn() => trasladar($a, 99, [8 => 1]));
    avisa('cuántas', fn() => trasladar($a, 2, []));
    igual(10, stock(8));
});
prueba('recibir dos veces el mismo traslado a la vez no duplica productos', function () {
    poner(8, 10);
    poner(8, 0, 2);
    $id = trasladar(persona('almacen'), 2, [8 => 5]);
    igual(1, aLaVez(6, "try { cerrarTraslado(persona('almacen2'), $id, 'recibido'); echo 1; } catch (Aviso) { echo 0; }"));
    igual(5, stock(8, 2));
});
prueba('los avisos de stock usan el mínimo de cada sucursal', function () {
    poner(20, 6);
    ponerMinimo(persona('almacen'), 20, 6);
    igual(true, in_array(20, array_column(existencias(1, estado: 'pocos'), 'id'), true));
    ponerMinimo(persona('almacen'), 20, 5);
    igual(false, in_array(20, array_column(existencias(1, estado: 'pocos'), 'id'), true));
    poner(20, 0);
    igual([20], array_column(existencias(1, 'avena', estado: 'agotados'), 'id'));
    poner(20, 30);
});
