<?php
// Un navegador mínimo: guarda la sesión, trae la página y encuentra el sello del formulario.
$visita = function () {
    $galleta = '';
    return function (string $ruta, ?array $datos = null, string $desde = '') use (&$galleta): array {
        $r = file_get_contents(getenv('WEB') . $ruta, false, stream_context_create(['http' => [
            'method' => $datos === null ? 'GET' : 'POST', 'follow_location' => 0, 'ignore_errors' => true,
            'header' => "Cookie: $galleta\r\nContent-Type: application/x-www-form-urlencoded" . ($desde ? "\r\nReferer: " . getenv('WEB') . $desde : ''),
            'content' => http_build_query($datos ?? []),
        ]]));
        foreach ($http_response_header as $c) if (preg_match('/^Set-Cookie: (caja=[^;]+)/i', $c, $m)) $galleta = $m[1];
        preg_match('/name="sello" value="(\w+)"/', $r, $s);
        preg_match('/^Location: (.+)$/mi', implode("\n", $http_response_header), $l);
        return ['codigo' => (int) explode(' ', $http_response_header[0])[1], 'pagina' => $r, 'sello' => $s[1] ?? '', 'a' => trim($l[1] ?? ''), 'cabeceras' => implode("\n", $http_response_header)];
    };
};
$entrar = function (string $usuario, string $clave) use ($visita): callable {
    $v = $visita();
    $v('/entrar', ['usuario' => $usuario, 'clave' => $clave, 'sello' => $v('/')['sello']]);
    return $v;
};
$trae = function (string $texto, string $pagina): void {
    if (!str_contains($pagina, $texto)) throw new Exception("no aparece «{$texto}»");
};

