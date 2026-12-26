<?php $titulo = 'Devolver productos' ?>
<h1>Devolver productos del ticket N.º <?= $v['id'] ?></h1>
<p><?= dia($v['fecha']) ?>, <?= hora($v['fecha']) ?>. Pagó con <?= mb_strtolower(PAGOS[$v['pago']]) ?><?= $v['cliente'] ? ', ' . h($v['cliente']) : '' ?>.</p>
<?php if (!$turno): ?>
<p>El dinero sale de tu caja, así que primero tienes que <a href="/caja">abrirla</a>.</p>
<?php return; endif ?>
<form method="post" data-sumar><?= sello() ?>
  <div class="tabla"><table>
    <thead><tr><th>Producto<th class="n">Precio<th class="n">Llevó<th class="n">Ya devolvió<th class="n">Devuelve ahora<th>Estado del producto</thead>
    <tbody>
    <?php foreach ($v['lineas'] as $l): $p = $l['producto_id']; $queda = $l['cantidad'] - $l['devueltas'] ?>
    <tr><td><b><?= h($l['nombre']) ?></b><td class="n"><?= bs($l['precio']) ?><td class="n"><?= $l['cantidad'] ?><td class="n"><?= $l['devueltas'] ?: '' ?>
      <td class="n"><?php if ($queda): ?><input type="number" name="vuelven[<?= $p ?>]" min="0" max="<?= $queda ?>" placeholder="0" data-vale="<?= centavos($l['precio']) ?>" aria-label="Cuántas unidades de <?= h($l['nombre']) ?> devuelve" value="<?= h(escrito('vuelven', [])[$p] ?? '') ?>"><?php endif ?>
      <td><?php if ($queda): ?><label class="marcar"><input type="checkbox" name="danado[<?= $p ?>]" value="1"<?= isset(escrito('danado', [])[$p]) ? ' checked' : '' ?>> No vuelve al estante</label><?php endif ?>
    <?php endforeach ?>
    </tbody>
  </table></div>
  <p class="cuenta">Se devuelve <b data-suma>0,00 Bs</b></p>
  <div class="linea">
    <label class="ancho">Motivo <input name="motivo" required maxlength="120" list="motivos" value="<?= h(escrito('motivo')) ?>"></label>
    <datalist id="motivos"><option value="Producto en mal estado"><option value="Se equivocó de producto"><option value="Vencido"></datalist>
    <button>Registrar devolución</button>
    <a href="/ventas/<?= $v['id'] ?>">Volver al ticket</a>
  </div>
</form>
