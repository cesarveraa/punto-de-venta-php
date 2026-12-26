<?php
declare(strict_types=1);

// Billetes y monedas, en centavos.
const PIEZAS = [
    'Billetes' => [20000, 10000, 5000, 2000, 1000],
    'Monedas' => [500, 200, 100, 50, 20, 10],
];

/** La caja que tengo abierta en esta sucursal. Al bloquearla, nadie la cierra hasta que termine la operación. */
function turnoAbierto(array $yo, bool $bloquear = false): ?array
{
    return uno(
        'SELECT * FROM turno WHERE funcionario_id = ? AND sucursal_id = ? AND cerrado IS NULL' . ($bloquear ? ' FOR SHARE' : ''),
        [$yo['id'], $yo['sucursal_id']],
    );
}

function abrirTurno(array $yo, string $fondo): int
{
    try {
        return uno('INSERT INTO turno (sucursal_id, funcionario_id, fondo) VALUES (?, ?, ?) RETURNING id',
            [$yo['sucursal_id'], $yo['id'], decimal(centavos($fondo))])['id'];
    } catch (PDOException $e) {
        if (!esErrorBd($e, '23505')) throw $e;
        $t = uno('SELECT s.zona FROM turno t JOIN sucursal s ON s.id = t.sucursal_id WHERE t.funcionario_id = ? AND t.cerrado IS NULL', [$yo['id']]);
        throw new Aviso("Ya tienes una caja abierta en {$t['zona']}. Ciérrala antes de abrir otra.");
    }
}

/** Anota efectivo que entra o sale sin ser una venta: cambio, compras chicas, retiros para el banco. */
function moverEfectivo(array $yo, string $tipo, string $monto, string $motivo): void
{
    if (!in_array($tipo, ['ingreso', 'retiro'], true)) throw new Aviso('Elige si el efectivo entra o sale.');
    $c = centavos($monto);
    if ($c === 0) throw new Aviso('El monto tiene que ser mayor que cero.');
    $motivo = texto($motivo, 'Escribe para qué fue.', 100);
    transaccion(function () use ($yo, $tipo, $c, $motivo) {
        $t = uno('SELECT id FROM turno WHERE funcionario_id = ? AND sucursal_id = ? AND cerrado IS NULL FOR UPDATE', [$yo['id'], $yo['sucursal_id']])
            ?? throw new Aviso('Abre tu caja primero.');
        if ($tipo === 'retiro' && !uno('SELECT 1 FROM turno_cuenta WHERE turno_id = ? AND en_caja >= ?', [$t['id'], decimal($c)])) {
            throw new Aviso('No hay tanto efectivo en la caja.');
        }
        consultar('INSERT INTO turno_efectivo (turno_id, monto, motivo) VALUES (?, ?, ?)', [$t['id'], ($tipo === 'retiro' ? '-' : '') . decimal($c), $motivo]);
    });
}

/**
 * Cierra la caja con lo que se contó. Devuelve el número del turno.
 *
 * @param array<int|string, mixed> $piezas cuántos billetes o monedas hay de cada valor
 */
function cerrarTurno(array $yo, array $piezas, string $nota): int
{
    $contado = 0;
    foreach (array_merge(...array_values(PIEZAS)) as $valor) {
        $n = $piezas[$valor] ?? '';
        $contado += $valor * ($n === '' ? 0 : entero($n, 0, 'Revisa cuántos billetes y monedas hay.'));
    }
    if ($contado > 9_999_999_99) throw new Aviso('Revisa cuántos billetes y monedas hay.');
    $nota = opcional($nota, 'La nota es demasiado larga.', 200);
    return transaccion(function () use ($yo, $contado, $nota) {
        $t = uno('SELECT id FROM turno WHERE funcionario_id = ? AND sucursal_id = ? AND cerrado IS NULL FOR UPDATE', [$yo['id'], $yo['sucursal_id']])
            ?? throw new Aviso('No tienes una caja abierta.');
        consultar(
            'UPDATE turno SET cerrado = now(), contado = ?, nota = ?, esperado = (SELECT en_caja FROM turno_cuenta WHERE turno_id = turno.id) WHERE id = ?',
            [decimal($contado), $nota, $t['id']],
        );
        return $t['id'];
    });
}

/** Un turno con todas sus cuentas. Caja solo ve los suyos. */
function turno(array $yo, int $id): ?array
{
    $t = uno(
        'SELECT t.*, c.*, t.contado - t.esperado AS diferencia, f.nombre AS cajero, s.zona
         FROM turno t JOIN turno_cuenta c ON c.turno_id = t.id JOIN funcionario f ON f.id = t.funcionario_id JOIN sucursal s ON s.id = t.sucursal_id
         WHERE t.id = ? AND t.sucursal_id = ?',
        [$id, $yo['sucursal_id']],
    );
    if (!$t || ($yo['rol'] !== 'administrador' && $t['funcionario_id'] !== $yo['id'])) return null;
    $t['movimientos'] = consultar('SELECT * FROM turno_efectivo WHERE turno_id = ? ORDER BY id', [$id]);
    return $t;
}

function turnos(array $yo, int $pagina, int $porPagina = 30, bool $cerrados = false): array
{
    [$donde, $datos] = donde([
        't.sucursal_id = ?' => $yo['sucursal_id'],
        't.funcionario_id = ?' => $yo['rol'] === 'administrador' ? null : $yo['id'],
        '(t.cerrado IS NOT NULL) = ?' => $cerrados ? 'true' : null,
    ]);
    return consultar(
        "SELECT t.*, c.ventas, c.efectivo + c.tarjeta + c.qr AS vendido, t.contado - t.esperado AS diferencia, f.nombre AS cajero
         FROM turno t JOIN turno_cuenta c ON c.turno_id = t.id JOIN funcionario f ON f.id = t.funcionario_id
         $donde ORDER BY t.id DESC LIMIT ? OFFSET ?",
        [...$datos, $porPagina + 1, ($pagina - 1) * $porPagina],
    );
}
