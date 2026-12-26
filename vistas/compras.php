<?php $paginas = paginar($pedidos, $pagina, 30) ?>
<div class="titulo"><h1>Pedidos a proveedores</h1><a class="boton" href="/compras/nuevo">Nuevo pedido</a></div>
<form class="linea filtros">
  <label>Estado <select name="estado"><?= opciones(['' => 'Todos'] + ESTADOS_PEDIDO, filtro('estado')) ?></select></label>
  <label>Proveedor <select name="proveedor"><?= opciones(['' => 'Todos'] + array_column($proveedores, 'nombre', 'id'), filtro('proveedor')) ?></select></label>
  <button class="suave">Buscar</button>
</form>
<?php if (!$pedidos): ?><p><?= filtro('estado') . filtro('proveedor') !== '' ? 'Ningún pedido coincide con la búsqueda.' : 'Todavía no hay pedidos en esta sucursal.' ?></p><?php return; endif ?>
<div class="tabla"><table>
  <thead><tr><th>Pedido<th>Proveedor<th>Pidió<th>Llega<th class="n">Productos<th class="n">Unidades<th class="n">Total<th>Estado</thead>
  <tbody>
  <?php foreach ($pedidos as $d): ?>
  <tr><td><a href="/compras/<?= $d['id'] ?>">N.º&nbsp;<?= $d['id'] ?></a><td><?= h($d['proveedor']) ?><td><?= h($d['pidio']) ?><td><?= dia($d['entrega']) ?><?= $d['atrasado'] ? '<small>atrasado</small>' : '' ?>
    <td class="n"><?= $d['productos'] ?><td class="n"><?= $d['estado'] === 'parcial' ? $d['llego'] . ' de ' : '' ?><?= $d['unidades'] ?><td class="n"><?= bs($d['total']) ?>
    <td><?= $d['abierto'] ? '<span class="estado ' . ($d['atrasado'] ? 'poco' : 'espera') . '">' . ESTADOS_PEDIDO[$d['estado']] . '</span>' : ESTADOS_PEDIDO[$d['estado']] ?>
  <?php endforeach ?>
  </tbody>
</table></div>
<?= $paginas ?>
