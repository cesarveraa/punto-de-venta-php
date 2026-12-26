<?php $titulo = 'Realizar pedido'; $suelta = (bool) $v && $productos ?>
<?php ob_start() ?>
<form class="linea filtros">
  <label>Proveedor <select name="proveedor" required data-enviar><?= opciones(['' => 'Elige uno'] + array_column($proveedores, 'nombre', 'id'), $v['id'] ?? '') ?></select></label>
  <button class="suave">Ver sus productos</button>
</form>
<?php $elegir = ob_get_clean() ?>
<?php if (!$v): echo $elegir; return; endif ?>
<?php if (!$productos): echo $elegir ?><p><?= h($v['nombre']) ?> no tiene productos a la venta.</p><?php return; endif ?>
<div class="lado">
  <section class="hoja">
    <h2>Productos</h2>
    <?= $elegir ?>
    <p class="nota">Las cantidades sugeridas cubren lo vendido en las últimas dos semanas más el mínimo, sin contar lo que ya hay ni lo que está en camino.</p>
    <div class="tabla"><table>
      <thead><tr><th>Producto<th class="n">Hay<th class="n">Mínimo<th class="n">En camino<th class="n">Vendió en 2 semanas<th class="n">Costo<th class="n">Pides</thead>
      <tbody>
      <?php foreach ($productos as $p): ?>
      <tr><td><span class="con-dibujo"><?= dibujo($p) ?><span><b><?= h($p['nombre']) ?></b><small><?= h($p['categoria']) ?></small></span></span><td class="n"><?= $p['cantidad'] ?><td class="n"><?= $p['minimo'] ?><td class="n"><?= $p['en_camino'] ?: '' ?><td class="n"><?= $p['vendidas'] ?><td class="n"><?= bs($p['precio_compra']) ?>
        <td class="n"><input form="pedido" type="number" name="cantidad[<?= $p['id'] ?>]" min="0" placeholder="0" data-vale="<?= centavos($p['precio_compra']) ?>" data-nombre="<?= h($p['nombre']) ?>" aria-label="Unidades de <?= h($p['nombre']) ?>" value="<?= h(escrito('cantidad', [])[$p['id']] ?? ($p['sugerido'] ?: '')) ?>">
      <?php endforeach ?>
      </tbody>
    </table></div>
  </section>
  <form class="hoja" id="pedido" method="post" action="/compras" data-sumar><?= sello() ?><input type="hidden" name="proveedor" value="<?= $v['id'] ?>">
    <h2>Pedido</h2>
    <p><?= h($v['nombre']) ?></p>
    <ul class="detalle" data-resumen="Escribe cuántas unidades pides de cada producto."></ul>
    <p class="total"><span>Total</span> <b data-suma>0,00 Bs</b></p>
    <label>Llega el <input type="date" name="entrega" required min="<?= date('Y-m-d') ?>" value="<?= h(escrito('entrega', date('Y-m-d', strtotime("+{$v['dias_entrega']} days")))) ?>"></label>
    <label>Nota para el proveedor <input name="nota" maxlength="200" value="<?= h(escrito('nota')) ?>"></label>
    <button>Hacer el pedido</button>
  </form>
</div>
