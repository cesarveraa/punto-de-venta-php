<?php $titulo = 'Proveedores'; $de = fn(string $n, string $defecto = '') => h(escrito($n, $v[$n] ?? $defecto)) ?>
<h1>Proveedores</h1>
<details class="ficha"<?= $v || escrito('nombre') !== '' ? ' open' : '' ?>><summary class="boton suave"><?= $v ? 'Cambiar ' . h($v['nombre']) : 'Agregar proveedor' ?></summary>
  <form class="linea" method="post" action="/proveedores"><?= sello() ?><input type="hidden" name="id" value="<?= $v['id'] ?? '' ?>">
    <label>Nombre <input name="nombre" required maxlength="80" value="<?= $de('nombre') ?>"></label>
    <label>Contacto <input name="contacto" maxlength="80" value="<?= $de('contacto') ?>"></label>
    <label>Teléfono <input name="telefono" type="tel" maxlength="30" value="<?= $de('telefono') ?>"></label>
    <label>Correo <input name="correo" type="email" maxlength="80" value="<?= $de('correo') ?>"></label>
    <label>Entrega en (días) <input name="dias_entrega" type="number" min="0" max="90" required value="<?= $de('dias_entrega', '2') ?>"></label>
    <button><?= $v ? 'Guardar cambios' : 'Agregar' ?></button>
    <?php if ($v): ?><a href="/proveedores">Cancelar</a><?php endif ?>
  </form>
</details>
<div class="tabla"><table>
  <thead><tr><th>Proveedor<th>Contacto<th>Teléfono<th class="n">Productos<th class="n">Pedidos abiertos<th class="n">Entrega en<th></thead>
  <tbody>
  <?php foreach ($proveedores as $x): ?>
  <tr<?= $x['activo'] ? '' : ' class="apagada"' ?>><td><b><?= h($x['nombre']) ?></b><?= $x['correo'] !== '' ? '<small>' . h($x['correo']) . '</small>' : '' ?><td><?= h($x['contacto']) ?><td><?= h($x['telefono']) ?><td class="n"><?= $x['productos'] ?><td class="n"><?= $x['abiertos'] ?: '' ?><td class="n"><?= plural($x['dias_entrega'], 'día', 'días') ?>
    <td class="fila"><?php if ($x['activo']): ?><a href="/compras/nuevo?proveedor=<?= $x['id'] ?>">Pedir</a><?php endif ?> <a href="/proveedores?editar=<?= $x['id'] ?>" aria-label="Editar <?= h($x['nombre']) ?>">Editar</a>
      <form method="post" action="/proveedores/<?= $x['id'] ?>/activar"><?= sello() ?><button class="texto" name="activo" value="<?= $x['activo'] ? 0 : 1 ?>"><?= $x['activo'] ? 'Dar de baja' : 'Volver a activar' ?></button></form>
  <?php endforeach ?>
  </tbody>
</table></div>
