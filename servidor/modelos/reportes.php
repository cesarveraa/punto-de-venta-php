<?php
declare(strict_types=1);

// Título, columnas y consulta de cada reporte. «:n» es el filtro de fechas y sucursal sobre venta_neta.
const REPORTES = [
    'dia' => ['Por día', ['Día', 'Ventas', 'Importe', 'Ganancia'], '
        SELECT d::date AS dia, count(DISTINCT n.venta_id) AS ventas, coalesce(sum(n.importe), 0) AS importe, coalesce(sum(n.importe - n.costo), 0) AS ganancia
        FROM generate_series(:desde::date, :hasta::date, interval \'1 day\') d
        LEFT JOIN venta_neta n ON n.fecha >= d AND n.fecha < d + interval \'1 day\' AND (:sucursal::int IS NULL OR n.sucursal_id = :sucursal)
        GROUP BY d ORDER BY d'],
    'hora' => ['Por hora', ['Hora', 'Ventas', 'Importe'], '
        SELECT h AS hora, count(DISTINCT n.venta_id) AS ventas, coalesce(sum(n.importe), 0) AS importe
        FROM generate_series(7, 21) h LEFT JOIN venta_neta n ON extract(hour FROM n.fecha) = h AND n.venta_id IS NOT NULL AND :n
        GROUP BY h ORDER BY h'],
    'producto' => ['Por producto', ['Producto', 'Categoría', 'Unidades', 'Importe', 'Ganancia', 'Margen %'], '
        SELECT p.nombre, p.categoria, sum(n.cantidad)::int AS unidades, sum(n.importe) AS importe, sum(n.importe - n.costo) AS ganancia,
               round(sum(n.importe - n.costo) / nullif(sum(n.importe), 0) * 100) AS margen
        FROM venta_neta n JOIN producto p ON p.id = n.producto_id WHERE :n GROUP BY p.id ORDER BY importe DESC, p.nombre'],
    'categoria' => ['Por categoría', ['Categoría', 'Unidades', 'Importe', 'Ganancia'], '
        SELECT p.categoria, sum(n.cantidad)::int AS unidades, sum(n.importe) AS importe, sum(n.importe - n.costo) AS ganancia
        FROM venta_neta n JOIN producto p ON p.id = n.producto_id WHERE :n GROUP BY p.categoria ORDER BY importe DESC'],
    'pago' => ['Por forma de pago', ['Pago', 'Ventas', 'Importe'], '
        SELECT n.pago, count(DISTINCT n.venta_id) AS ventas, sum(n.importe) AS importe
        FROM venta_neta n WHERE :n GROUP BY n.pago ORDER BY importe DESC'],
    'funcionario' => ['Por persona', ['Nombre', 'Sucursal', 'Ventas', 'Importe', 'Por venta'], '
        SELECT f.nombre, s.zona, count(DISTINCT n.venta_id) AS ventas, sum(n.importe) AS importe,
               round(sum(n.importe) / nullif(count(DISTINCT n.venta_id), 0), 2) AS promedio
        FROM venta_neta n JOIN funcionario f ON f.id = n.funcionario_id JOIN sucursal s ON s.id = n.sucursal_id
        WHERE :n GROUP BY f.id, s.id ORDER BY importe DESC'],
    'cliente' => ['Por cliente', ['Cliente', 'CI o NIT', 'Compras', 'Importe'], '
        SELECT c.nombre, c.ci, count(DISTINCT n.venta_id) AS compras, sum(n.importe) AS importe
        FROM venta_neta n JOIN cliente c ON c.ci = n.cliente_ci WHERE :n GROUP BY c.ci ORDER BY importe DESC, c.nombre'],
    'proveedor' => ['Compras por proveedor', ['Proveedor', 'Entregas', 'Unidades', 'Costo', 'A tiempo %'], '
        SELECT v.nombre, count(DISTINCT n.id) AS entregas, sum(x.cantidad)::int AS unidades, sum(x.cantidad * x.costo) AS costo,
               round(100.0 * count(DISTINCT n.id) FILTER (WHERE n.fecha::date <= p.entrega) / count(DISTINCT n.id)) AS a_tiempo
        FROM recepcion n JOIN recepcion_producto x ON x.recepcion_id = n.id JOIN pedido p ON p.id = n.pedido_id JOIN proveedor v ON v.id = p.proveedor_id
        WHERE :p GROUP BY v.id ORDER BY costo DESC'],
    'perdida' => ['Pérdidas de inventario', ['Producto', 'Motivo', 'Unidades', 'Costo'], '
        SELECT p.nombre, n.motivo, -sum(n.cantidad)::int AS unidades, -sum(n.cantidad * p.precio_compra) AS costo
        FROM movimiento n JOIN producto p ON p.id = n.producto_id WHERE n.tipo = \'ajuste\' AND n.cantidad < 0 AND :n GROUP BY p.id, n.motivo ORDER BY costo DESC'],
];

/** Las filas de un reporte entre dos días, en una sucursal o en todas. */
function reporte(string $cual, string $desde, string $hasta, ?int $sucursal): array
{
    $filtro = 'n.fecha >= :desde::date AND n.fecha < :hasta::date + 1 AND (:sucursal::int IS NULL OR %s = :sucursal)';
    $sql = strtr(REPORTES[$cual][2], [':n' => sprintf($filtro, 'n.sucursal_id'), ':p' => sprintf($filtro, 'p.sucursal_id')]);
    return consultar($sql, ['desde' => $desde, 'hasta' => $hasta, 'sucursal' => $sucursal]);
}

/** Las cifras de arriba del reporte. */
function cifras(string $desde, string $hasta, ?int $sucursal): array
{
    return uno(
        'SELECT count(DISTINCT venta_id) AS ventas, coalesce(sum(importe), 0) AS importe, coalesce(sum(importe - costo), 0) AS ganancia,
                coalesce(round(sum(importe) / nullif(count(DISTINCT venta_id), 0), 2), 0) AS promedio,
                coalesce(-sum(importe) FILTER (WHERE venta_id IS NULL), 0) AS devuelto
         FROM venta_neta WHERE fecha >= :desde::date AND fecha < :hasta::date + 1 AND (:sucursal::int IS NULL OR sucursal_id = :sucursal)',
        ['desde' => $desde, 'hasta' => $hasta, 'sucursal' => $sucursal],
    );
}
