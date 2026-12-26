<?php
declare(strict_types=1);

return [
    'GET /compras' => [ALMACEN, function (array $yo) {
        mostrar('compras', [
            'pedidos' => pedidos($yo['sucursal_id'], filtro('estado'), (int) filtro('proveedor') ?: null, pagina()),
            'proveedores' => proveedores(),
            'pagina' => pagina(),
        ]);
    }],
    'GET /compras/nuevo' => [ALMACEN, function (array $yo) {
        $elegido = (int) filtro('proveedor');
        // Desde un producto por acabarse se llega directo a su proveedor.
        if (!$elegido && filtro('producto') !== '') $elegido = uno('SELECT proveedor_id FROM producto WHERE id = ?', [(int) filtro('producto')])['proveedor_id'] ?? 0;
        $proveedores = array_column(proveedores(), null, 'id');
        mostrar('pedido-nuevo', [
            'proveedores' => $proveedores,
            'v' => $proveedores[$elegido] ?? null,
            'productos' => isset($proveedores[$elegido]) ? sugerirPedido($yo['sucursal_id'], $elegido) : [],
        ]);
    }],
    'POST /compras' => [ALMACEN, function (array $yo) {
        $id = pedir($yo, (int) campo('proveedor'), is_array($_POST['cantidad'] ?? null) ? $_POST['cantidad'] : [], fecha(campo('entrega')), campo('nota'));
        ir("/compras/$id", 'Pedido registrado.');
    }],
    'GET /compras/#' => [ALMACEN, function (array $yo, int $id) {
        mostrar('pedido', ['d' => pedido($id, $yo['sucursal_id']) ?? noEsta('No existe ese pedido en esta sucursal.', '/compras')]);
    }],
    'POST /compras/#/recibir' => [ALMACEN, function (array $yo, int $id) {
        $caros = recibir($yo, $id, is_array($_POST['llego'] ?? null) ? $_POST['llego'] : [], is_array($_POST['costo'] ?? null) ? $_POST['costo'] : []);
        if ($caros) ir("/compras/$id", 'Entrega registrada. Revisa el precio de venta: ' . implode(', ', $caros) . ' ya no deja ganancia.', true);
        ir("/compras/$id", 'Entrega registrada. El inventario ya la incluye.');
    }],
    'POST /compras/#/cerrar' => [ALMACEN, function (array $yo, int $id) {
        ir("/compras/$id", cerrarPedido($yo, $id) === 'cancelado' ? 'Pedido cancelado.' : 'Pedido cerrado con lo que llegó.');
    }],

    'GET /proveedores' => [ALMACEN, function () {
        $todos = proveedores(true);
        mostrar('proveedores', ['proveedores' => $todos, 'v' => array_column($todos, null, 'id')[(int) filtro('editar')] ?? null]);
    }],
    'POST /proveedores' => [ALMACEN, function (array $yo) {
        guardarProveedor($yo, $_POST);
        ir('/proveedores', 'Proveedor guardado.');
    }],
    'POST /proveedores/#/activar' => [ALMACEN, function (array $yo, int $id) {
        activarProveedor($yo, $id, campo('activo') === '1');
        ir('/proveedores', 'Cambio guardado.');
    }],
];
