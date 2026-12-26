<?php
// Necesita la base con los datos de ejemplo, y los cambia. Si WEB tiene una dirección, también prueba las páginas.
declare(strict_types=1);

date_default_timezone_set('America/La_Paz');
require __DIR__ . '/../servidor/cargar.php';
require __DIR__ . '/apoyo.php';

foreach (glob(__DIR__ . '/casos/*.php') as $caso) {
    if (str_ends_with($caso, 'web.php') && !getenv('WEB')) continue;
    echo "\n" . basename($caso, '.php') . "\n";
    require $caso;
}

echo $fallos ? "\nFallaron $fallos de $hechas\n" : "\nTodo bien: $hechas pruebas\n";
exit($fallos ? 1 : 0);
