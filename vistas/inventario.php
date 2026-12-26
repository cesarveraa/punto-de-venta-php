<?php
$titulo = 'Inventario de ' . $yo['zona'];
$suelta = true;
$editar = $yo['rol'] !== 'cajero';
$lista = filtro('vista') === 'lista';
$filtrado = filtro('buscar') !== '' || filtro('categoria') !== '' || filtro('estado') !== '';
?>
<div class="<?= $lista ? '' : 'mostrador' ?>">
<section class="panel">
  <form class="linea filtros">
    <?php if ($lista): ?><input type="hidden" name="vista" value="lista"><?php endif ?>
    <label class="ancho">Producto o código <input type="search" name="buscar" value="<?= h(filtro('buscar')) ?>"></label>
    <label>Categoría <select name="categoria"><?= opciones(['' => 'Todas'] + array_combine($categorias, $categorias), filtro('categoria')) ?></select></label>
    <label>Estado <select name="estado"><?= opciones(['' => 'Todos', 'pocos' => 'Por acabarse', 'agotados' => 'Agotados'], filtro('estado')) ?></select></label>
    <button>Buscar</button>
  </form>
  <div class="titulo">
    <p><?= $pocos ? '<b>' . $pocos . '</b> ' . ($pocos === 1 ? 'producto' : 'productos') . ' en el mínimo o por debajo' : 'Todo está por encima del mínimo.' ?></p>
    <p class="fila"><a href="<?= enlace(['vista' => $lista ? null : 'lista', 'ver' => null], '/inventario') ?>"><?= $lista ? 'Ver con dibujos' : 'Ver como lista' ?></a><?php if ($editar): ?><a href="<?= enlace(['vista' => null, 'ver' => null], '/inventario/csv') ?>">Descargar para Excel</a><?php endif ?></p>
  </div>
  <?php if (!$productos): ?><p><?= $filtrado ? 'Ningún producto coincide con la búsqueda.' : 'Todavía no hay productos.' ?></p>
  <?php elseif (!$lista): ?>
  <div class="productos">
    <?php foreach ($productos as $x): ?>
    <article class="producto">
      <?= dibujo($x) ?>
      <h2 class="nombre"><?= h($x['nombre']) ?></h2>
      <p>Cantidad: <b><?= $x['cantidad'] ?></b><br>Mínimo: <?= $x['minimo'] ?></p>
      <div class="poner"><a class="boton pastilla" href="<?= enlace(['ver' => $x['id']], '/inventario') ?>#detalle" data-detalle aria-label="Ver más de <?= h($x['nombre']) ?>">Ver más</a><?= $x['cantidad'] <= $x['minimo'] ? nivel($x) : '' ?></div>
    </article>
    <?php endforeach ?>
  </div>
  <?php else: ?>
  <div class="tabla"><table>
    <thead><tr><th>Producto<th>Categoría<th>Estado<th class="n">Hay<th class="n">Mínimo<th class="n">En camino<?php if ($editar): ?><th class="n">Valor al costo<th><?php endif ?></thead>
    <tbody>
    <?php foreach ($productos as $x): ?>
    <tr>
      <td><a href="/inventario/<?= $x['id'] ?>"><?= h($x['nombre']) ?></a><td><?= h($x['categoria']) ?><td><?= nivel($x) ?>
      <td class="n"><?= $x['cantidad'] ?><td class="n"><?= $x['minimo'] ?><td class="n"><?= $x['en_camino'] ?: '' ?>
      <?php if ($editar): ?><td class="n"><?= bs($x['valor']) ?><td><?php if ($x['cantidad'] <= $x['minimo'] && !$x['en_camino']): ?><a href="/compras/nuevo?producto=<?= $x['id'] ?>">Pedir</a><?php endif ?><?php endif ?>
    <?php endforeach ?>
    </tbody>
    <?php if ($editar): ?><tfoot><tr><td colspan="6">Total<td class="n"><?= bs(array_sum(array_column($productos, 'valor'))) ?><td></tfoot><?php endif ?>
  </table></div>
  <?php endif ?>
</section>
<?php if (!$lista && $p): ?>
<aside class="panel rojo" id="detalle" tabindex="-1" aria-label="Detalles del producto"><div class="papel">
  <h2>Detalles del producto</h2>
  <?= dibujo($p) ?>
  <dl class="cuentas detalle">
    <div><dt>Nombre</dt><dd><?= h($p['nombre']) ?></dd></div>
    <div><dt>Cantidad</dt><dd><?= $p['cantidad'] ?></dd></div>
    <div><dt>Estado</dt><dd><?= nivel($p) ?></dd></div>
    <?php if ($p['en_camino']): ?><div><dt>En camino</dt><dd><?= $p['en_camino'] ?></dd></div><?php endif ?>
    <?php foreach ($p['otras'] as $o): ?><div><dt>En <?= h($o['zona']) ?></dt><dd><?= $o['cantidad'] ?></dd></div><?php endforeach ?>
    <div><dt>Precio de venta</dt><dd><?= bs($p['precio_venta']) ?></dd></div>
    <?php if ($editar): ?><div><dt>Precio de compra</dt><dd><?= bs($p['precio_compra']) ?></dd></div><?php endif ?>
    <div><dt>Categoría</dt><dd><?= h($p['categoria']) ?></dd></div>
    <div><dt>Proveedor</dt><dd><?= h($p['proveedor']) ?></dd></div>
  </dl>
  <div class="botones">
    <a class="boton pastilla" href="/inventario/<?= $p['id'] ?>"><?= $editar ? 'Movimientos y ajustes' : 'Movimientos' ?></a>
    <?php if ($editar && $p['activo']): ?><a class="boton pastilla" href="/compras/nuevo?producto=<?= $p['id'] ?>">Pedir</a><?php endif ?>
    <?php if ($yo['rol'] === 'administrador'): ?><a class="boton pastilla" href="/productos?editar=<?= $p['id'] ?>">Editar</a><?php endif ?>
  </div>
</div></aside>
<?php endif ?>
</div>
