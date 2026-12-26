<?php
// Crea la primera sucursal y la cuenta de administración, para empezar sin los datos de ejemplo.
// Se usa una sola vez: docker compose exec web php /tienda/servidor/primera-cuenta.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;
date_default_timezone_set('America/La_Paz');
require __DIR__ . '/cargar.php';

function preguntar(string $que, bool $oculto = false): string
{
    echo "$que: ";
    $oculto = $oculto && stream_isatty(STDIN);
    if ($oculto) system('stty -echo');
    $r = trim((string) fgets(STDIN));
    if ($oculto) { system('stty echo'); echo "\n"; }
    return $r;
}

try {
    if (uno('SELECT 1 FROM funcionario')) throw new Aviso('Ya hay cuentas. Las demás se crean en Personal.');
    $zona = texto(preguntar('Zona de la primera sucursal'), 'Escribe la zona.', 40);
    $nombre = texto(preguntar('Tu nombre'), 'Escribe el nombre.');
    $usuario = preguntar('Usuario');
    if (!preg_match('/^[a-z0-9._-]{3,30}$/', $usuario)) throw new Aviso('El usuario va en minúsculas, sin espacios y con 3 letras o más.');
    $clave = cifrar(preguntar('Clave (8 caracteres o más)', true));
    transaccion(function () use ($zona, $nombre, $usuario, $clave) {
        $s = uno('INSERT INTO sucursal (zona) VALUES (?) RETURNING id', [$zona])['id'];
        $f = uno("INSERT INTO funcionario (usuario, nombre, rol, sucursal_id, clave) VALUES (?, ?, 'administrador', ?, ?) RETURNING id", [$usuario, $nombre, $s, $clave]);
        anotar($f, 'Personal', "Creó la primera cuenta, en $zona");
    });
    echo "Listo. Entra con el usuario $usuario.\n";
} catch (Aviso $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
