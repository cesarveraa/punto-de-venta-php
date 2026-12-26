<?php $titulo = 'Sucursales'; $de = fn(string $n) => h(escrito($n, $s[$n] ?? '')) ?>
<h1>Sucursales</h1>
<details class="ficha"<?= $s || escrito('zona') !== '' ? ' open' : '' ?>><summary class="boton suave"><?= $s ? 'Cambiar ' . h($s['zona']) : 'Agregar sucursal' ?></summary>
  <form class="linea" method="post" action="/sucursales"><?= sello() ?><input type="hidden" name="id" value="<?= $s['id'] ?? '' ?>">
    <label>Zona <input name="zona" required maxlength="40" value="<?= $de('zona') ?>"></label>
    <label class="ancho">Dirección <input name="direccion" maxlength="120" value="<?= $de('direccion') ?>"></label>
    <label>Teléfono <input name="telefono" type="tel" maxlength="30" value="<?= $de('telefono') ?>"></label>
    <button><?= $s ? 'Guardar cambios' : 'Agregar' ?></button>
    <?php if ($s): ?><a href="/sucursales">Cancelar</a><?php endif ?>
  </form>
</details>
<div class="tabla"><table>
  <thead><tr><th>Zona<th>Dirección<th>Teléfono<th class="n">Personal<th class="n">Cajas abiertas<th></thead>
  <tbody>
  <?php foreach ($sucursales as $x): ?>
  <tr<?= $x['activa'] ? '' : ' class="apagada"' ?>><td><b><?= h($x['zona']) ?></b><td><?= h($x['direccion']) ?><td><?= h($x['telefono']) ?><td class="n"><?= $x['personal'] ?><td class="n"><?= $x['cajas'] ?>
    <td class="fila"><a href="/sucursales?editar=<?= $x['id'] ?>" aria-label="Editar <?= h($x['zona']) ?>">Editar</a>
      <form method="post" action="/sucursales/<?= $x['id'] ?>/activar"><?= sello() ?><button class="texto" name="activo" value="<?= $x['activa'] ? 0 : 1 ?>"><?= $x['activa'] ? 'Cerrar' : 'Volver a abrir' ?></button></form>
  <?php endforeach ?>
  </tbody>
</table></div>
