<?php
declare(strict_types=1);

return [
    'GET /vender' => [CAJA, function (array $yo) {
        mostrar('vender', ['turno' => turnoAbierto($yo), 'productos' => catalogo($yo['sucursal_id'])]);
    }],
    'POST /vender' => [CAJA, function (array $yo) {
        $lista = is_array($_POST['lista'] ?? null) ? $_POST['lista'] : [];
        $v = vender($yo, $lista, campo('pago'), campo('recibido'), campo('ci'), campo('cliente'));
        ir("/ventas/$v?nueva=1");
    }],
    // La caja lo consulta al escribir el CI, para no volver a pedir el nombre.
    'GET /clientes/buscar' => [CAJA, function () {
        json(uno('SELECT nombre FROM cliente WHERE ci = ?', [trim(filtro('ci'))]));
    }],

    'GET /ventas' => [CAJA, function (array $yo) {
        $f = filtrosDeVentas();
        mostrar('ventas', ['f' => $f, 'pagina' => pagina(), 'cajeros' => cajeros($yo['sucursal_id'])] + buscarVentas($yo['sucursal_id'], $f, pagina()));
    }],
    'GET /ventas/csv' => [CAJA, function (array $yo) {
        $filas = array_map(
            fn($v) => [$v['id'], date('Y-m-d H:i', strtotime($v['fecha'])), $v['cajero'], $v['cliente'], $v['cliente_ci'], PAGOS[$v['pago']], $v['unidades'], $v['total'], $v['devuelto'], $v['anulada'] ? 'Anulada' : ''],
            buscarVentas($yo['sucursal_id'], filtrosDeVentas(), 1, null)['filas'],
        );
        csv('ventas', ['Ticket', 'Fecha', 'Atendió', 'Cliente', 'CI o NIT', 'Pago', 'Unidades', 'Total', 'Devuelto', 'Estado'], $filas);
    }],
    'GET /ventas/#' => [CAJA, function (array $yo, int $id) {
        mostrar('ticket', ['v' => venta($id, $yo['sucursal_id']) ?? noEsta('No existe esa venta en esta sucursal.', '/ventas'), 'nueva' => isset($_GET['nueva'])]);
    }],
    'POST /ventas/#/anular' => [ADMIN, function (array $yo, int $id) {
        anular($yo, $id, campo('motivo'));
        ir("/ventas/$id", 'Venta anulada. Los productos volvieron al inventario.');
    }],
    'GET /ventas/#/devolver' => [CAJA, function (array $yo, int $id) {
        mostrar('devolver', ['v' => venta($id, $yo['sucursal_id']) ?? noEsta('No existe esa venta en esta sucursal.', '/ventas'), 'turno' => turnoAbierto($yo)]);
    }],
    'POST /ventas/#/devolver' => [CAJA, function (array $yo, int $id) {
        $danados = is_array($_POST['danado'] ?? null) ? $_POST['danado'] : [];
        devolver($yo, $id, is_array($_POST['vuelven'] ?? null) ? $_POST['vuelven'] : [], $danados, campo('motivo'));
        ir("/ventas/$id", 'Devolución registrada.');
    }],

    'GET /clientes' => [CAJA, function () {
        mostrar('clientes', ['clientes' => clientes(filtro('buscar'), pagina()), 'pagina' => pagina()]);
    }],
    'GET /clientes/ver' => [CAJA, function () {
        mostrar('cliente', ['c' => cliente(filtro('ci')) ?? noEsta('Ese cliente no está registrado.', '/clientes')]);
    }],
    'POST /clientes' => [CAJA, function () {
        ir('/clientes/ver?ci=' . rawurlencode(guardarCliente($_POST)), 'Cliente guardado.');
    }],
];
