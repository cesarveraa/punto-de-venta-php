<?php
declare(strict_types=1);

/** Problema que la persona puede resolver: se muestra tal cual en pantalla. */
class Aviso extends RuntimeException {}

function bd(): PDO
{
    static $pdo;
    return $pdo ??= (function () {
        $e = fn(string $n, string $defecto) => getenv($n) ?: $defecto;
        $pdo = new PDO(
            sprintf('pgsql:host=%s;port=%s;dbname=%s', $e('BD_SERVIDOR', 'localhost'), $e('BD_PUERTO', '5432'), $e('BD_NOMBRE', 'tienda')),
            $e('BD_USUARIO', 'tienda'),
            getenv('BD_CLAVE') ?: '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC],
        );
        $pdo->exec("SET TIME ZONE '" . date_default_timezone_get() . "'");
        return $pdo;
    })();
}

function consultar(string $sql, array $datos = []): array
{
    $c = bd()->prepare($sql);
    $c->execute($datos);
    return $c->fetchAll();
}

function uno(string $sql, array $datos = []): ?array
{
    return consultar($sql, $datos)[0] ?? null;
}

/** Hace todo o nada. */
function transaccion(callable $f): mixed
{
    bd()->beginTransaction();
    try {
        $r = $f();
        bd()->commit();
        return $r;
    } catch (Throwable $e) {
        bd()->rollBack();
        throw $e;
    }
}

function esErrorBd(PDOException $e, string $codigo): bool
{
    return ($e->errorInfo[0] ?? '') === $codigo;
}

/** Convierte «12,50» o «12.5» en centavos. */
function centavos(string $monto): int
{
    $m = str_replace(',', '.', trim($monto));
    if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $m)) throw new Aviso('Escribe el monto con números, por ejemplo 12,50.');
    [$bs, $c] = explode('.', $m) + [1 => ''];
    return (int) $bs * 100 + (int) str_pad($c, 2, '0');
}

function decimal(int $centavos): string
{
    return sprintf('%d.%02d', intdiv($centavos, 100), $centavos % 100);
}

function entero(mixed $v, int $min, string $aviso): int
{
    $n = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => 1_000_000]]);
    if ($n === false) throw new Aviso($aviso);
    return $n;
}

function texto(mixed $v, string $aviso, int $max = 80): string
{
    $t = is_string($v) ? trim($v) : '';
    if ($t === '' || mb_strlen($t) > $max) throw new Aviso($aviso);
    return $t;
}

function fecha(mixed $v): ?string
{
    $d = is_string($v) ? DateTimeImmutable::createFromFormat('!Y-m-d', $v) : false;
    return $d && $d->format('Y-m-d') === $v ? $v : null;
}
