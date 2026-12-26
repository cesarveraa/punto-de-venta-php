<?php $titulo = $c['nombre']; $vigentes = array_filter($c['ventas'], fn($v) => !$v['anulada']) ?>
<h1><?= h($c['nombre']) ?></h1>
<form class="linea" method="post" action="/clientes"><?= sello() ?><input type="hidden" name="ci" value="<?= h($c['ci']) ?>">
  <label>CI o NIT <input value="<?= h($c['ci']) ?>" disabled></label>
  <label>Nombre <input name="nombre" required maxlength="80" value="<?= h(escrito('nombre', $c['nombre'])) ?>"></label>
  <label>Teléfono <input name="telefono" type="tel" maxlength="30" value="<?= h(escrito('telefono', $c['telefono'])) ?>"></label>
  <label>Correo <input name="correo" type="email" maxlength="80" value="<?= h(escrito('correo', $c['correo'])) ?>"></label>
  <button class="suave">Guardar cambios</button>
</form>
<div class="dos">
  <section><h2>Compras</h2>
    <?php if (!$c['ventas']): ?><p>Todavía no compró nada.</p><?php else: ?>
    <table><?php foreach ($c['ventas'] as $v): ?>
      <tr<?= $v['anulada'] ? ' class="anulada"' : '' ?>><td><?php if ($v['sucursal_id'] === $yo['sucursal_id']): ?><a href="/ventas/<?= $v['id'] ?>">N.º&nbsp;<?= $v['id'] ?></a><?php else: ?>N.º&nbsp;<?= $v['id'] ?><?php endif ?><small><?= h($v['zona']) ?></small>
        <td><?= dia($v['fecha']) ?><td class="n"><?= bs($v['total']) ?>
    <?php endforeach ?></table>
    <?php if (count($c['ventas']) === 30): ?><p class="nota">Se ven las 30 más recientes.</p><?php endif ?>
    <?php endif ?>
  </section>
  <section><h2>Lo que más lleva</h2>
    <?php if (!$c['favoritos']): ?><p>Aparece cuando tenga compras.</p><?php else: ?>
    <table><?php foreach ($c['favoritos'] as $p): ?><tr><td><?= h($p['nombre']) ?><td class="n"><?= $p['unidades'] ?> u.<td class="n"><?= bs($p['importe']) ?><?php endforeach ?></table>
    <?php endif ?>
  </section>
</div>
