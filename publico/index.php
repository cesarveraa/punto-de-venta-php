<?php
declare(strict_types=1);

date_default_timezone_set(getenv('ZONA_HORARIA') ?: 'America/La_Paz');
require __DIR__ . '/../src/base.php';
require __DIR__ . '/../src/tienda.php';
require __DIR__ . '/../src/pagina.php';

$ruta = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . $ruta) && $ruta !== '/index.php') return false;

header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
session_name('caja');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true, 'cookie_secure' => !empty($_SERVER['HTTPS'])]);

// Qué puesto puede abrir cada sección. El orden es el del menú.
const SECCIONES = [
    '/vender'     => ['Vender', ['cajero', 'administrador']],
    '/ventas'     => ['Ventas', ['cajero', 'administrador']],
    '/inventario' => ['Inventario', ['operativo', 'cajero', 'administrador']],
    '/pedidos'    => ['Pedidos', ['operativo', 'administrador']],
    '/productos'  => ['Productos', ['administrador']],
    '/personal'   => ['Personal', ['administrador']],
    '/resumen'    => ['Resumen', ['administrador']],
];

$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = $_SESSION['funcionario'] ?? null;
// Se lee en cada visita: si la cuenta se desactiva, deja de funcionar al instante.
$yo = $id ? uno('SELECT f.*, s.zona FROM funcionario f JOIN sucursal s ON s.id = f.sucursal_id WHERE f.id = ? AND f.activo', [$id]) : null;

if ($post && !hash_equals($_SESSION['sello'] ?? '', is_string($_POST['sello'] ?? null) ? $_POST['sello'] : '-')) {
    ir('/', 'La página estuvo abierta mucho tiempo. Vuelve a intentarlo.', true);
}

if (!$yo) {
    if ($post && $ruta === '/entrar') {
        $f = entrar((string) ($_POST['usuario'] ?? ''), (string) ($_POST['clave'] ?? ''));
        if (!$f) ir('/', 'El usuario o la clave no coinciden.', true);
        session_regenerate_id(true);
        $_SESSION['funcionario'] = $f['id'];
        ir('/');
    }
    if ($ruta !== '/') ir('/');
    mostrar('entrar', ['yo' => null]);
    return;
}

if ($ruta === '/salir' && $post) {
    session_unset();
    session_regenerate_id(true);
    ir('/');
}

$mias = array_filter(SECCIONES, fn($s) => in_array($yo['rol'], $s[1], true));
$seccion = '/' . (explode('/', $ruta)[1] ?? '');
if ($ruta === '/') ir(array_key_first($mias));
if (!isset($mias[$seccion])) {
    http_response_code(isset(SECCIONES[$seccion]) ? 403 : 404);
    mostrar('nada', ['yo' => $yo, 'mias' => $mias, 'seccion' => '', 'prohibido' => isset(SECCIONES[$seccion])]);
    return;
}

$tienda = (int) $yo['sucursal_id'];
$ver = fn(string $vista, array $d = []) => mostrar($vista, $d + ['yo' => $yo, 'mias' => $mias, 'seccion' => $seccion]);
$campo = fn(string $n) => is_string($_POST[$n] ?? null) ? $_POST[$n] : '';

try {
    switch (($post ? 'POST ' : 'GET ') . $ruta) {
        case 'GET /vender':
            $ver('vender', ['productos' => catalogo($tienda)]);
            break;
        case 'POST /vender':
            $lista = is_array($_POST['lista'] ?? null) ? $_POST['lista'] : [];
            $v = vender($yo, $lista, $campo('pago'), $campo('recibido'), $campo('ci'), $campo('cliente'));
            ir("/ventas/ticket?n=$v&nueva=1");
        case 'GET /ventas':
            $dia = fecha($_GET['dia'] ?? null) ?? date('Y-m-d');
            $ver('ventas', ['dia' => $dia, 'ventas' => ventasDelDia($tienda, $dia)]);
            break;
        case 'GET /ventas/ticket':
            $v = venta((int) ($_GET['n'] ?? 0), $yo);
            if (!$v) ir('/ventas', 'No existe esa venta en tu sucursal.', true);
            $ver('ticket', ['v' => $v, 'nueva' => isset($_GET['nueva'])]);
            break;
        case 'POST /ventas/anular':
            if ($yo['rol'] !== 'administrador') throw new Aviso('Solo administración puede anular una venta.');
            anular((int) $campo('venta'), $tienda);
            ir('/ventas/ticket?n=' . (int) $campo('venta'), 'Venta anulada. Los productos volvieron al inventario.');
        case 'GET /inventario':
            $ver('inventario', ['productos' => catalogo($tienda)]);
            break;
        case 'POST /inventario':
            if ($yo['rol'] === 'cajero') throw new Aviso('Desde caja solo se puede consultar el inventario.');
            contar($tienda, entero($campo('producto'), 1, 'Ese producto no existe.'),
                entero($campo('cantidad'), 0, 'La cantidad va en unidades enteras.'), entero($campo('minimo'), 0, 'El mínimo va en unidades enteras.'));
            ir('/inventario', 'Inventario guardado.');
        case 'GET /pedidos':
            $ver('pedidos', ['pedidos' => pedidos($tienda), 'productos' => catalogo($tienda), 'elegido' => (int) ($_GET['producto'] ?? 0)]);
            break;
        case 'POST /pedidos':
            pedir($yo, entero($campo('producto'), 1, 'Elige un producto.'), entero($campo('cantidad'), 1, 'Escribe cuántas unidades.'), fecha($campo('entrega')));
            ir('/pedidos', 'Pedido registrado.');
        case 'POST /pedidos/cerrar':
            cerrarPedido((int) $campo('pedido'), $tienda, $campo('estado'));
            ir('/pedidos', $campo('estado') === 'entregado' ? 'Pedido recibido. El inventario ya lo incluye.' : 'Pedido cancelado.');
        case 'GET /productos':
            $ver('productos', ['productos' => catalogo($tienda), 'proveedores' => consultar('SELECT * FROM proveedor ORDER BY nombre'),
                'p' => uno('SELECT * FROM producto WHERE id = ?', [(int) ($_GET['editar'] ?? 0)])]);
            break;
        case 'POST /productos':
            guardarProducto($_POST);
            ir('/productos', 'Producto guardado.');
        case 'GET /personal':
            $ver('personal', ['sucursales' => consultar('SELECT * FROM sucursal ORDER BY zona'),
                'personal' => consultar('SELECT f.*, s.zona FROM funcionario f JOIN sucursal s ON s.id = f.sucursal_id ORDER BY NOT f.activo, f.nombre')]);
            break;
        case 'POST /personal':
            agregarFuncionario($_POST);
            ir('/personal', 'Persona agregada.');
        case 'POST /personal/activar':
            activarFuncionario((int) $campo('id'), $campo('activo') === '1', (int) $yo['id']);
            ir('/personal', 'Cambio guardado.');
        case 'GET /resumen':
            $ver('resumen', resumen($tienda) + ['productos' => catalogo($tienda)]);
            break;
        default:
            http_response_code(404);
            $ver('nada', ['prohibido' => false]);
    }
} catch (Aviso $e) {
    ir($seccion, $e->getMessage(), true);
}
