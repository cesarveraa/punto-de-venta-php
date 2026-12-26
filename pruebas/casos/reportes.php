<?php
prueba('todos los reportes suman lo mismo', function () {
    foreach ([null, 1, 2] as $s) {
        $r = [date('Y-m-d', strtotime('-20 days')), date('Y-m-d'), $s];
        $c = cifras(...$r);
        foreach (['dia', 'producto', 'categoria', 'pago', 'funcionario'] as $cual) {
            igual((float) $c['importe'], round(array_sum(array_column(reporte($cual, ...$r), 'importe')), 2));
        }
        igual((float) $c['ganancia'], round(array_sum(array_column(reporte('producto', ...$r), 'ganancia')), 2));
        // Contra las tablas, sin pasar por la vista.
        $t = uno('SELECT (SELECT sum(total) FROM venta WHERE NOT anulada AND fecha >= ?::date AND (?::int IS NULL OR sucursal_id = ?))
                       - (SELECT coalesce(sum(d.total), 0) FROM devolucion d JOIN venta v ON v.id = d.venta_id WHERE d.fecha >= ?::date AND (?::int IS NULL OR v.sucursal_id = ?)) AS n', [$r[0], $s, $s, $r[0], $s, $s]);
        igual($t['n'], $c['importe']);
    }
});
prueba('la ganancia usa el costo del día de la venta', function () {
    $yo = conCaja('caja');
    $hoy = [date('Y-m-d'), date('Y-m-d'), 1];
    poner(30, 50);
    $antes = (float) cifras(...$hoy)['ganancia'];
    vender($yo, [30 => 2], 'qr', '');
    igual(8.0, round((float) cifras(...$hoy)['ganancia'] - $antes, 2)); // 2 × (12,50 − 8,50)
    consultar('UPDATE producto SET precio_compra = 12 WHERE id = 30');
    igual(8.0, round((float) cifras(...$hoy)['ganancia'] - $antes, 2));
    consultar('UPDATE producto SET precio_compra = 8.5 WHERE id = 30');
});
prueba('lo que se devuelve dañado cuenta como pérdida', function () {
    $yo = conCaja('caja');
    $hoy = [date('Y-m-d'), date('Y-m-d'), 1];
    $antes = cifras(...$hoy);
    $v = vender($yo, [30 => 1], 'qr', '');
    devolver($yo, $v, [30 => 1], [30 => '1'], 'Roto');
    $c = cifras(...$hoy);
    igual([0.0, -8.5, 12.5], [round($c['importe'] - $antes['importe'], 2), round($c['ganancia'] - $antes['ganancia'], 2), round($c['devuelto'] - $antes['devuelto'], 2)]);
});
prueba('después de todo, el kardex explica cada unidad del inventario', function () {
    igual([], consultar(
        'SELECT i.* FROM inventario i WHERE i.cantidad <> (SELECT coalesce(sum(m.cantidad), 0) FROM movimiento m WHERE m.sucursal_id = i.sucursal_id AND m.producto_id = i.producto_id)',
    ));
    igual([], consultar('SELECT id FROM (SELECT id, saldo, sum(cantidad) OVER (PARTITION BY sucursal_id, producto_id ORDER BY id) AS suma FROM movimiento) x WHERE saldo <> suma'));
    igual([], consultar('SELECT v.id FROM venta v JOIN venta_producto d ON d.venta_id = v.id GROUP BY v.id HAVING v.total <> sum(d.cantidad * d.precio)'));
});
