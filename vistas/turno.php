<?php $titulo = "Caja N.º {$t['id']}" ?>
<article class="papel angosto">
  <h2><?= $titulo ?></h2>
  <p><?= h($t['cajero']) ?>, sucursal <?= h($t['zona']) ?><br>
    <?= dia($t['abierto']) ?>, de <?= hora($t['abierto']) ?> <?= $t['cerrado'] ? 'a ' . hora($t['cerrado']) : 'y sigue abierta' ?></p>
  <table>
    <tr><td>Con lo que empezó<td class="n"><?= bs($t['fondo']) ?>
    <tr><td>Ventas en efectivo<td class="n">+<?= bs($t['efectivo']) ?>
    <?php if ($t['ingresos'] > 0): ?><tr><td>Entró<td class="n">+<?= bs($t['ingresos']) ?><?php endif ?>
    <?php if ($t['retiros'] > 0): ?><tr><td>Salió<td class="n">−<?= bs($t['retiros']) ?><?php endif ?>
    <?php if ($t['devuelto'] > 0): ?><tr><td>Devoluciones<td class="n">−<?= bs($t['devuelto']) ?><?php endif ?>
    <tr class="fuerte"><td>Debería haber<td class="n"><?= bs($t['esperado'] ?? $t['en_caja']) ?>
    <?php if ($t['cerrado']): ?><tr class="fuerte"><td>Se contó<td class="n"><?= bs($t['contado']) ?><?php endif ?>
  </table>
  <?php if ($t['cerrado']): ?><p class="resultado"><?= cuadre($t['diferencia']) ?></p><?php endif ?>
  <?php if ($t['nota'] !== ''): ?><p>Nota: <?= h($t['nota']) ?></p><?php endif ?>
  <table>
    <tr><td>Ventas de la caja<td class="n"><?= $t['ventas'] ?>
    <tr><td>Con tarjeta<td class="n"><?= bs($t['tarjeta']) ?>
    <tr><td>Con QR<td class="n"><?= bs($t['qr']) ?>
  </table>
  <?php if ($t['movimientos']): ?>
  <h2>Entradas y salidas</h2>
  <table><?php foreach ($t['movimientos'] as $m): ?>
    <tr><td><?= h($m['motivo']) ?><small><?= hora($m['fecha']) ?></small><td class="n"><?= $m['monto'] > 0 ? '+' : '−' ?><?= bs(abs((float) $m['monto'])) ?>
  <?php endforeach ?></table>
  <?php endif ?>
</article>
<div class="acciones"><button type="button" class="suave" data-imprimir>Imprimir</button><a href="/turnos">Ver las cajas anteriores</a></div>
