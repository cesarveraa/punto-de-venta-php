<?php
// Lo que usan todas las pruebas.
declare(strict_types=1);

$fallos = 0;
$hechas = 0;

function prueba(string $que, callable $f): void
{
    global $fallos, $hechas;
    $hechas++;
    try {
        $f();
        echo "bien   $que\n";
    } catch (Throwable $e) {
        $fallos++;
        $linea = $e->getLine();
        foreach ($e->getTrace() as $t) if (str_contains($t['file'] ?? '', '/casos/')) { $linea = basename($t['file']) . ':' . $t['line']; break; }
        echo "FALLA  $que: {$e->getMessage()} ($linea)\n";
    }
}

function igual(mixed $espero, mixed $hay): void
{
    if ($espero !== $hay) throw new Exception('esperaba ' . var_export($espero, true) . ' y hay ' . var_export($hay, true));
}

/** La acción tiene que terminar en un aviso que contenga ese texto. */
function avisa(string $parte, callable $f): void
{
    try {
        $f();
    } catch (Aviso $e) {
        if (str_contains($e->getMessage(), $parte)) return;
        throw new Exception("esperaba «{$parte}» y avisó «{$e->getMessage()}»");
    }
    throw new Exception("no avisó «{$parte}»");
}

function persona(string $usuario): array
{
    return uno('SELECT f.id, f.usuario, f.nombre, f.rol, f.sucursal_id, s.zona FROM funcionario f JOIN sucursal s ON s.id = f.sucursal_id WHERE f.usuario = ?', [$usuario]);
}

function stock(int $producto, int $sucursal = 1): int
{
    return uno('SELECT cantidad FROM inventario WHERE producto_id = ? AND sucursal_id = ?', [$producto, $sucursal])['cantidad'];
}

/** Deja el stock de un producto en una cantidad conocida. */
function poner(int $producto, int $cantidad, int $sucursal = 1): void
{
    uno('SELECT contar(?, ?, ?, 1, ?)', [$sucursal, $producto, $cantidad, 'Conteo']);
}

/** La misma persona, con una caja recién abierta. */
function conCaja(string $usuario, string $fondo = '100'): array
{
    $yo = persona($usuario);
    if (turnoAbierto($yo)) cerrarTurno($yo, [], '');
    abrirTurno($yo, $fondo);
    return $yo;
}

function enCaja(array $yo): string
{
    return uno('SELECT en_caja FROM turno_cuenta WHERE turno_id = ?', [turnoAbierto($yo)['id']])['en_caja'];
}

/** Corre lo mismo varias veces a la vez, en procesos distintos, y suma lo que devuelve cada uno. Ninguno puede terminar en error. */
function aLaVez(int $veces, string $codigo): int
{
    $inicio = 'date_default_timezone_set("America/La_Paz"); require "' . __DIR__ . '/../servidor/cargar.php"; require "' . __FILE__ . '"; ';
    $p = [];
    for ($i = 0; $i < $veces; $i++) $p[] = popen(PHP_BINARY . ' -r ' . escapeshellarg($inicio . $codigo), 'r');
    $suma = array_sum(array_map(fn($x) => (int) stream_get_contents($x), $p));
    if (array_filter(array_map(pclose(...), $p))) throw new Exception('uno de los procesos terminó en error');
    return $suma;
}