prueba('sin entrar no se ve nada', function () use ($visita) {
    foreach (['/vender', '/personal', '/reportes/csv?de=dia', '/clientes/buscar?ci=1000001', '/servidor/base.php', '/bd/ejemplo.sql'] as $r) {
        $p = $visita()($r);
        igual([303, '/'], [$p['codigo'], $p['a']]);
    }
});
prueba('cada puesto entra solo a lo suyo, en todas las direcciones', function () use ($entrar) {
    atender('GET', '/');
    $numeros = ['/ventas/#' => '1', '/ventas/#/devolver' => '1', '/turnos/#' => '1', '/inventario/#' => '1', '/inventario/#/csv' => '1', '/traslados/#' => '1', '/compras/#' => '1'];
    $rutas = array_merge(...array_map(fn($a) => require $a, glob(__DIR__ . '/../../servidor/controladores/*.php')));
    $vistas = 0;
    foreach (['cajero' => ['caja', 'caja1234'], 'operativo' => ['almacen', 'almacen1234'], 'administrador' => ['admin', 'admin1234']] as $rol => $cuenta) {
        $v = $entrar(...$cuenta);
        $sello = $v('/cuenta')['sello'];
        foreach ($rutas as $clave => [$puestos]) {
            [$metodo, $patron] = explode(' ', $clave);
            $ruta = isset($numeros[$patron]) ? str_replace('#', $numeros[$patron], $patron) : str_replace('#', '1', $patron);
            $puede = in_array($rol, $puestos, true);
            if ($metodo === 'GET') {
                $p = $v($ruta);
                // Con permiso se ve la página, o vuelve con un aviso si ese número no es de esta sucursal.
                if ($puede ? !in_array($p['codigo'], [200, 303], true) : $p['codigo'] !== 403) throw new Exception("$rol en $clave: {$p['codigo']}");
                $vistas++;
            } elseif (!$puede) {
                igual([$clave, 403], [$clave, $v($ruta, ['sello' => $sello])['codigo']]);
                $vistas++;
            }
        }
        igual(404, $v('/no-existe')['codigo']);
    }
    if ($vistas < 100) throw new Exception("solo se revisaron $vistas");
});
prueba('una venta completa: abrir caja, vender, cambio y ticket', function () use ($entrar, $trae) {
    if (turnoAbierto(persona('caja'))) cerrarTurno(persona('caja'), [], '');
    poner(5, 60);
    $v = $entrar('caja', 'caja1234');
    $p = $v('/vender');
    $trae('Abre tu caja para vender', $p['pagina']);
    igual('/vender', $v('/caja/abrir', ['sello' => $p['sello'], 'fondo' => '100', 'desde' => 'vender'])['a']);
    $trae('id="cobrar"', $v('/vender')['pagina']);
    $r = $v('/vender', ['sello' => $p['sello'], 'lista' => [5 => 2], 'pago' => 'efectivo', 'recibido' => '5']);
    igual(303, $r['codigo']);
    $trae("3,80\u{A0}Bs", $v($r['a'])['pagina']);
    // Caja no puede anular, aunque mande el formulario.
    $id = (int) filter_var(parse_url($r['a'], PHP_URL_PATH), FILTER_SANITIZE_NUMBER_INT);
    igual(403, $v("/ventas/$id/anular", ['sello' => $p['sello'], 'motivo' => 'Prueba'])['codigo']);
    igual(false, uno('SELECT anulada FROM venta WHERE id = ?', [$id])['anulada']);
    // Mientras la caja está abierta no se dice cuánto debería haber.
    $caja = $v('/caja')['pagina'];
    igual(false, str_contains($caja, '101,20'));
    $cierre = $v('/caja/cerrar', ['sello' => $p['sello'], 'piezas' => [10000 => '1', 100 => '1', 20 => '1']]);
    $final = $v($cierre['a'])['pagina'];
    $trae('Cuadra', $final);
    $trae("101,20\u{A0}Bs", $final);
});
prueba('administración ve el último cierre aunque otra persona tenga su caja abierta', function () use ($entrar, $trae) {
    cerrarTurno(conCaja('admin'), [], '');
    conCaja('caja');
    $trae('Último cierre', $entrar('admin', 'admin1234')('/caja')['pagina']);
});
prueba('una sucursal no ve los documentos de otra', function () use ($entrar) {
    $v = $entrar('caja2', 'caja1234');
    $ajena = uno('SELECT max(id) AS id FROM venta WHERE sucursal_id = 1')['id'];
    igual([303, '/ventas'], [$v("/ventas/$ajena")['codigo'], $v("/ventas/$ajena")['a']]);
    igual('/ventas', $v("/ventas/$ajena/devolver")['a']);
    $a = $entrar('almacen2', 'almacen1234');
    igual('/compras', $a('/compras/' . uno('SELECT max(id) AS id FROM pedido WHERE sucursal_id = 1')['id'])['a']);
});
prueba('el menú muestra a cada puesto solo lo suyo', function () use ($entrar) {
    foreach (['caja' => ['caja1234', 6], 'almacen' => ['almacen1234', 5], 'admin' => ['admin1234', 15]] as $quien => [$clave, $n]) {
        $v = $entrar($quien, $clave);
        igual([$quien, $quien === 'admin' ? '/elegir-sucursal' : '/menu'], [$quien, $v('/')['a']]);
        preg_match('~<nav class="opciones".*?</nav>~s', $v('/menu')['pagina'], $m);
        preg_match_all('/href="([^"]+)"/', $m[0], $rutas);
        igual([$quien, $n], [$quien, count($rutas[1])]);
        foreach ($rutas[1] as $r) igual([$r, 200], [$r, $v($r)['codigo']]);
    }
});
prueba('administración cambia de sucursal y nadie más', function () use ($entrar, $trae) {
    $j = $entrar('admin', 'admin1234');
    $p = $j('/elegir-sucursal?volver=/inventario');
    $trae('name="volver" value="/inventario"', $p['pagina']);
    $sello = $p['sello'];
    igual('/inventario', $j('/sucursales/trabajar', ['sello' => $sello, 'sucursal' => '2', 'volver' => '/inventario'])['a']);
    $trae('Inventario de Miraflores', $j('/inventario')['pagina']);
    igual('/', $j('/sucursales/trabajar', ['sello' => $sello, 'sucursal' => '1', 'volver' => '//otro.example'])['a']);
    $c = $entrar('almacen', 'almacen1234');
    igual(403, $c('/sucursales/trabajar', ['sello' => $c('/menu')['sello'], 'sucursal' => '2'])['codigo']);
});
prueba('sin sello no se guarda y el texto se escapa', function () use ($entrar, $trae) {
    $j = $entrar('admin', 'admin1234');
    $sello = $j('/productos')['sello'];
    $n = '<script>' . bin2hex(random_bytes(3));
    $p = ['nombre' => $n, 'categoria' => 'X"><b>', 'precio_compra' => '1', 'precio_venta' => '2', 'proveedor' => '1'];
    $j('/productos', $p);
    igual(null, uno('SELECT id FROM producto WHERE nombre = ?', [$n]));
    $j('/productos', $p + ['sello' => $sello]);
    foreach (['/productos', '/inventario', '/reportes', '/bitacora'] as $r) igual(false, str_contains($j($r)['pagina'], $n));
    $trae(h($n), $j('/productos')['pagina']);
});
prueba('un formulario con un error vuelve con lo que estaba escrito, menos la clave', function () use ($entrar, $trae) {
    $j = $entrar('admin', 'admin1234');
    $r = $j('/personal', ['sello' => $j('/personal')['sello'], 'nombre' => 'Persona Repetida', 'usuario' => 'caja', 'clave' => 'secreta-123', 'rol' => 'cajero', 'sucursal' => '1'], '/personal?editar=');
    igual('/personal?editar=', $r['a']);
    $p = $j($r['a'])['pagina'];
    $trae('Ese usuario ya existe.', $p);
    $trae('value="Persona Repetida"', $p);
    igual(false, str_contains($p, 'secreta-123'));
    igual(false, str_contains($j('/personal')['pagina'], 'Persona Repetida'));
});
prueba('los archivos para Excel traen las tildes y los filtros', function () use ($entrar, $trae) {
    $j = $entrar('admin', 'admin1234');
    $r = $j('/reportes/csv?de=producto');
    igual(true, str_starts_with($r['pagina'], "\u{FEFF}Producto;"));
    $trae('text/csv', $r['cabeceras']);
    $trae('Categoría', $r['pagina']);
    $filas = explode("\n", trim($j('/inventario/csv?buscar=quinua+real')['pagina']));
    igual(2, count($filas));
    igual('/reportes', $j('/reportes/csv?de=nada')['a']);
});
