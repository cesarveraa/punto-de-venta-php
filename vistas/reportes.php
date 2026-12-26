<?php
$titulo = 'Reportes';
$hoy = date('Y-m-d');
$atajos = ['Hoy' => $hoy, '7 días' => date('Y-m-d', strtotime('-6 days')), '14 días' => date('Y-m-d', strtotime('-13 days')), '30 días' => date('Y-m-d', strtotime('-29 days')), 'Este mes' => date('Y-m-01')];
$margen = $c['importe'] > 0 ? round($c['ganancia'] / $c['importe'] * 100) : 0;
$barras = function (array $filas, callable $etiqueta, callable $detalle): void {
    $tope = max(1, ...array_map(floatval(...), array_column($filas, 'importe'))); ?>
    <ol class="barras<?= count($filas) > 31 ? ' muchas' : '' ?>" data-tope="<?= bs($tope) ?>">
      <?php foreach ($filas as $f): ?>
      <li tabindex="0"><span class="globo"><?= $detalle($f) ?></span><i style="height:<?= max(0, round($f['importe'] / $tope * 100, 1)) ?>%"></i><small><?= $etiqueta($f) ?></small>
      <?php endforeach ?>
    </ol>
<?php };
$bajar = fn(string $cual) => '<a class="bajar" href="' . enlace(['de' => $cual], '/reportes/csv') . '">Descargar para Excel</a>';
// Tabla con una barra proporcional al importe detrás de la primera columna.
$tabla = function (string $cual, string $mide, array $formatos, int $cuantas = 10) use ($filas, $bajar): void {
    $todas = $filas[$cual];
    if (!$todas) { echo '<p>No hay datos en esos días.</p>'; return; }
    $tope = max(1, ...array_map(floatval(...), array_column($todas, $mide))); ?>
    <div class="tabla"><table>
      <thead><tr><?php foreach (REPORTES[$cual][1] as $i => $col): ?><th<?= $formatos[$i] === 't' ? '' : ' class="n"' ?>><?= h($col) ?><?php endforeach ?></thead>
      <tbody><?php foreach (array_slice($todas, 0, $cuantas) as $f): ?><tr>
        <?php foreach (array_values($f) as $i => $v): ?><td<?= $formatos[$i] === 't' ? '' : ' class="n"' ?>><?= match ($formatos[$i]) { 'b' => bs($v ?? 0), '%' => $v === null ? '' : "$v %", 'n' => number_format((float) $v, 0, ',', '.'), default => h(PAGOS[$v] ?? $v) } ?>
        <?php if ($i === 0): ?><i class="tira" style="width:<?= max(1, round(max(0, $f[$mide]) / $tope * 100, 1)) ?>%"></i><?php endif ?><?php endforeach ?>
      <?php endforeach ?></tbody>
    </table></div>
    <p class="nota"><?= count($todas) > $cuantas ? "Se ven los primeros $cuantas de " . count($todas) . '. ' : '' ?><?= $bajar($cual) ?></p>
<?php } ?>
<h1>Reportes</h1>
<form class="linea filtros">
  <label>Desde <input type="date" name="desde" value="<?= $desde ?>" max="<?= $hoy ?>"></label>
  <label>Hasta <input type="date" name="hasta" value="<?= $hasta ?>" max="<?= $hoy ?>"></label>
  <label>Sucursal <select name="sucursal"><?= opciones(['' => 'Todas'] + $sucursales, $sucursal) ?></select></label>
  <button class="suave">Ver</button>
  <span class="atajos"><?php foreach ($atajos as $n => $d): ?><a href="<?= enlace(['desde' => $d, 'hasta' => $hoy]) ?>"<?= $desde === $d && $hasta === $hoy ? ' aria-current="true"' : '' ?>><?= $n ?></a><?php endforeach ?></span>
</form>

<div class="estante cifras">
  <?php foreach ([['Ventas', $c['importe'], plural($c['ventas'], 'ticket', 'tickets')], ['Ganancia', $c['ganancia'], "$margen % de lo vendido"], ['Promedio por venta', $c['promedio'], 'por ticket'], ['Devoluciones', $c['devuelto'], 'ya descontadas']] as [$n, $v, $pie]):
    [$bs, $cent] = explode(',', number_format((float) $v, 2, ',', '.')) ?>
  <div class="etiqueta"><span class="nombre"><?= $n ?></span><span class="precio"><?= $bs ?><sup><?= $cent ?></sup> <small>Bs</small></span><span class="hay"><?= $pie ?></span></div>
  <?php endforeach ?>
</div>

<h2>Ventas por día</h2>
<?php $barras($filas['dia'], fn($f) => (int) substr($f['dia'], 8), fn($f) => dia($f['dia']) . ': ' . bs($f['importe']) . ', ' . plural($f['ventas'], 'venta', 'ventas')) ?>
<p class="nota"><?= $bajar('dia') ?></p>

<h2>Lo que más se vende</h2>
<?php $tabla('producto', 'importe', ['t', 't', 'n', 'b', 'b', '%']) ?>

<div class="dos">
  <section><h2>Ventas por hora</h2>
    <?php $barras($filas['hora'], fn($f) => $f['hora'], fn($f) => "{$f['hora']} h: " . bs($f['importe']) . ', ' . plural($f['ventas'], 'venta', 'ventas')) ?></section>
  <section><h2>Por forma de pago</h2><?php $tabla('pago', 'importe', ['t', 'n', 'b']) ?></section>
</div>
<div class="dos">
  <section><h2>Por categoría</h2><?php $tabla('categoria', 'importe', ['t', 'n', 'b', 'b']) ?></section>
  <section><h2>Por persona</h2><?php $tabla('funcionario', 'importe', ['t', 't', 'n', 'b', 'b']) ?></section>
</div>
<div class="dos">
  <section><h2>Clientes que más compran</h2><?php $tabla('cliente', 'importe', ['t', 't', 'n', 'b'], 8) ?></section>
  <section><h2>Compras a proveedores</h2><?php $tabla('proveedor', 'costo', ['t', 'n', 'n', 'b', '%']) ?></section>
</div>
<h2>Pérdidas de inventario</h2>
<?php $tabla('perdida', 'costo', ['t', 't', 'n', 'b']) ?>
