<?php $titulo = 'Elige la sucursal'; $suelta = true ?>
<form class="locales" method="post" action="/sucursales/trabajar"><?= sello() ?><input type="hidden" name="volver" value="<?= h(filtro('volver')) ?>">
  <?php foreach ($sucursales as $s): ?>
  <button name="sucursal" value="<?= $s['id'] ?>"><span class="foto"></span><?= h($s['zona']) ?><?= $s['direccion'] !== '' ? '<small>' . h($s['direccion']) . '</small>' : '' ?></button>
  <?php endforeach ?>
</form>
