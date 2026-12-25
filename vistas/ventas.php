<?php $vigentes = array_filter($ventas, fn($v) => !$v['anulada']) ?>
<div class="titulo">
  <h1>Ventas del <?= dia($dia) ?></h1>
  <form><label>Día <input type="date" name="dia" value="<?= h($dia) ?>" max="<?= date('Y-m-d') ?>"></label> <button class="suave">Ver</button></form>
</div>
<?php if (!$ventas): ?>
<p>No hay ventas ese día. <?= $dia === date('Y-m-d') ? '<a href="/vender">Registrar la primera</a>' : '' ?></p>
<?php else: ?>
<p class="cuenta"><b><?= bs(array_sum(array_column($vigentes, 'total'))) ?></b> en <?= count($vigentes) ?> <?= count($vigentes) === 1 ? 'venta' : 'ventas' ?></p>
<div class="tabla"><table>
  <thead><tr><th>Ticket<th>Hora<th>Atendió<th>Pago<th class="n">Unidades<th class="n">Total</thead>
  <tbody>
  <?php foreach ($ventas as $v): ?>
  <tr<?= $v['anulada'] ? ' class="anulada"' : '' ?>>
    <td><a href="/ventas/ticket?n=<?= $v['id'] ?>">N.º <?= $v['id'] ?></a><?= $v['anulada'] ? ' anulada' : '' ?>
    <td><?= hora($v['fecha']) ?><td><?= h($v['cajero']) ?><td><?= PAGOS[$v['pago']] ?><td class="n"><?= $v['unidades'] ?><td class="n"><?= bs($v['total']) ?>
  <?php endforeach ?>
  </tbody>
</table></div>
<?php endif ?>
