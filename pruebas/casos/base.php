<?php
prueba('los montos se leen con coma o punto', function () {
    igual([1250, 1250, 1205, 700], array_map(centavos(...), ['12,50', '12.5', '12.05', '7']));
    foreach (['', '-1', '1.234', '1e3', 'diez'] as $m) avisa('monto', fn() => centavos($m));
});
prueba('las cantidades vacías no cuentan y las raras se rechazan', function () {
    igual([2 => 4, 7 => 1], cantidades(['7' => '1', '2' => '4', '3' => '', '5' => '0']));
    igual([], cantidades('nada'));
    foreach (['-1', '1.5', 'x', ['1']] as $n) avisa('enteras', fn() => cantidades(['1' => $n]));
    avisa('no existe', fn() => cantidades(['x' => '1']));
});
prueba('el archivo para Excel no ejecuta fórmulas', function () {
    igual(["'=1+1", "'@SUMA(A1)", '-3', '12,50', 'Té'], array_map(celda(...), ['=1+1', '@SUMA(A1)', -3, '12.50', 'Té']));
});
prueba('buscar «%» no trae todo', function () {
    igual([], productos('%', '', null, false));
    igual(1, count(productos('marraqueta', '', null, false)));
});
