<?php
$tope = max(1, ...array_map(floatval(...), array_column($dias, 'total')));
$pocos = array_filter($productos, fn($p) => $p['cantidad'] <= $p['minimo']);
$suma = array_sum(array_column($dias, 'total'));
?>
<h1>Últimos 14 días</h1>
<p class="cuenta"><b><?= bs($suma) ?></b> en <?= array_sum(array_column($dias, 'ventas')) ?> ventas</p>
<ol class="barras" aria-label="Ventas por día">
  <?php foreach ($dias as $d): ?>
  <li tabindex="0"><span class="globo"><?= dia($d['dia']) ?>: <?= bs($d['total']) ?>, <?= $d['ventas'] ?> <?= $d['ventas'] === 1 ? 'venta' : 'ventas' ?></span>
    <i style="height:<?= round($d['total'] / $tope * 100, 1) ?>%"></i><small><?= (int) substr($d['dia'], 8) ?></small>
  <?php endforeach ?>
</ol>
<div class="dos">
  <section><h2>Lo que más vendió</h2>
    <table><?php foreach ($masVendidos as $m): ?><tr><td><?= h($m['nombre']) ?><td class="n"><?= $m['unidades'] ?> u.<td class="n"><?= bs($m['total']) ?><?php endforeach ?></table>
    <?= $masVendidos ? '' : '<p>Aún no hay ventas.</p>' ?>
  </section>
  <section><h2>Por reponer</h2>
    <table><?php foreach ($pocos as $p): ?><tr><td><?= h($p['nombre']) ?><td class="n">quedan <?= $p['cantidad'] ?><td><a href="/pedidos?producto=<?= $p['id'] ?>">Pedir</a><?php endforeach ?></table>
    <?= $pocos ? '' : '<p>Nada por ahora.</p>' ?>
  </section>
</div>
