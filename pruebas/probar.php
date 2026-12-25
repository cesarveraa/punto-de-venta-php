<?php
// Necesita la base con bd/esquema.sql y bd/ejemplo.sql. Si WEB tiene una dirección, también prueba las páginas.
declare(strict_types=1);
date_default_timezone_set('America/La_Paz');
foreach (['base', 'pagina', 'tienda'] as $f) require __DIR__ . "/../src/$f.php";

$fallos = 0;
function prueba(string $que, callable $f): void
{
    global $fallos;
    try {
        $f();
        echo "bien   $que\n";
    } catch (Throwable $e) {
        $fallos++;
        echo "FALLA  $que: {$e->getMessage()} (línea {$e->getLine()})\n";
    }
}
function igual(mixed $espero, mixed $hay): void
{
    if ($espero !== $hay) throw new Exception('esperaba ' . var_export($espero, true) . ' y hay ' . var_export($hay, true));
}
function avisa(string $parte, callable $f): void
{
    try {
        $f();
    } catch (Aviso $e) {
        if (str_contains($e->getMessage(), $parte)) return;
        throw new Exception('otro aviso: ' . $e->getMessage());
    }
    throw new Exception("no avisó «{$parte}»");
}
$stock = fn(int $p, int $s = 1) => uno('SELECT cantidad FROM inventario WHERE producto_id = ? AND sucursal_id = ?', [$p, $s])['cantidad'];
$caja = uno("SELECT * FROM funcionario WHERE usuario = 'caja'");
$sufijo = bin2hex(random_bytes(3));
contar(1, 1, 50, 5);
contar(1, 5, 50, 5);
contar(1, 2, 3, 5);

prueba('los montos se leen con coma o punto', function () {
    igual([1250, 1250, 1205, 700], array_map(centavos(...), ['12,50', '12.5', '12.05', '7']));
    foreach (['', '-1', '1.234', '1e3', 'diez'] as $m) avisa('monto', fn() => centavos($m));
});
prueba('la venta cobra el precio guardado y descuenta el stock', function () use ($caja, $stock) {
    $v = venta(vender($caja, [1 => '2', 5 => '10'], 'efectivo', '50'), $caja);
    igual(['20.00', '50.00'], [$v['total'], $v['recibido']]);
    igual([48, 40], [$stock(1), $stock(5)]);
});
prueba('solo mueve el stock de su sucursal', function () use ($caja, $stock) {
    $otra = $stock(1, 2);
    vender($caja, [1 => 1], 'qr', '');
    igual($otra, $stock(1, 2));
});
prueba('sin stock no queda media venta', function () use ($caja, $stock) {
    $antes = [uno('SELECT count(*) AS n FROM venta')['n'], $stock(1)];
    avisa('stock', fn() => vender($caja, [1 => 1, 2 => 4], 'tarjeta', ''));
    igual($antes, [uno('SELECT count(*) AS n FROM venta')['n'], $stock(1)]);
});
prueba('rechaza pagos y listas que no cierran', function () use ($caja) {
    avisa('Faltan 1,00 Bs', fn() => vender($caja, [1 => 1], 'efectivo', '6'));
    avisa('al menos', fn() => vender($caja, [], 'efectivo', ''));
    avisa('cantidades', fn() => vender($caja, [1 => -3], 'efectivo', ''));
    avisa('no se vende', fn() => vender($caja, [99999 => 1], 'efectivo', ''));
    avisa('cómo paga', fn() => vender($caja, [1 => 1], 'cheque', ''));
});
prueba('anular devuelve el stock una sola vez', function () use ($caja, $stock) {
    $antes = $stock(1);
    $id = vender($caja, [1 => 3], 'qr', '');
    avisa('ya estaba', fn() => anular($id, 2));
    anular($id, 1);
    avisa('ya estaba', fn() => anular($id, 1));
    igual($antes, $stock(1));
});
prueba('el pedido entra al inventario una sola vez', function () use ($caja, $stock) {
    $antes = $stock(2);
    pedir($caja, 2, 12, date('Y-m-d'));
    $id = uno('SELECT max(id) AS id FROM pedido')['id'];
    cerrarPedido($id, 1, 'entregado');
    avisa('cerrado', fn() => cerrarPedido($id, 1, 'entregado'));
    avisa('cerrado', fn() => cerrarPedido($id, 1, 'cancelado'));
    igual($antes + 12, $stock(2));
    avisa('desde hoy', fn() => pedir($caja, 2, 1, '2020-01-01'));
});
prueba('dos cajas a la vez no venden lo mismo dos veces', function () use ($stock) {
    contar(1, 3, 5, 1);
    $codigo = 'date_default_timezone_set("America/La_Paz"); foreach (["base","pagina","tienda"] as $f) require "' . __DIR__ . '/../src/$f.php";'
        . '$c = uno("SELECT * FROM funcionario WHERE usuario = \'caja\'"); try { vender($c, [3 => 1], "qr", ""); echo "1"; } catch (Aviso) { echo "0"; }';
    $p = [];
    for ($i = 0; $i < 12; $i++) $p[] = popen(PHP_BINARY . ' -r ' . escapeshellarg($codigo), 'r');
    $vendidas = array_sum(array_map(fn($x) => (int) stream_get_contents($x), $p));
    array_map(pclose(...), $p);
    igual([5, 0], [$vendidas, $stock(3)]);
});
prueba('personal: claves, usuarios repetidos y cuentas desactivadas', function () use ($sufijo, $caja) {
    $nuevo = ['nombre' => 'Prueba', 'usuario' => "p$sufijo", 'clave' => 'una clave larga', 'rol' => 'cajero', 'sucursal' => '1'];
    agregarFuncionario($nuevo);
    avisa('ya existe', fn() => agregarFuncionario($nuevo));
    avisa('8 caracteres', fn() => agregarFuncionario(['clave' => 'corta'] + $nuevo));
    $f = entrar("p$sufijo", 'una clave larga');
    igual('Prueba', $f['nombre']);
    igual(null, entrar("p$sufijo", 'otra'));
    igual(null, entrar('nadie', 'otra'));
    activarFuncionario($f['id'], false, $caja['id']);
    igual(null, entrar("p$sufijo", 'una clave larga'));
    avisa('propia', fn() => activarFuncionario($caja['id'], false, $caja['id']));
});
prueba('productos: guarda, edita y no repite nombres', function () use ($sufijo) {
    $p = ['nombre' => "Té $sufijo", 'categoria' => 'Bebidas', 'precio_compra' => '3', 'precio_venta' => '4,50', 'proveedor' => '1'];
    guardarProducto($p);
    avisa('ese nombre', fn() => guardarProducto($p));
    avisa('mayor que cero', fn() => guardarProducto(['precio_venta' => '0'] + $p));
    $id = uno('SELECT id FROM producto WHERE nombre = ?', [$p['nombre']])['id'];
    guardarProducto(['id' => (string) $id, 'precio_venta' => '5'] + $p);
    igual('5.00', uno('SELECT precio_venta FROM producto WHERE id = ?', [$id])['precio_venta']);
});

