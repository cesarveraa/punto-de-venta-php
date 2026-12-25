<?php
declare(strict_types=1);

function h(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function bs(string|float $monto): string
{
    return number_format((float) $monto, 2, ',', '.') . ' Bs';
}

function dia(string $fecha): string
{
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $d = new DateTimeImmutable($fecha);
    return $d->format('j') . ' ' . $meses[(int) $d->format('n') - 1];
}

function hora(string $fecha): string
{
    return (new DateTimeImmutable($fecha))->format('H:i');
}

/** Campo oculto que demuestra que el formulario salió de esta página. */
function sello(): string
{
    $_SESSION['sello'] ??= bin2hex(random_bytes(24));
    return '<input type="hidden" name="sello" value="' . $_SESSION['sello'] . '">';
}

function mostrar(string $vista, array $datos = []): void
{
    extract($datos);
    $aviso = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    require __DIR__ . '/../vistas/marco.php';
}

function ir(string $a, ?string $aviso = null, bool $mal = false): never
{
    if ($aviso !== null) $_SESSION['aviso'] = [$aviso, $mal];
    header('Location: ' . $a, true, 303);
    exit;
}
