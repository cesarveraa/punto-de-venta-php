<?php
$titulo = $p['nombre'];
$suelta = true;
$paginas = paginar($movimientos, $pagina, 40);
$editar = $yo['rol'] !== 'cajero';
// Adónde lleva cada movimiento.
$enlaces = ['venta' => '/ventas/', 'anulación' => '/ventas/', 'devolución' => '/ventas/', 'compra' => '/compras/', 'envío' => '/traslados/', 'llegada' => '/traslados/', 'envío cancelado' => '/traslados/'];
$nombres = ['/ventas/' => 'ticket', '/compras/' => 'pedido', '/traslados/' => 'traslado'];
$puede = fn(string $r) => in_array($yo['rol'], $r === '/ventas/' ? CAJA : ALMACEN, true);
?>
<div class="mostrador">
  <section class="panel">
    <h2>Movimientos en <?= h($yo['zona']) ?></h2>
    <?php if (!$movimientos): ?><p>Todavía no hubo movimientos.</p><?php else: ?>
    <div class="tabla"><table>
      <thead><tr><th>Fecha<th>Movimiento<th>Quién<th class="n">Unidades<th class="n">Saldo</thead>
      <tbody>
      <?php foreach ($movimientos as $m): $r = $enlaces[$m['tipo']] ?? null ?>
      <tr><td><?= dia($m['fecha']) ?>, <?= hora($m['fecha']) ?>
        <td><?= mb_strtoupper(mb_substr($m['tipo'], 0, 1)) . mb_substr($m['tipo'], 1) ?><?php if ($r && $puede($r)): ?>, <a href="<?= $r . $m['documento'] ?>"><?= $nombres[$r] ?> <?= $m['documento'] ?></a><?php elseif ($r): ?>, <?= $nombres[$r] ?> <?= $m['documento'] ?><?php endif ?><?= $m['motivo'] !== '' ? '<small>' . h($m['motivo']) . '</small>' : '' ?>
        <td><?= h($m['quien']) ?><td class="n <?= $m['cantidad'] > 0 ? 'sube' : 'baja' ?>"><?= $m['cantidad'] > 0 ? '+' : '−' ?><?= abs($m['cantidad']) ?><td class="n"><b><?= $m['saldo'] ?></b>
      <?php endforeach ?>
      </tbody>
    </table></div>
    <?= $paginas ?>
    <?php if ($editar): ?><p><a href="/inventario/<?= $p['id'] ?>/csv">Descargar todos para Excel</a></p><?php endif ?>
    <?php endif ?>
  </section>
  <aside class="panel rojo"><div class="papel">
    <?= dibujo($p) ?>
    <p><?= h($p['categoria']) ?>, de <?= h($p['proveedor']) ?><?= $p['codigo'] ? '<br>Código ' . h($p['codigo']) : '' ?><?= $p['activo'] ? '' : '<br>Ya no se vende' ?></p>
    <dl class="cuentas detalle">
      <div><dt>Hay en <?= h($yo['zona']) ?></dt><dd><?= $p['cantidad'] ?></dd></div>
      <div><dt>Estado</dt><dd><?= nivel($p) ?></dd></div>
      <?php if ($p['en_camino']): ?><div><dt>En camino</dt><dd><?= $p['en_camino'] ?></dd></div><?php endif ?>
      <?php foreach ($p['otras'] as $o): ?><div><dt>En <?= h($o['zona']) ?></dt><dd><?= $o['cantidad'] ?></dd></div><?php endforeach ?>
    </dl>
    <?php if ($editar): ?>
    <h2>Corregir el stock</h2>
    <form method="post" action="/inventario/<?= $p['id'] ?>/ajustar"><?= sello() ?>
      <label>Cuántos hay de verdad <input type="number" name="hay" min="0" required value="<?= h(escrito('hay')) ?>"></label>
      <label>Motivo <select name="motivo"><?= opciones(array_combine(MOTIVOS, MOTIVOS), escrito('motivo')) ?></select></label>
      <button class="suave">Corregir</button>
    </form>
    <h2>Aviso de reposición</h2>
    <form method="post" action="/inventario/<?= $p['id'] ?>/minimo"><?= sello() ?>
      <label>Avisar cuando queden <input type="number" name="minimo" min="0" required value="<?= h(escrito('minimo', $p['minimo'])) ?>"></label>
      <button class="suave">Guardar mínimo</button>
    </form>
    <?php endif ?>
  </div></aside>
</div>
