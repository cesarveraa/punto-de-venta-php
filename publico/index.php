<?php
// La única entrada: revisa la sesión y los permisos, y pasa la petición a quien corresponda.
declare(strict_types=1);

date_default_timezone_set(getenv('ZONA_HORARIA') ?: 'America/La_Paz');
require __DIR__ . '/../servidor/cargar.php';

$ruta = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . $ruta) && $ruta !== '/index.php') return false;

header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
abrirSesion();

$metodo = $_SERVER['REQUEST_METHOD'] === 'POST' ? 'POST' : 'GET';
if ($metodo === 'POST' && !traeSello()) ir('/', 'La página estuvo abierta mucho tiempo. Vuelve a intentarlo.', true);

try {
    if (!$yo = yo()) {
        if ($metodo === 'POST' && $ruta === '/entrar') {
            $f = entrar(campo('usuario'), campo('clave')) ?? throw new Aviso('El usuario o la clave no coinciden.');
            session_regenerate_id(true);
            $_SESSION['funcionario'] = $f['id'];
            ir('/');
        }
        if ($ruta !== '/') ir('/');
        mostrar('entrar');
        return;
    }
    if ($metodo === 'POST' && $ruta === '/salir') {
        session_unset();
        session_regenerate_id(true);
        ir('/');
    }
    // Administración primero elige con qué sucursal trabaja.
    if ($ruta === '/') ir($yo['rol'] === 'administrador' && !isset($_SESSION['sucursal']) && count(sucursales()) > 1 ? '/elegir-sucursal' : '/menu');

    [$puestos, $accion, $numeros] = atender($metodo, $ruta) ?? [[], null, []];
    if (!$accion || !in_array($yo['rol'], $puestos, true)) {
        http_response_code($accion ? 403 : 404);
        mostrar('nada', ['prohibido' => (bool) $accion]);
        return;
    }
    $accion($yo, ...$numeros);
} catch (Aviso $e) {
    if ($metodo === 'GET' || !yo()) ir('/', $e->getMessage(), true);
    // Vuelve al formulario con el mensaje y con lo que ya estaba escrito, menos las claves.
    $_SESSION['escrito'] = array_diff_key($_POST, array_flip(['sello', 'clave', 'actual', 'nueva', 'repetida']));
    $de = parse_url($_SERVER['HTTP_REFERER'] ?? '') ?: [];
    $esDeAqui = isset($de['host']) && $de['host'] . (isset($de['port']) ? ":{$de['port']}" : '') === ($_SERVER['HTTP_HOST'] ?? '');
    ir($esDeAqui ? ($de['path'] ?? '/') . (isset($de['query']) ? "?{$de['query']}" : '') : '/', $e->getMessage(), true);
} catch (Throwable $e) {
    // El detalle queda en el registro del servidor. La página no usa la base, por si es la que falló.
    error_log((string) $e);
    while (ob_get_level()) ob_end_clean();
    http_response_code(500);
    require __DIR__ . '/../vistas/fallo.php';
}
