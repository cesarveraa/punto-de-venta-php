<?php $titulo = 'Enviar productos' ?>
<h1>Enviar productos desde <?= h($yo['zona']) ?></h1>
<?php if (!$sucursales): ?><p>No hay otra sucursal abierta. Administración las agrega en Sucursales.</p><?php return; endif ?>
<?php if (!$productos): ?><p>Aquí no hay productos para enviar.</p><?php return; endif ?>
<form method="post" action="/traslados" data-sumar><?= sello() ?>
  <div class="linea">
    <label>A qué sucursal <select name="destino" required><?= opciones(array_column($sucursales, 'zona', 'id'), escrito('destino')) ?></select></label>
    <label class="ancho">Buscar en la lista <input type="search" data-filtra="#productos"></label>
  </div>
  <div class="tabla"><table id="productos">
    <thead><tr><th>Producto<th>Categoría<th class="n">Hay<th class="n">Envías</thead>
    <tbody>
    <?php foreach ($productos as $p): ?>
    <tr><td><b><?= h($p['nombre']) ?></b><td><?= h($p['categoria']) ?><td class="n"><?= $p['cantidad'] ?>
      <td class="n"><input type="number" name="cantidad[<?= $p['id'] ?>]" min="0" max="<?= $p['cantidad'] ?>" placeholder="0" data-vale="1" aria-label="Unidades de <?= h($p['nombre']) ?>" value="<?= h(escrito('cantidad', [])[$p['id']] ?? '') ?>">
    <?php endforeach ?>
    </tbody>
  </table></div>
  <div class="pie-fijo"><p class="cuenta"><b data-cuenta>0</b> unidades</p><button>Enviar</button></div>
</form>
