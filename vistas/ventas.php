<?php
$paginas = paginar($filas, $pagina, 50);
$unDia = $f['desde'] === $f['hasta'];
$hoy = $unDia && $f['desde'] === date('Y-m-d');
?>
<h1><?= $hoy ? 'Ventas de hoy' : ($unDia ? 'Ventas del ' . dia($f['desde']) : 'Ventas del ' . dia($f['desde']) . ' al ' . dia($f['hasta'])) ?></h1>
<form class="linea filtros">
  <label>Desde <input type="date" name="desde" value="<?= h($f['desde']) ?>" max="<?= date('Y-m-d') ?>"></label>
  <label>Hasta <input type="date" name="hasta" value="<?= h($f['hasta']) ?>" max="<?= date('Y-m-d') ?>"></label>
  <label>Atendió <select name="cajero"><?= opciones(['' => 'Todos'] + $cajeros, $f['cajero']) ?></select></label>
  <label>Pago <select name="pago"><?= opciones(['' => 'Todos'] + PAGOS, $f['pago']) ?></select></label>
  <label>Estado <select name="estado"><?= opciones(['' => 'Todas', 'vigentes' => 'Vigentes', 'anuladas' => 'Anuladas'], $f['estado']) ?></select></label>
  <label class="ancho">Ticket, cliente o producto <input type="search" name="buscar" value="<?= h($f['buscar']) ?>"></label>
  <button class="suave">Buscar</button>
</form>
<?php if (!$filas): ?>
<p>No hay ventas con esos datos. <?= $hoy ? '<a href="/vender">Registrar la primera</a>' : '' ?></p>
<?php return; endif ?>
<div class="titulo">
  <p class="cuenta"><b><?= bs($suma['total']) ?></b> en <?= plural($suma['ventas'], 'venta', 'ventas') ?><?= $suma['anuladas'] ? ', y ' . plural($suma['anuladas'], 'anulada', 'anuladas') : '' ?></p>
  <a class="boton suave" href="<?= enlace(['pagina' => null], '/ventas/csv') ?>">Descargar para Excel</a>
</div>
<div class="tabla"><table>
  <thead><tr><th>Ticket<th><?= $unDia ? 'Hora' : 'Fecha' ?><th>Atendió<th>Cliente<th>Pago<th class="n">Unidades<th class="n">Total</thead>
  <tbody>
  <?php foreach ($filas as $v): ?>
  <tr<?= $v['anulada'] ? ' class="anulada"' : '' ?>>
    <td><a href="/ventas/<?= $v['id'] ?>">N.º&nbsp;<?= $v['id'] ?></a><?= $v['anulada'] ? ' anulada' : '' ?>
    <td><?= $unDia ? '' : dia($v['fecha']) . ', ' ?><?= hora($v['fecha']) ?><td><?= h($v['cajero']) ?><td><?= h($v['cliente']) ?><td><?= PAGOS[$v['pago']] ?>
    <td class="n"><?= $v['unidades'] ?><td class="n"><?= bs($v['total']) ?><?= $v['devuelto'] > 0 ? '<small>devolvió ' . bs($v['devuelto']) . '</small>' : '' ?>
  <?php endforeach ?>
  </tbody>
</table></div>
<?= $paginas ?>
