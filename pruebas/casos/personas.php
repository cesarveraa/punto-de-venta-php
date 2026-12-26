<?php
prueba('la caja guarda el nombre del cliente sin borrar sus otros datos', function () {
    $yo = conCaja('caja');
    $ci = 'C' . random_int(100000, 999999);
    guardarCliente(['ci' => $ci, 'nombre' => 'Ana', 'telefono' => '700 1', 'correo' => 'ana@correo.example']);
    vender($yo, [1 => 2, 9 => 1], 'qr', '', $ci, 'Ana María');
    $c = cliente($ci);
    igual(['Ana María', '700 1', 1, 'Leche entera 1 L'], [$c['nombre'], $c['telefono'], count($c['ventas']), $c['favoritos'][0]['nombre']]);
    igual('22.00', clientes($ci, 1)[0]['gastado']);
    avisa('correo', fn() => guardarCliente(['ci' => $ci, 'nombre' => 'Ana', 'correo' => 'no']));
    avisa('CI', fn() => guardarCliente(['ci' => '12', 'nombre' => 'Ana']));
    avisa('nombre', fn() => vender($yo, [1 => 1], 'qr', '', $ci, ''));
});
prueba('personal: claves, usuarios repetidos y cuentas desactivadas', function () {
    $admin = persona('admin');
    $u = 'p' . bin2hex(random_bytes(3));
    $nuevo = ['nombre' => 'Prueba', 'usuario' => $u, 'clave' => 'una clave larga', 'rol' => 'cajero', 'sucursal' => '1'];
    guardarFuncionario($admin, $nuevo);
    avisa('ya existe', fn() => guardarFuncionario($admin, $nuevo));
    avisa('8 caracteres', fn() => guardarFuncionario($admin, ['clave' => 'corta'] + $nuevo));
    avisa('minúsculas', fn() => guardarFuncionario($admin, ['usuario' => 'Con Espacio'] + $nuevo));
    avisa('puesto', fn() => guardarFuncionario($admin, ['rol' => 'jefe'] + $nuevo));
    avisa('sucursal no existe', fn() => guardarFuncionario($admin, ['usuario' => "$u-2", 'sucursal' => '99'] + $nuevo));
    igual('Prueba', entrar($u, 'una clave larga')['nombre']);
    igual([null, null], [entrar($u, 'otra'), entrar('nadie-' . $u, 'otra')]);
    // Al editar, la clave vacía deja la que tenía.
    $id = persona($u)['id'];
    guardarFuncionario($admin, ['id' => (string) $id, 'clave' => '', 'nombre' => 'Otro nombre'] + $nuevo);
    igual('Otro nombre', entrar($u, 'una clave larga')['nombre']);
    igual('Cambió de Otro nombre: el nombre', bitacora($admin['id'], 'Personal', 1)[0]['detalle']);
    cambiarClave(persona($u), 'una clave larga', 'otra clave larga');
    avisa('no coincide', fn() => cambiarClave(persona($u), 'una clave larga', 'tercera clave'));
    igual(true, (bool) entrar($u, 'otra clave larga'));
    activarFuncionario($admin, $id, false);
    igual(null, entrar($u, 'otra clave larga'));
});
prueba('cinco claves equivocadas cierran la entrada, y una clave nueva la abre', function () {
    $admin = persona('admin');
    $u = 'b' . bin2hex(random_bytes(3));
    $datos = ['nombre' => 'Prueba', 'usuario' => $u, 'clave' => 'una clave larga', 'rol' => 'operativo', 'sucursal' => '1'];
    guardarFuncionario($admin, $datos);
    for ($i = 0; $i < 5; $i++) entrar($u, 'equivocada');
    avisa('Demasiados intentos', fn() => entrar($u, 'una clave larga'));
    guardarFuncionario($admin, ['id' => (string) persona($u)['id'], 'clave' => 'clave de reemplazo'] + $datos);
    igual('Prueba', entrar($u, 'clave de reemplazo')['nombre']);
    // El aviso es el mismo si la cuenta no existe.
    for ($i = 0; $i < 5; $i++) entrar("no-$u", 'x');
    avisa('Demasiados intentos', fn() => entrar("no-$u", 'x'));
    consultar("UPDATE intento SET ultimo = now() - interval '11 minutes' WHERE usuario = ?", ["no-$u"]);
    igual(null, entrar("no-$u", 'x'));
});
prueba('administración no se deja afuera a sí misma', function () {
    $admin = persona('admin');
    avisa('propia', fn() => activarFuncionario($admin, $admin['id'], false));
    avisa('quitarte', fn() => guardarFuncionario($admin, ['id' => (string) $admin['id'], 'nombre' => 'X', 'usuario' => 'admin', 'rol' => 'cajero', 'sucursal' => '1']));
    conCaja('tarde');
    avisa('caja abierta', fn() => activarFuncionario($admin, persona('tarde')['id'], false));
    cerrarTurno(persona('tarde'), [], '');
});
prueba('una sucursal no se cierra con gente o productos adentro', function () {
    $admin = persona('admin');
    $zona = 'Zona ' . bin2hex(random_bytes(3));
    guardarSucursal($admin, ['zona' => $zona]);
    avisa('esa zona', fn() => guardarSucursal($admin, ['zona' => $zona]));
    $id = uno('SELECT id FROM sucursal WHERE zona = ?', [$zona])['id'];
    poner(1, 3, $id);
    avisa('productos', fn() => activarSucursal($admin, $id, false));
    poner(1, 0, $id);
    activarSucursal($admin, $id, false);
    avisa('personal activo', fn() => activarSucursal($admin, 2, false));
    avisa('trabajando', fn() => activarSucursal($admin, 1, false));
});
prueba('productos: guarda, edita, retira y no repite nombres ni códigos', function () {
    $admin = persona('admin');
    $s = bin2hex(random_bytes(3));
    $p = ['nombre' => "Té $s", 'codigo' => "T-$s", 'categoria' => 'Bebidas', 'precio_compra' => '3', 'precio_venta' => '4,50', 'proveedor' => '1'];
    guardarProducto($admin, $p);
    avisa('ese nombre', fn() => guardarProducto($admin, ['codigo' => ''] + $p));
    avisa('otro producto', fn() => guardarProducto($admin, ['nombre' => "Té dos $s"] + $p));
    avisa('mayor que cero', fn() => guardarProducto($admin, ['precio_venta' => '0'] + $p));
    avisa('dibujo', fn() => guardarProducto($admin, ['nombre' => 'X', 'codigo' => '', 'dibujo' => '../icono'] + $p));
    avisa('proveedor no existe', fn() => guardarProducto($admin, ['nombre' => 'X', 'codigo' => '', 'proveedor' => '999'] + $p));
    $id = uno('SELECT id FROM producto WHERE nombre = ?', [$p['nombre']])['id'];
    guardarProducto($admin, ['id' => (string) $id, 'precio_venta' => '5', 'dibujo' => 'te'] + $p);
    igual(['precio_venta' => '5.00', 'dibujo' => 'te'], uno('SELECT precio_venta, dibujo FROM producto WHERE id = ?', [$id]));
    foreach (array_keys(DIBUJOS) as $d) igual([$d, true], [$d, is_file(__DIR__ . "/../../publico/dibujos/$d.webp")]);
    igual("Té $s: de 4,50\u{A0}Bs a 5,00\u{A0}Bs", bitacora($admin['id'], 'Precios', 1)[0]['detalle']);
    poner($id, 5);
    retirarProducto($admin, $id, false);
    avisa('ya no se vende', fn() => vender(conCaja('caja'), [$id => 1], 'qr', ''));
    igual([false, true], [in_array($id, array_column(catalogo(1), 'id'), true), in_array($id, array_column(existencias(1), 'id'), true)]);
});
