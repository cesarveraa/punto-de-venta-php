<?php
$editar = $yo['rol'] !== 'cajero';
$filtrado = filtro('buscar') !== '' || filtro('categoria') !== '' || filtro('estado') !== '';
?>
<h1>Inventario de <?= h($yo['zona']) ?></h1>
<form class="linea filtros">
  <label class="ancho">Producto o código <input type="search" name="buscar" value="<?= h(filtro('buscar')) ?>"></label>
  <label>Categoría <select name="categoria"><?= opciones(['' => 'Todas'] + array_combine($categorias, $categorias), filtro('categoria')) ?></select></label>
  <label>Estado <select name="estado"><?= opciones(['' => 'Todos', 'pocos' => 'Por acabarse', 'agotados' => 'Agotados'], filtro('estado')) ?></select></label>
  <button class="suave">Buscar</button>
</form>
<div class="titulo">
  <p class="cuenta"><?= $pocos ? '<b>' . $pocos . '</b> ' . ($pocos === 1 ? 'producto' : 'productos') . ' en el mínimo o por debajo' : 'Todo está por encima del mínimo.' ?></p>
  <?php if ($editar): ?><a class="boton suave" href="<?= enlace([], '/inventario/csv') ?>">Descargar para Excel</a><?php endif ?>
</div>
<?php if (!$productos): ?><p><?= $filtrado ? 'Ningún producto coincide con la búsqueda.' : 'Todavía no hay productos.' ?></p><?php return; endif ?>
<div class="tabla"><table>
  <thead><tr><th>Producto<th>Categoría<th>Estado<th class="n">Hay<th class="n">Mínimo<th class="n">En camino<?php if ($editar): ?><th class="n">Valor al costo<th><?php endif ?></thead>
  <tbody>
  <?php foreach ($productos as $p): ?>
  <tr>
    <td><a href="/inventario/<?= $p['id'] ?>"><?= h($p['nombre']) ?></a><td><?= h($p['categoria']) ?><td><?= nivel($p) ?>
    <td class="n"><?= $p['cantidad'] ?><td class="n"><?= $p['minimo'] ?><td class="n"><?= $p['en_camino'] ?: '' ?>
    <?php if ($editar): ?><td class="n"><?= bs($p['valor']) ?><td><?php if ($p['cantidad'] <= $p['minimo'] && !$p['en_camino']): ?><a href="/compras/nuevo?producto=<?= $p['id'] ?>">Pedir</a><?php endif ?><?php endif ?>
  <?php endforeach ?>
  </tbody>
  <?php if ($editar): ?><tfoot><tr><td colspan="6">Total<td class="n"><?= bs(array_sum(array_column($productos, 'valor'))) ?><td></tfoot><?php endif ?>
</table></div>
