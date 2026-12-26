<?php
declare(strict_types=1);

return [
    'GET /elegir-sucursal' => [ADMIN, fn() => mostrar('elegir-sucursal', ['sucursales' => sucursales()])],

    'GET /productos' => [ADMIN, function () {
        mostrar('productos', [
            'productos' => productos(filtro('buscar'), filtro('categoria'), (int) filtro('proveedor') ?: null, filtro('ver') === 'retirados'),
            'p' => uno('SELECT * FROM producto WHERE id = ?', [(int) filtro('editar')]),
            'categorias' => categorias(),
            'proveedores' => array_column(proveedores(), 'nombre', 'id'),
        ]);
    }],
    'POST /productos' => [ADMIN, function (array $yo) {
        guardarProducto($yo, $_POST);
        ir('/productos', 'Producto guardado.');
    }],
    'POST /productos/#/activar' => [ADMIN, function (array $yo, int $id) {
        retirarProducto($yo, $id, campo('activo') === '1');
        ir('/productos', campo('activo') === '1' ? 'El producto vuelve a estar a la venta.' : 'Producto retirado. Sus ventas anteriores se conservan.');
    }],

    'GET /reportes' => [ADMIN, function () {
        $r = rango();
        $filas = [];
        foreach (array_keys(REPORTES) as $cual) $filas[$cual] = reporte($cual, ...$r);
        mostrar('reportes', ['desde' => $r[0], 'hasta' => $r[1], 'sucursal' => $r[2], 'filas' => $filas, 'c' => cifras(...$r), 'sucursales' => array_column(sucursales(true), 'zona', 'id')]);
    }],
    'GET /reportes/csv' => [ADMIN, function () {
        $cual = isset(REPORTES[filtro('de')]) ? filtro('de') : noEsta('Ese reporte no existe.', '/reportes');
        csv("reporte-$cual", REPORTES[$cual][1], reporte($cual, ...rango()));
    }],

    'GET /personal' => [ADMIN, function () {
        $personal = personal();
        mostrar('personal', ['personal' => $personal, 'f' => array_column($personal, null, 'id')[(int) filtro('editar')] ?? null, 'sucursales' => array_column(sucursales(), 'zona', 'id')]);
    }],
    'POST /personal' => [ADMIN, function (array $yo) {
        guardarFuncionario($yo, $_POST);
        ir('/personal', 'Cuenta guardada.');
    }],
    'POST /personal/#/activar' => [ADMIN, function (array $yo, int $id) {
        activarFuncionario($yo, $id, campo('activo') === '1');
        ir('/personal', 'Cambio guardado.');
    }],

    'GET /sucursales' => [ADMIN, function () {
        $todas = sucursales(true);
        mostrar('sucursales', ['sucursales' => $todas, 's' => array_column($todas, null, 'id')[(int) filtro('editar')] ?? null]);
    }],
    'POST /sucursales' => [ADMIN, function (array $yo) {
        guardarSucursal($yo, $_POST);
        ir('/sucursales', 'Sucursal guardada.');
    }],
    'POST /sucursales/#/activar' => [ADMIN, function (array $yo, int $id) {
        activarSucursal($yo, $id, campo('activo') === '1');
        ir('/sucursales', 'Cambio guardado.');
    }],
    'POST /sucursales/trabajar' => [ADMIN, function () {
        $_SESSION['sucursal'] = (int) campo('sucursal');
        ir(campo('volver') !== '' && str_starts_with(campo('volver'), '/') && !str_starts_with(campo('volver'), '//') ? campo('volver') : '/');
    }],

    'GET /bitacora' => [ADMIN, function () {
        mostrar('bitacora', [
            'filas' => bitacora((int) filtro('quien') ?: null, filtro('tema'), pagina()),
            'personal' => array_column(personal(), 'nombre', 'id'),
            'temas' => array_column(consultar('SELECT DISTINCT tema FROM bitacora ORDER BY tema'), 'tema', 'tema'),
            'pagina' => pagina(),
        ]);
    }],

    'GET /menu' => [TODOS, fn() => mostrar('menu')],
    'GET /cuenta' => [TODOS, fn() => mostrar('cuenta')],
    'POST /cuenta' => [TODOS, function (array $yo) {
        if (campo('nueva') !== campo('repetida')) throw new Aviso('Las dos claves nuevas no son iguales.');
        cambiarClave($yo, campo('actual'), campo('nueva'));
        session_regenerate_id(true);
        ir('/cuenta', 'Clave cambiada.');
    }],
];
