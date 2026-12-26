<?php
$titulo = "Ticket N.º {$v['id']}";
$puedeDevolver = !$v['anulada'] && array_filter($v['lineas'], fn($l) => $l['devueltas'] < $l['cantidad']);
?>
<?php if ($nueva && $v['recibido'] > $v['total']): ?>
<p class="vuelto">Entrega <b><?= bs(decimal(centavos($v['recibido']) - centavos($v['total']))) ?></b> de cambio</p>
<?php endif ?>
<article class="papel angosto">
  <h1><?= $titulo ?></h1>
  <?php if ($v['anulada']): ?><p class="marca">Anulada</p><?php endif ?>
  <p>Sucursal <?= h($v['zona']) ?><?= $v['direccion'] !== '' ? '<br>' . h($v['direccion']) : '' ?><br><?= dia($v['fecha']) ?>, <?= hora($v['fecha']) ?><br>Atendió <?= h($v['cajero']) ?>
  <?php if ($v['cliente']): ?><br>Cliente <a href="/clientes/ver?ci=<?= rawurlencode($v['cliente_ci']) ?>"><?= h($v['cliente']) ?></a>, <?= h($v['cliente_ci']) ?><?php endif ?></p>
  <table>
    <?php foreach ($v['lineas'] as $l): ?>
    <tr><td><?= h($l['nombre']) ?><small><?= $l['cantidad'] ?> × <?= bs($l['precio']) ?><?= $l['devueltas'] ? ', devolvió ' . $l['devueltas'] : '' ?></small><td class="n"><?= bs($l['importe']) ?>
    <?php endforeach ?>
  </table>
  <p class="total"><span>Total</span> <b><?= bs($v['total']) ?></b></p>
  <p class="cambio"><span><?= PAGOS[$v['pago']] ?></span> <span><?= bs($v['recibido']) ?></span></p>
  <?php foreach ($v['devoluciones'] as $r): ?>
  <p class="cambio"><span>Devolución del <?= dia($r['fecha']) ?><small><?= h($r['motivo']) ?>. Recibió <?= h($r['recibio']) ?></small></span> <span>−<?= bs($r['total']) ?></span></p>
  <?php endforeach ?>
  <?php if ($v['anulada']): ?><p>Anuló <?= h($v['anulo']) ?> a las <?= hora($v['anulada_fecha']) ?>: <?= h($v['anulada_motivo']) ?></p><?php endif ?>
</article>
<div class="acciones">
  <div class="botones">
    <a class="boton" href="/vender">Nueva venta</a>
    <button type="button" class="suave" data-imprimir>Imprimir</button>
    <?php if ($puedeDevolver): ?><a class="boton suave" href="/ventas/<?= $v['id'] ?>/devolver">Devolver productos</a><?php endif ?>
  </div>
  <?php if ($yo['rol'] === 'administrador' && !$v['anulada'] && $v['caja_abierta'] && !$v['devoluciones']): ?>
  <details><summary>Anular esta venta</summary>
    <form method="post" action="/ventas/<?= $v['id'] ?>/anular"><?= sello() ?>
      <p>Los productos vuelven al inventario y el dinero sale de la cuenta de la caja. No se puede deshacer.</p>
      <label>Por qué se anula <input name="motivo" required maxlength="120"></label>
      <button>Anular la venta</button></form>
  </details>
  <?php endif ?>
</div>
