<h1>Pedidos a proveedores</h1>
<form class="linea" method="post"><?= sello() ?>
  <label>Producto <select name="producto" required><option value="">Elige uno</option>
    <?php foreach ($productos as $p): ?><option value="<?= $p['id'] ?>"<?= $p['id'] === $elegido ? ' selected' : '' ?>><?= h($p['nombre']) ?> (hay <?= $p['cantidad'] ?>)</option><?php endforeach ?>
  </select></label>
  <label>Unidades <input name="cantidad" type="number" min="1" required></label>
  <label>Llega el <input name="entrega" type="date" min="<?= date('Y-m-d') ?>" required></label>
  <button>Pedir</button>
</form>
<?php if (!$pedidos): ?><p>Todavía no hay pedidos.</p><?php else: ?>
<div class="tabla"><table>
  <thead><tr><th>Producto<th>Proveedor<th>Pidió<th>Llega<th class="n">Unidades<th>Estado</thead>
  <tbody>
  <?php foreach ($pedidos as $d): ?>
  <tr>
    <td><b><?= h($d['producto']) ?></b><td><?= h($d['proveedor']) ?><td><?= h($d['pidio']) ?><td><?= dia($d['entrega']) ?><td class="n"><?= $d['cantidad'] ?>
    <td class="fila"><?php if ($d['estado'] === 'pendiente'): ?>
      <form method="post" action="/pedidos/cerrar"><?= sello() ?><input type="hidden" name="pedido" value="<?= $d['id'] ?>">
        <button name="estado" value="entregado">Ya llegó</button> <button class="suave" name="estado" value="cancelado">Cancelar pedido</button></form>
      <?php else: ?><?= ucfirst($d['estado']) ?><?php endif ?>
  <?php endforeach ?>
  </tbody>
</table></div>
<?php endif ?>
