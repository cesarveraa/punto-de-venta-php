<?php
declare(strict_types=1);

const MENU = [
    '/vender'     => ['Vender', CAJA],
    '/caja'       => ['Caja', CAJA],
    '/ventas'     => ['Ventas', CAJA],
    '/clientes'   => ['Clientes', CAJA],
    '/inventario' => ['Inventario', TODOS],
    '/compras'    => ['Compras', ALMACEN],
    '/productos'  => ['Productos', ADMIN],
    '/reportes'   => ['Reportes', ADMIN],
    '/personal'   => ['Administración', ADMIN],
];

// Secciones del menú que tienen varias páginas.
const PESTANAS = [
    '/caja'       => ['/caja' => 'Mi caja', '/turnos' => 'Cajas anteriores'],
    '/inventario' => ['/inventario' => 'Existencias', '/traslados' => 'Traslados'],
    '/compras'    => ['/compras' => 'Pedidos', '/proveedores' => 'Proveedores'],
    '/personal'   => ['/personal' => 'Personal', '/sucursales' => 'Sucursales', '/bitacora' => 'Bitácora'],
];

function h(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function bs(string|float|int $monto): string
{
    return number_format((float) $monto, 2, ',', '.') . "\u{A0}Bs";
}

/** Un monto para corregirlo en un campo, escrito como en el resto de las páginas. */
function conComa(?string $monto): string
{
    return str_replace('.', ',', (string) $monto);
}

function dia(string $fecha): string
{
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $d = new DateTimeImmutable($fecha);
    return $d->format('j') . "\u{A0}" . $meses[(int) $d->format('n') - 1] . ($d->format('Y') === date('Y') ? '' : "\u{A0}" . $d->format('Y'));
}

function hora(string $fecha): string
{
    return (new DateTimeImmutable($fecha))->format('H:i');
}

function plural(int $n, string $uno, string $varios): string
{
    return number_format($n, 0, ',', '.') . ' ' . ($n === 1 ? $uno : $varios);
}

/** La sección del menú a la que pertenece una dirección. */
function seccion(string $ruta): string
{
    $s = '/' . (explode('/', $ruta)[1] ?? '');
    foreach (PESTANAS as $madre => $hijas) if (isset($hijas[$s])) return $madre;
    return $s;
}

/** La misma página con otros filtros. */
function enlace(array $cambios, string $ruta = ''): string
{
    $q = http_build_query(array_filter([...$_GET, ...$cambios], fn($v) => $v !== null && $v !== ''));
    return h($ruta . ($q === '' ? ($ruta === '' ? '?' : '') : "?$q"));
}

/** Si lo contado en una caja coincide con lo que debería haber. */
function cuadre(?string $diferencia): string
{
    $d = (float) $diferencia;
    return match (true) {
        $d === 0.0 => '<span class="estado bien">Cuadra</span>',
        $d < 0 => '<span class="estado cero">Falta ' . bs(-$d) . '</span>',
        default => '<span class="estado poco">Sobra ' . bs($d) . '</span>',
    };
}

/** Si queda poco de un producto. */
function nivel(array $p): string
{
    return match (true) {
        $p['cantidad'] === 0 => '<span class="estado cero">Agotado</span>',
        $p['cantidad'] <= $p['minimo'] => '<span class="estado poco">Por acabarse</span>',
        default => 'Bien',
    };
}

function opciones(array $lista, mixed $elegida): string
{
    $r = '';
    foreach ($lista as $valor => $nombre) {
        $r .= '<option value="' . h($valor) . '"' . ((string) $valor === (string) $elegida ? ' selected' : '') . '>' . h($nombre) . '</option>';
    }
    return $r;
}

/** Lo que la persona ya había escrito, si el formulario volvió con un problema. */
function escrito(string $campo, mixed $defecto = ''): mixed
{
    static $antes;
    if ($antes === null) {
        $antes = $_SESSION['escrito'] ?? [];
        unset($_SESSION['escrito']);
    }
    return $antes[$campo] ?? $defecto;
}

function mostrar(string $vista, array $datos = []): void
{
    $yo = yo();
    $ruta = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
    $seccion = seccion($ruta);
    $aviso = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    escrito('');
    extract($datos);
    $titulo = MENU[$seccion][0] ?? 'Entrar';
    ob_start();
    require __DIR__ . "/../vistas/$vista.php"; // Puede cambiar $titulo.
    $contenido = ob_get_clean();
    require __DIR__ . '/../vistas/marco.php';
}

/** Deja solo las filas de esta página y arma los botones. Las consultas traen una fila de más para saber si hay otra. */
function paginar(array &$filas, int $pagina, int $porPagina): string
{
    $mas = count($filas) > $porPagina;
    $filas = array_slice($filas, 0, $porPagina);
    if ($pagina === 1 && !$mas) return '';
    return '<nav class="paginas" aria-label="Páginas">'
        . ($pagina > 1 ? '<a class="boton suave" href="' . enlace(['pagina' => $pagina - 1]) . '">Anterior</a>' : '')
        . "<span>Página $pagina</span>"
        . ($mas ? '<a class="boton suave" href="' . enlace(['pagina' => $pagina + 1]) . '">Siguiente</a>' : '')
        . '</nav>';
}

function ir(string $a, ?string $aviso = null, bool $mal = false): never
{
    if ($aviso !== null) $_SESSION['aviso'] = [$aviso, $mal];
    header('Location: ' . $a, true, 303);
    exit;
}

function json(mixed $datos): never
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

/** Descarga una tabla que Excel abre directamente. */
function csv(string $nombre, array $columnas, array $filas): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"$nombre.csv\"");
    $f = fopen('php://output', 'w');
    fwrite($f, "\u{FEFF}"); // Sin esta marca, Excel muestra mal las tildes.
    fputcsv($f, $columnas, ';', '"', '');
    foreach ($filas as $fila) fputcsv($f, array_map(celda(...), array_values($fila)), ';', '"', '');
    exit;
}

/** Decimales con coma, y nada que la hoja de cálculo pueda ejecutar como fórmula. */
function celda(mixed $v): string
{
    $t = (string) $v;
    if (preg_match('/^-?\d+\.\d+$/', $t)) return str_replace('.', ',', $t);
    return !is_numeric($t) && preg_match('/^[=+\-@\t\r]/', $t) ? "'$t" : $t;
}
