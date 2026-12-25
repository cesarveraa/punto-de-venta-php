<h1>Productos</h1>
<form class="linea" method="post"><?= sello() ?><input type="hidden" name="id" value="<?= h($p['id'] ?? '') ?>">
  <label>Nombre <input name="nombre" required maxlength="80" value="<?= h($p['nombre'] ?? '') ?>"></label>
  <label>Categoría <input name="categoria" required maxlength="40" list="categorias" value="<?= h($p['categoria'] ?? '') ?>"></label>
  <datalist id="categorias"><?php foreach (array_unique(array_column($productos, 'categoria')) as $c): ?><option value="<?= h($c) ?>"><?php endforeach ?></datalist>
  <label>Compra (Bs) <input name="precio_compra" required inputmode="decimal" size="7" value="<?= h($p['precio_compra'] ?? '') ?>"></label>
  <label>Venta (Bs) <input name="precio_venta" required inputmode="decimal" size="7" value="<?= h($p['precio_venta'] ?? '') ?>"></label>
  <label>Proveedor <select name="proveedor" required><option value="">Elige uno</option>
    <?php foreach ($proveedores as $v): ?><option value="<?= $v['id'] ?>"<?= $v['id'] === ($p['proveedor_id'] ?? 0) ? ' selected' : '' ?>><?= h($v['nombre']) ?></option><?php endforeach ?>
  </select></label>
  <button><?= $p ? 'Guardar cambios' : 'Agregar producto' ?></button>
  <?php if ($p): ?><a href="/productos">Cancelar</a><?php endif ?>
</form>
<div class="tabla"><table>
  <thead><tr><th>Producto<th>Categoría<th>Proveedor<th class="n">Compra<th class="n">Venta<th></thead>
  <tbody>
  <?php foreach ($productos as $x): ?>
  <tr><td><b><?= h($x['nombre']) ?></b><td><?= h($x['categoria']) ?><td><?= h($x['proveedor']) ?><td class="n"><?= bs($x['precio_compra']) ?><td class="n"><?= bs($x['precio_venta']) ?>
    <td><a href="/productos?editar=<?= $x['id'] ?>" aria-label="Editar <?= h($x['nombre']) ?>">Editar</a>
  <?php endforeach ?>
  </tbody>
</table></div>
