<?php
declare(strict_types=1);

// Los botones del menú y quién usa cada uno. También son los títulos de las páginas.
const MENU = [
    '/vender'        => ['Registrar venta', CAJA],
    '/caja'          => ['Mi caja', CAJA],
    '/turnos'        => ['Cajas anteriores', CAJA],
    '/ventas'        => ['Ventas', CAJA],
    '/clientes'      => ['Clientes', CAJA],
    '/inventario'    => ['Inventario', TODOS],
    '/traslados'     => ['Traslados', ALMACEN],
    '/compras/nuevo' => ['Realizar pedido', ALMACEN],
    '/compras'       => ['Pedidos', ALMACEN],
    '/proveedores'   => ['Proveedores', ALMACEN],
    '/productos'     => ['Productos', ADMIN],
    '/personal'      => ['Personal', ADMIN],
    '/sucursales'    => ['Sucursales', ADMIN],
    '/bitacora'      => ['Bitácora', ADMIN],
    '/reportes'      => ['Reportes', ADMIN],
];

// Las secciones que se usan juntas llevan pestañas, para no volver al menú cada vez.
const PESTANAS = [
    ['/vender', '/caja', '/turnos', '/ventas', '/clientes'],
    ['/inventario', '/traslados', '/productos'],
    ['/compras', '/proveedores'],
    ['/personal', '/sucursales', '/bitacora'],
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

/** Las pestañas que ve este puesto en una sección. */
function pestanas(string $seccion, string $rol): array
{
    foreach (PESTANAS as $grupo) if (in_array($seccion, $grupo, true)) {
        $r = array_values(array_filter($grupo, fn($s) => in_array($rol, MENU[$s][1], true)));
        return count($r) > 1 ? $r : [];
    }
    return [];
}

function dibujo(array $p): string
{
    return '<img class="dibujo" src="/dibujos/' . h($p['dibujo']) . '.webp" alt="" width="160" height="160" loading="lazy">';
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
    $seccion = '/' . (explode('/', $ruta)[1] ?? '');
    $aviso = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    escrito('');
    extract($datos);
    $titulo = (MENU[$ruta] ?? MENU[$seccion] ?? ['Entrar'])[0];
    $suelta = false; // Una página suelta pone sus propios paneles sobre el fondo.
    ob_start();
    require __DIR__ . "/../vistas/$vista.php"; // Puede cambiar $titulo y $suelta.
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
