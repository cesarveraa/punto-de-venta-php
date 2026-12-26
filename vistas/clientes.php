<?php $paginas = paginar($clientes, $pagina, 40) ?>
<h1>Clientes</h1>
<details class="ficha"<?= escrito('ci') !== '' ? ' open' : '' ?>><summary class="boton suave">Agregar cliente</summary>
  <form class="linea" method="post"><?= sello() ?>
    <label>CI o NIT <input name="ci" required maxlength="15" value="<?= h(escrito('ci')) ?>"></label>
    <label>Nombre <input name="nombre" required maxlength="80" value="<?= h(escrito('nombre')) ?>"></label>
    <label>Teléfono <input name="telefono" type="tel" maxlength="30" value="<?= h(escrito('telefono')) ?>"></label>
    <label>Correo <input name="correo" type="email" maxlength="80" value="<?= h(escrito('correo')) ?>"></label>
    <button>Guardar cliente</button>
  </form>
</details>
<form class="linea filtros"><label class="ancho">Nombre, CI o NIT <input type="search" name="buscar" value="<?= h(filtro('buscar')) ?>"></label><button class="suave">Buscar</button></form>
<?php if (!$clientes): ?><p><?= filtro('buscar') !== '' ? 'Ningún cliente coincide con la búsqueda.' : 'Todavía no hay clientes. También se guardan al poner su CI en una venta.' ?></p><?php return; endif ?>
<div class="tabla"><table>
  <thead><tr><th>Cliente<th>CI o NIT<th>Teléfono<th class="n">Compras<th class="n">Total<th>Última compra</thead>
  <tbody>
  <?php foreach ($clientes as $c): ?>
  <tr><td><a href="/clientes/ver?ci=<?= rawurlencode($c['ci']) ?>"><?= h($c['nombre']) ?></a><td><?= h($c['ci']) ?><td><?= h($c['telefono']) ?><td class="n"><?= $c['compras'] ?><td class="n"><?= bs($c['gastado']) ?><td><?= $c['ultima'] ? dia($c['ultima']) : '' ?>
  <?php endforeach ?>
  </tbody>
</table></div>
<?= $paginas ?>
