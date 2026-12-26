<?php $titulo = 'Nuevo pedido' ?>
<h1>Nuevo pedido</h1>
<form class="linea filtros">
  <label>Proveedor <select name="proveedor" required data-enviar><?= opciones(['' => 'Elige uno'] + array_column($proveedores, 'nombre', 'id'), $v['id'] ?? '') ?></select></label>
  <button class="suave">Ver sus productos</button>
</form>
<?php if (!$v) return ?>
<?php if (!$productos): ?><p><?= h($v['nombre']) ?> no tiene productos a la venta.</p><?php return; endif ?>
<p>Las cantidades sugeridas cubren lo vendido en las últimas dos semanas más el mínimo, sin contar lo que ya hay ni lo que está en camino.</p>
<form method="post" action="/compras" data-sumar><?= sello() ?><input type="hidden" name="proveedor" value="<?= $v['id'] ?>">
  <div class="tabla"><table>
    <thead><tr><th>Producto<th class="n">Hay<th class="n">Mínimo<th class="n">En camino<th class="n">Vendió en 2 semanas<th class="n">Costo<th class="n">Pides</thead>
    <tbody>
    <?php foreach ($productos as $p): ?>
    <tr><td><b><?= h($p['nombre']) ?></b><small><?= h($p['categoria']) ?></small><td class="n"><?= $p['cantidad'] ?><td class="n"><?= $p['minimo'] ?><td class="n"><?= $p['en_camino'] ?: '' ?><td class="n"><?= $p['vendidas'] ?><td class="n"><?= bs($p['precio_compra']) ?>
      <td class="n"><input type="number" name="cantidad[<?= $p['id'] ?>]" min="0" placeholder="0" data-vale="<?= centavos($p['precio_compra']) ?>" aria-label="Unidades de <?= h($p['nombre']) ?>" value="<?= h(escrito('cantidad', [])[$p['id']] ?? ($p['sugerido'] ?: '')) ?>">
    <?php endforeach ?>
    </tbody>
  </table></div>
  <p class="cuenta">Total del pedido <b data-suma>0,00 Bs</b></p>
  <div class="linea">
    <label>Llega el <input type="date" name="entrega" required min="<?= date('Y-m-d') ?>" value="<?= h(escrito('entrega', date('Y-m-d', strtotime("+{$v['dias_entrega']} days")))) ?>"></label>
    <label class="ancho">Nota para el proveedor <input name="nota" maxlength="200" value="<?= h(escrito('nota')) ?>"></label>
    <button>Hacer el pedido</button>
  </div>
</form>
