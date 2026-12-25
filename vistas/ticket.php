<h1 class="oculto">Ticket <?= $v['id'] ?></h1>
<?php if ($nueva && $v['recibido'] > $v['total']): ?>
<p class="vuelto">Entrega <b><?= bs(decimal(centavos($v['recibido']) - centavos($v['total']))) ?></b> de cambio</p>
<?php endif ?>
<article class="papel">
  <h2>Ticket N.º <?= $v['id'] ?></h2>
  <?php if ($v['anulada']): ?><p class="sello">Anulada</p><?php endif ?>
  <p>Sucursal <?= h($v['zona']) ?><br><?= dia($v['fecha']) ?>, <?= hora($v['fecha']) ?><br>Atendió <?= h($v['cajero']) ?>
  <?php if ($v['cliente']): ?><br>Cliente <?= h($v['cliente']) ?>, <?= h($v['cliente_ci']) ?><?php endif ?></p>
  <table>
    <?php foreach ($v['lineas'] as $l): ?>
    <tr><td><?= h($l['nombre']) ?><small><?= $l['cantidad'] ?> × <?= bs($l['precio']) ?></small><td class="n"><?= bs($l['importe']) ?>
    <?php endforeach ?>
  </table>
  <p class="total"><span>Total</span> <b><?= bs($v['total']) ?></b></p>
  <p class="cambio"><span><?= PAGOS[$v['pago']] ?></span> <span><?= bs($v['recibido']) ?></span></p>
</article>
<div class="acciones">
  <?php if (isset($mias['/vender'])): ?><a class="boton" href="/vender">Nueva venta</a><?php endif ?>
  <?php if ($yo['rol'] === 'administrador' && !$v['anulada']): ?>
  <details><summary>Anular esta venta</summary>
    <form method="post" action="/ventas/anular"><?= sello() ?><input type="hidden" name="venta" value="<?= $v['id'] ?>">
      <p>Los productos vuelven al inventario. No se puede deshacer.</p><button>Anular la venta</button></form>
  </details>
  <?php endif ?>
</div>
