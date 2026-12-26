<?php $titulo = "Pedido N.º {$d['id']}" ?>
<div class="titulo">
  <h1><?= $titulo ?></h1>
  <p><span class="estado <?= ['pendiente' => 'espera', 'parcial' => 'espera', 'recibido' => 'bien', 'cancelado' => 'cero'][$d['estado']] ?>"><?= ESTADOS_PEDIDO[$d['estado']] ?></span></p>
</div>
<p><?= h($d['proveedor']) ?><?= $d['contacto'] !== '' ? ', ' . h($d['contacto']) : '' ?><?= $d['telefono'] !== '' ? ', ' . h($d['telefono']) : '' ?><br>
  Pidió <?= h($d['pidio']) ?> el <?= dia($d['creado']) ?>. <?= $d['abierto'] ? ($d['atrasado'] ? 'Tenía que llegar' : 'Llega') : 'Para' ?> el <?= dia($d['entrega']) ?>.<?= $d['nota'] !== '' ? '<br>Nota: ' . h($d['nota']) : '' ?></p>
<form method="post" action="/compras/<?= $d['id'] ?>/recibir" data-sumar><?= sello() ?>
  <div class="tabla"><table>
    <thead><tr><th>Producto<th class="n">Pedido<th class="n">Ya llegó<?php if ($d['abierto']): ?><th class="n">Llega ahora<th class="n">Costo (Bs)<?php else: ?><th class="n">Costo<th class="n">Importe<?php endif ?></thead>
    <tbody>
    <?php foreach ($d['lineas'] as $l): $p = $l['producto_id'] ?>
    <tr><td><b><?= h($l['nombre']) ?></b><td class="n"><?= $l['cantidad'] ?><td class="n"><?= $l['llego'] ?: '' ?>
      <?php if (!$d['abierto']): ?><td class="n"><?= bs($l['costo']) ?><td class="n"><?= bs($l['costo'] * $l['llego']) ?>
      <?php elseif (!$l['falta']): ?><td class="n">Completo<td class="n">
      <?php else: ?>
      <td class="n"><input type="number" name="llego[<?= $p ?>]" min="0" max="<?= $l['falta'] ?>" aria-label="Cuántas unidades de <?= h($l['nombre']) ?> llegaron" value="<?= h(escrito('llego', [])[$p] ?? $l['falta']) ?>">
      <td class="n"><input name="costo[<?= $p ?>]" inputmode="decimal" aria-label="Costo de <?= h($l['nombre']) ?>" value="<?= h(escrito('costo', [])[$p] ?? conComa($l['costo'])) ?>">
      <?php endif ?>
    <?php endforeach ?>
    </tbody>
  </table></div>
  <?php if ($d['abierto']): ?>
  <div class="linea"><button>Registrar lo que llegó</button></div>
  <?php endif ?>
</form>
<?php if ($d['entregas']): ?>
<h2>Entregas</h2>
<div class="tabla"><table>
  <thead><tr><th>Fecha<th>Recibió<th class="n">Unidades<th class="n">Costo</thead>
  <tbody><?php foreach ($d['entregas'] as $e): ?><tr><td><?= dia($e['fecha']) ?>, <?= hora($e['fecha']) ?><td><?= h($e['recibio']) ?><td class="n"><?= $e['unidades'] ?><td class="n"><?= bs($e['total']) ?><?php endforeach ?></tbody>
</table></div>
<?php endif ?>
<?php if ($d['abierto']): ?>
<details class="ficha"><summary><?= $d['estado'] === 'pendiente' ? 'Cancelar el pedido' : 'Cerrar con lo que llegó' ?></summary>
  <form method="post" action="/compras/<?= $d['id'] ?>/cerrar"><?= sello() ?>
    <p><?= $d['estado'] === 'pendiente' ? 'No llegó nada todavía, así que el pedido queda cancelado.' : 'Lo que falta deja de contarse como en camino.' ?></p>
    <button><?= $d['estado'] === 'pendiente' ? 'Cancelar el pedido' : 'Cerrar el pedido' ?></button>
  </form>
</details>
<?php endif ?>
<p><a href="/compras">Ver los pedidos</a></p>
