<?php
declare(strict_types=1);

// Lo que llega en la petición, siempre como texto.

function campo(string $n): string
{
    return is_string($_POST[$n] ?? null) ? $_POST[$n] : '';
}

function filtro(string $n): string
{
    return is_string($_GET[$n] ?? null) ? $_GET[$n] : '';
}

function pagina(): int
{
    return max(1, min(10_000, (int) filtro('pagina')));
}

/** @return array{desde: string, hasta: string, cajero: ?int, pago: string, buscar: string, estado: string} */
function filtrosDeVentas(): array
{
    return [
        'desde' => fecha(filtro('desde')) ?? date('Y-m-d'),
        'hasta' => fecha(filtro('hasta')) ?? date('Y-m-d'),
        'cajero' => (int) filtro('cajero') ?: null,
        'pago' => filtro('pago'),
        'buscar' => filtro('buscar'),
        'estado' => filtro('estado'),
    ];
}

/** Días y sucursal de un reporte. Sin fechas, los últimos 14 días. @return array{string, string, ?int} */
function rango(): array
{
    $hasta = fecha(filtro('hasta')) ?? date('Y-m-d');
    $desde = fecha(filtro('desde')) ?? date('Y-m-d', strtotime("$hasta -13 days"));
    if ($desde > $hasta) [$desde, $hasta] = [$hasta, $desde];
    // Un año como mucho, para no pedir de más.
    $desde = max($desde, date('Y-m-d', strtotime("$hasta -365 days")));
    return [$desde, $hasta, (int) filtro('sucursal') ?: null];
}

function cajeros(int $sucursal): array
{
    return array_column(
        consultar('SELECT DISTINCT f.id, f.nombre FROM funcionario f JOIN turno t ON t.funcionario_id = f.id WHERE t.sucursal_id = ? ORDER BY f.nombre', [$sucursal]),
        'nombre',
        'id',
    );
}

function noEsta(string $aviso, string $volver): never
{
    ir($volver, $aviso, true);
}

/** Busca quién atiende una dirección. Devuelve sus puestos, la acción y los números de la dirección. */
function atender(string $metodo, string $ruta): ?array
{
    static $rutas;
    $rutas ??= array_merge(...array_map(fn($a) => require $a, glob(__DIR__ . '/controladores/*.php')));
    foreach ($rutas as $clave => [$puestos, $accion]) {
        [$m, $patron] = explode(' ', $clave);
        if ($m === $metodo && preg_match('~^' . str_replace('#', '(\d{1,9})', $patron) . '$~', $ruta, $n)) {
            return [$puestos, $accion, array_map(intval(...), array_slice($n, 1))];
        }
    }
    return null;
}