if ($web = getenv('WEB')) {
    $visita = function () use ($web) {
        $galleta = '';
        return function (string $ruta, ?array $datos = null) use ($web, &$galleta) {
            $r = file_get_contents($web . $ruta, false, stream_context_create(['http' => [
                'method' => $datos === null ? 'GET' : 'POST', 'follow_location' => 0, 'ignore_errors' => true,
                'header' => "Cookie: $galleta\r\nContent-Type: application/x-www-form-urlencoded",
                'content' => http_build_query($datos ?? []),
            ]]));
            foreach ($http_response_header as $c) if (preg_match('/^Set-Cookie: (caja=[^;]+)/i', $c, $m)) $galleta = $m[1];
            preg_match('/name="sello" value="(\w+)"/', $r, $s);
            preg_match('/^Location: (.+)$/mi', implode("\n", $http_response_header), $l);
            return [(int) explode(' ', $http_response_header[0])[1], $r, $s[1] ?? '', $l[1] ?? ''];
        };
    };
    $entrar = function (string $u, string $c) use ($visita) {
        $v = $visita();
        $v('/entrar', ['usuario' => $u, 'clave' => $c, 'sello' => $v('/')[2]]);
        return $v;
    };
    prueba('web: sin entrar no se ve nada', function () use ($visita) {
        foreach (['/vender', '/personal', '/src/base.php'] as $r) {
            [$codigo, , , $a] = $visita()($r);
            igual([303, '/'], [$codigo, trim($a)]);
        }
    });
    prueba('web: cada puesto ve lo suyo', function () use ($entrar) {
        $c = $entrar('caja', 'caja1234');
        $a = $entrar('almacen', 'almacen1234');
        $j = $entrar('admin', 'admin1234');
        igual([200, 200, 200, 403, 403, 403, 404], array_map(fn($r) => $c($r)[0], ['/vender', '/ventas', '/inventario', '/productos', '/personal', '/resumen', '/x']));
        igual([403, 403, 200, 200, 403], array_map(fn($r) => $a($r)[0], ['/vender', '/ventas', '/inventario', '/pedidos', '/resumen']));
        igual(array_fill(0, 7, 200), array_map(fn($r) => $j($r)[0], ['/vender', '/ventas', '/inventario', '/pedidos', '/productos', '/personal', '/resumen']));
    });
    prueba('web: vender termina en el ticket y anular pide administración', function () use ($entrar) {
        $c = $entrar('caja', 'caja1234');
        [, , $sello] = $c('/vender');
        [$codigo, , , $a] = $c('/vender', ['sello' => $sello, 'lista' => [5 => 2], 'pago' => 'efectivo', 'recibido' => '5']);
        igual(303, $codigo);
        igual(true, str_contains($c($a)[1], '3,80 Bs'));
        parse_str(parse_url($a, PHP_URL_QUERY), $q);
        $c('/ventas/anular', ['sello' => $sello, 'venta' => $q['n']]);
        igual(false, uno('SELECT anulada FROM venta WHERE id = ?', [$q['n']])['anulada']);
    });
    prueba('web: sin sello no se guarda y el texto se escapa', function () use ($entrar, $sufijo) {
        $j = $entrar('admin', 'admin1234');
        [, , $sello] = $j('/productos');
        $p = ['nombre' => "<script>$sufijo", 'categoria' => 'X', 'precio_compra' => '1', 'precio_venta' => '2', 'proveedor' => '1'];
        $j('/productos', $p);
        igual(null, uno('SELECT id FROM producto WHERE nombre = ?', [$p['nombre']]));
        $j('/productos', $p + ['sello' => $sello]);
        igual(true, str_contains($j('/productos')[1], "&lt;script&gt;$sufijo"));
        igual(false, str_contains($j('/vender')[1], "<script>$sufijo"));
    });
}
echo $fallos ? "\n$fallos fallaron\n" : "\nTodo bien\n";
exit($fallos ? 1 : 0);
