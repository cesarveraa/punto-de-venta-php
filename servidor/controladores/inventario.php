<?php
declare(strict_types=1);

return [
    'GET /inventario' => [TODOS, function (array $yo) {
        $productos = existencias($yo['sucursal_id'], filtro('buscar'), filtro('categoria'), filtro('estado'));
        mostrar('inventario', [
            'productos' => $productos,
            'p' => ficha($yo['sucursal_id'], (int) filtro('ver') ?: ($productos[0]['id'] ?? 0)),
            'pocos' => count(existencias($yo['sucursal_id'], estado: 'pocos')),
            'categorias' => categorias(),
        ]);
    }],
    'GET /inventario/csv' => [ALMACEN, function (array $yo) {
        $filas = array_map(
            fn($p) => [$p['codigo'], $p['nombre'], $p['categoria'], $p['cantidad'], $p['minimo'], $p['en_camino'], $p['valor']],
            existencias($yo['sucursal_id'], filtro('buscar'), filtro('categoria'), filtro('estado')),
        );
        csv('inventario', ['Código', 'Producto', 'Categoría', 'Hay', 'Mínimo', 'En camino', 'Valor al costo'], $filas);
    }],
    'GET /inventario/#' => [TODOS, function (array $yo, int $id) {
        mostrar('kardex', [
            'p' => ficha($yo['sucursal_id'], $id) ?? noEsta('Ese producto no existe.', '/inventario'),
            'movimientos' => kardex($yo['sucursal_id'], $id, pagina()),
            'pagina' => pagina(),
        ]);
    }],
    'GET /inventario/#/csv' => [ALMACEN, function (array $yo, int $id) {
        $filas = array_map(
            fn($m) => [date('Y-m-d H:i', strtotime($m['fecha'])), $m['tipo'], $m['documento'], $m['motivo'], $m['quien'], $m['cantidad'], $m['saldo']],
            kardex($yo['sucursal_id'], $id, porPagina: null),
        );
        csv("kardex-$id", ['Fecha', 'Movimiento', 'Documento', 'Motivo', 'Quién', 'Unidades', 'Saldo'], $filas);
    }],
    'POST /inventario/#/ajustar' => [ALMACEN, function (array $yo, int $id) {
        $d = ajustar($yo, $id, entero(campo('hay'), 0, 'La cantidad va en unidades enteras.'), campo('motivo'));
        ir("/inventario/$id", $d === 0 ? 'La cantidad ya era esa, no hizo falta cambiar nada.' : 'Stock corregido en ' . sprintf('%+d', $d) . '.');
    }],
    'POST /inventario/#/minimo' => [ALMACEN, function (array $yo, int $id) {
        ponerMinimo($yo, $id, entero(campo('minimo'), 0, 'El mínimo va en unidades enteras.'));
        ir("/inventario/$id", 'Mínimo guardado.');
    }],

    'GET /traslados' => [ALMACEN, function (array $yo) {
        mostrar('traslados', ['traslados' => traslados($yo['sucursal_id'], pagina()), 'pagina' => pagina()]);
    }],
    'GET /traslados/nuevo' => [ALMACEN, function (array $yo) {
        mostrar('traslado-nuevo', [
            'sucursales' => array_filter(sucursales(), fn($s) => $s['id'] !== $yo['sucursal_id']),
            'productos' => array_filter(existencias($yo['sucursal_id']), fn($p) => $p['cantidad'] > 0),
        ]);
    }],
    'POST /traslados' => [ALMACEN, function (array $yo) {
        $id = trasladar($yo, (int) campo('destino'), is_array($_POST['cantidad'] ?? null) ? $_POST['cantidad'] : []);
        ir("/traslados/$id", 'Traslado enviado. En el destino tienen que confirmar cuando llegue.');
    }],
    'GET /traslados/#' => [ALMACEN, function (array $yo, int $id) {
        mostrar('traslado', ['t' => traslado($id, $yo['sucursal_id']) ?? noEsta('Ese traslado no pasa por esta sucursal.', '/traslados')]);
    }],
    'POST /traslados/#/cerrar' => [ALMACEN, function (array $yo, int $id) {
        cerrarTraslado($yo, $id, campo('estado'));
        ir("/traslados/$id", campo('estado') === 'recibido' ? 'Traslado recibido. El inventario ya lo incluye.' : 'Traslado cancelado. Los productos volvieron al inventario.');
    }],
];
