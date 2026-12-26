<?php
prueba('sin abrir la caja no se vende', function () {
    $yo = persona('caja');
    if (turnoAbierto($yo)) cerrarTurno($yo, [], '');
    avisa('Abre tu caja', fn() => vender($yo, [1 => 1], 'qr', ''));
    avisa('Abre tu caja', fn() => moverEfectivo($yo, 'ingreso', '5', 'Cambio'));
    avisa('No tienes', fn() => cerrarTurno($yo, [], ''));
});
prueba('cada persona tiene una sola caja abierta', function () {
    $yo = conCaja('caja');
    avisa('Ya tienes una caja abierta en Centro', fn() => abrirTurno($yo, '50'));
    igual(1, aLaVez(6, '$yo = persona("caja2"); try { abrirTurno($yo, "10"); echo 1; } catch (Aviso) { echo 0; }'));
    cerrarTurno(persona('caja2'), [], '');
});
prueba('el cierre suma ventas, entradas, salidas y devoluciones en efectivo', function () {
    poner(1, 50);
    $yo = conCaja('caja', '100');
    vender($yo, [1 => 2], 'efectivo', '20');                      // +14
    vender($yo, [1 => 1], 'qr', '');                              // no es efectivo
    vender($yo, [1 => 1], 'tarjeta', '');
    moverEfectivo($yo, 'ingreso', '30', 'Cambio');                // +30
    moverEfectivo($yo, 'retiro', '12,50', 'Bolsas');              // -12,50
    $v = vender($yo, [1 => 3], 'efectivo', '');                   // +21
    devolver($yo, $v, [1 => 1], [], 'Se equivocó de producto');   // -7
    igual('145.50', enCaja($yo));
    // 1 de 100, 2 de 20 y 1 de 5: 145,00
    $t = turno($yo, cerrarTurno($yo, [10000 => '1', 2000 => '2', 500 => '1'], 'Faltó una moneda'));
    igual(['145.50', '145.00', '-0.50', '7.00', '7.00', 4], [$t['esperado'], $t['contado'], $t['diferencia'], $t['tarjeta'], $t['qr'], $t['ventas']]);
});
prueba('no se puede sacar más efectivo del que hay', function () {
    $yo = conCaja('caja', '40');
    avisa('No hay tanto', fn() => moverEfectivo($yo, 'retiro', '40,10', 'Banco'));
    avisa('mayor que cero', fn() => moverEfectivo($yo, 'retiro', '0', 'Banco'));
    avisa('para qué', fn() => moverEfectivo($yo, 'retiro', '5', ' '));
    // Ocho retiros de 10 a la vez, con 40 en la caja.
    igual(4, aLaVez(8, '$yo = persona("caja"); try { moverEfectivo($yo, "retiro", "10", "Banco"); echo 1; } catch (Aviso) { echo 0; }'));
    igual('0.00', enCaja($yo));
});
prueba('caja no ve los cierres de otra persona y administración sí', function () {
    $yo = conCaja('caja');
    $id = cerrarTurno($yo, [10000 => '1'], '');
    igual(null, turno(persona('tarde'), $id));
    igual(null, turno(persona('caja2'), $id));
    igual('0.00', turno(persona('admin'), $id)['diferencia']);
    igual([$yo['id']], array_values(array_unique(array_column(turnos($yo, 1), 'funcionario_id'))));
});
