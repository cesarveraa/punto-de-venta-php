<?php if (!$turno): ?>
<h1>Mi caja</h1>
<div class="juntos">
  <form class="papel angosto" method="post" action="/caja/abrir"><?= sello() ?>
    <h2>Abrir caja</h2>
    <label>Efectivo con el que empiezas (Bs) <input name="fondo" inputmode="decimal" autocomplete="off" required autofocus value="<?= h(escrito('fondo')) ?>"></label>
    <button>Abrir caja</button>
  </form>
  <?php if ($ultimo): ?>
  <section>
    <h2>Último cierre</h2>
    <p><?= h($ultimo['cajero']) ?> cerró el <?= dia($ultimo['cerrado']) ?> a las <?= hora($ultimo['cerrado']) ?>, con <?= plural($ultimo['ventas'], 'venta', 'ventas') ?> por <?= bs($ultimo['vendido']) ?>.</p>
    <p><?= cuadre($ultimo['diferencia']) ?></p>
    <p><a href="/turnos/<?= $ultimo['id'] ?>">Ver el cierre</a></p>
  </section>
  <?php endif ?>
</div>
<?php return; endif ?>
<div class="titulo">
  <h1>Mi caja</h1>
  <p>Abierta el <?= dia($turno['abierto']) ?> a las <?= hora($turno['abierto']) ?> con <?= bs($turno['fondo']) ?></p>
</div>
<div class="lado">
  <section>
    <dl class="cuentas">
      <div><dt>Ventas</dt><dd><?= $turno['ventas'] ?></dd></div>
      <div><dt>Cobrado con tarjeta</dt><dd><?= bs($turno['tarjeta']) ?></dd></div>
      <div><dt>Cobrado con QR</dt><dd><?= bs($turno['qr']) ?></dd></div>
    </dl>
    <p class="nota">El efectivo que debería haber aparece recién al cerrar, para que lo cuentes sin mirarlo.</p>

    <h2>Efectivo que entra o sale</h2>
    <form class="linea" method="post" action="/caja/efectivo"><?= sello() ?>
      <label>Qué pasa <select name="tipo"><?= opciones(['retiro' => 'Sale de la caja', 'ingreso' => 'Entra a la caja'], escrito('tipo')) ?></select></label>
      <label>Monto (Bs) <input name="monto" inputmode="decimal" autocomplete="off" required size="8" value="<?= h(escrito('monto')) ?>"></label>
      <label class="ancho">Para qué <input name="motivo" required maxlength="100" placeholder="Compra de bolsas, depósito al banco" value="<?= h(escrito('motivo')) ?>"></label>
      <button class="suave">Anotar</button>
    </form>
    <?php if ($turno['movimientos']): ?>
    <div class="tabla"><table>
      <thead><tr><th>Hora<th>Para qué<th class="n">Monto</thead>
      <tbody><?php foreach ($turno['movimientos'] as $m): ?>
      <tr><td><?= hora($m['fecha']) ?><td><?= h($m['motivo']) ?><td class="n"><?= $m['monto'] > 0 ? '+' : '−' ?><?= bs(abs((float) $m['monto'])) ?>
      <?php endforeach ?></tbody>
    </table></div>
    <?php else: ?><p>Todavía no anotaste entradas ni salidas.</p><?php endif ?>
  </section>

  <form class="papel" method="post" action="/caja/cerrar" data-sumar><?= sello() ?>
    <h2>Cerrar caja</h2>
    <p>Cuenta el efectivo y escribe cuántos hay de cada uno.</p>
    <div class="piezas">
      <?php foreach (PIEZAS as $grupo => $valores): ?>
      <fieldset><legend><?= $grupo ?></legend>
        <?php foreach ($valores as $v): ?>
        <label><span><?= str_replace(',00', '', number_format($v / 100, 2, ',', '.')) ?></span> <input type="number" min="0" max="99999" name="piezas[<?= $v ?>]" data-vale="<?= $v ?>" inputmode="numeric" placeholder="0" value="<?= h(escrito('piezas', [])[$v] ?? '') ?>"></label>
        <?php endforeach ?>
      </fieldset>
      <?php endforeach ?>
    </div>
    <p class="total"><span>Contado</span> <output data-suma>0,00 Bs</output></p>
    <label>Nota, si hace falta <input name="nota" maxlength="200" value="<?= h(escrito('nota')) ?>"></label>
    <button>Cerrar caja</button>
  </form>
</div>
