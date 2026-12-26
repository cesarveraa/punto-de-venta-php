<?php
declare(strict_types=1);

foreach (['base', 'sesion', 'pagina', 'rutas'] as $f) require __DIR__ . "/$f.php";
foreach (glob(__DIR__ . '/modelos/*.php') as $f) require $f;
