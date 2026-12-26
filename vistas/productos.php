<?php
$de = fn(string $n) => h(escrito($n, $p[$n] ?? ''));
$retirados = filtro('ver') === 'retirados';
$filtrado = filtro('buscar') . filtro('categoria') . filtro('proveedor') !== '';
?>
<details class="ficha"<?= $p || escrito('nombre') !== '' ? ' open' : '' ?>><summary class="boton suave"><?= $p ? 'Cambiar ' . h($p['nombre']) : 'Agregar producto' ?></summary>
  <form class="linea" method="post" action="/productos"><?= sello() ?><input type="hidden" name="id" value="<?= $p['id'] ?? '' ?>">
    <label class="ancho">Nombre <input name="nombre" required maxlength="80" value="<?= $de('nombre') ?>"></label>
    <label>Código de barras <input name="codigo" maxlength="20" autocomplete="off" value="<?= $de('codigo') ?>"></label>
    <label>Categoría <input name="categoria" required maxlength="40" list="categorias" value="<?= $de('categoria') ?>"></label>
    <datalist id="categorias"><?php foreach ($categorias as $c): ?><option value="<?= h($c) ?>"><?php endforeach ?></datalist>
    <label>Compra (Bs) <input name="precio_compra" required inputmode="decimal" size="7" value="<?= conComa($de('precio_compra')) ?>"></label>
    <label>Venta (Bs) <input name="precio_venta" required inputmode="decimal" size="7" value="<?= conComa($de('precio_venta')) ?>"></label>
    <label>Proveedor <select name="proveedor" required><?= opciones(['' => 'Elige uno'] + $proveedores, escrito('proveedor', $p['proveedor_id'] ?? '')) ?></select></label>
    <fieldset class="dibujos"><legend>Dibujo</legend>
      <?php foreach (DIBUJOS as $d => $nombre): ?>
      <label title="<?= $nombre ?>"><input type="radio" name="dibujo" value="<?= $d ?>"<?= $d === escrito('dibujo', $p['dibujo'] ?? 'caja') ? ' checked' : '' ?>><img src="/dibujos/<?= $d ?>.webp" alt="<?= $nombre ?>" width="160" height="160" loading="lazy"></label>
      <?php endforeach ?>
    </fieldset>
    <button><?= $p ? 'Guardar cambios' : 'Agregar' ?></button>
    <?php if ($p): ?><a href="/productos">Cancelar</a><?php endif ?>
  </form>
</details>
<form class="linea filtros">
  <label class="ancho">Nombre o código <input type="search" name="buscar" value="<?= h(filtro('buscar')) ?>"></label>
  <label>Categoría <select name="categoria"><?= opciones(['' => 'Todas'] + array_combine($categorias, $categorias), filtro('categoria')) ?></select></label>
  <label>Proveedor <select name="proveedor"><?= opciones(['' => 'Todos'] + $proveedores, filtro('proveedor')) ?></select></label>
  <label>Ver <select name="ver"><?= opciones(['' => 'A la venta', 'retirados' => 'Retirados'], filtro('ver')) ?></select></label>
  <button class="suave">Buscar</button>
</form>
<?php if (!$productos): ?><p><?= $retirados && !$filtrado ? 'No hay productos retirados.' : 'Ningún producto coincide con la búsqueda.' ?></p><?php return; endif ?>
<div class="tabla"><table>
  <thead><tr><th>Producto<th>Categoría<th>Proveedor<th class="n">Compra<th class="n">Venta<th class="n">Margen<th class="n">Hay en total<th></thead>
  <tbody>
  <?php foreach ($productos as $x): ?>
  <tr><td><span class="con-dibujo"><?= dibujo($x) ?><span><b><?= h($x['nombre']) ?></b><?= $x['codigo'] ? '<small>' . h($x['codigo']) . '</small>' : '' ?></span></span><td><?= h($x['categoria']) ?><td><?= h($x['proveedor']) ?><td class="n"><?= bs($x['precio_compra']) ?><td class="n"><?= bs($x['precio_venta']) ?>
    <td class="n"><?= $x['margen'] <= 0 ? '<span class="estado cero">' . $x['margen'] . ' %</span>' : $x['margen'] . ' %' ?><td class="n"><?= $x['cantidad'] ?>
    <td class="fila"><a href="/productos?editar=<?= $x['id'] ?>" aria-label="Editar <?= h($x['nombre']) ?>">Editar</a>
      <form method="post" action="/productos/<?= $x['id'] ?>/activar"><?= sello() ?><button class="texto" name="activo" value="<?= $x['activo'] ? 0 : 1 ?>"><?= $x['activo'] ? 'Retirar' : 'Volver a vender' ?></button></form>
  <?php endforeach ?>
  </tbody>
</table></div>
