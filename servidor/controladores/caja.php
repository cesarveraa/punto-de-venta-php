<?php
declare(strict_types=1);

return [
    'GET /caja' => [CAJA, function (array $yo) {
        $abierto = turnoAbierto($yo);
        mostrar('caja', ['turno' => $abierto ? turno($yo, $abierto['id']) : null, 'ultimo' => turnos($yo, 1, 1, cerrados: true)[0] ?? null]);
    }],
    'POST /caja/abrir' => [CAJA, function (array $yo) {
        abrirTurno($yo, campo('fondo'));
        ir(campo('desde') === 'vender' ? '/vender' : '/caja', 'Caja abierta. Ya puedes vender.');
    }],
    'POST /caja/efectivo' => [CAJA, function (array $yo) {
        moverEfectivo($yo, campo('tipo'), campo('monto'), campo('motivo'));
        ir('/caja', campo('tipo') === 'retiro' ? 'Retiro anotado.' : 'Ingreso anotado.');
    }],
    'POST /caja/cerrar' => [CAJA, function (array $yo) {
        $t = cerrarTurno($yo, is_array($_POST['piezas'] ?? null) ? $_POST['piezas'] : [], campo('nota'));
        ir("/turnos/$t", 'Caja cerrada.');
    }],
    'GET /turnos' => [CAJA, function (array $yo) {
        mostrar('turnos', ['turnos' => turnos($yo, pagina()), 'pagina' => pagina()]);
    }],
    'GET /turnos/#' => [CAJA, function (array $yo, int $id) {
        $t = turno($yo, $id) ?? noEsta('No puedes ver esa caja.', '/turnos');
        // Quien atiende cuenta sin saber el monto esperado: recién lo ve al cerrar.
        if (!$t['cerrado']) $yo['id'] === $t['funcionario_id'] ? ir('/caja') : null;
        mostrar('turno', ['t' => $t]);
    }],
];
