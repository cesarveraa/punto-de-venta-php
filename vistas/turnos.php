<?php $titulo = 'Cajas anteriores'; $paginas = paginar($turnos, $pagina, 30) ?>
<h1>Cajas anteriores</h1>
<?php if (!$turnos): ?><p>Todavía no se abrió ninguna caja en esta sucursal.</p><?php return; endif ?>
<div class="tabla"><table>
  <thead><tr><th>Caja<th>Atendió<th>Día<th>Horario<th class="n">Ventas<th class="n">Vendido<th class="n">Contado<th>Resultado</thead>
  <tbody>
  <?php foreach ($turnos as $t): ?>
  <tr><td><a href="/turnos/<?= $t['id'] ?>">N.º&nbsp;<?= $t['id'] ?></a><td><?= h($t['cajero']) ?><td><?= dia($t['abierto']) ?>
    <td><?= hora($t['abierto']) ?> a <?= $t['cerrado'] ? hora($t['cerrado']) : 'ahora' ?><td class="n"><?= $t['ventas'] ?><td class="n"><?= bs($t['vendido']) ?>
    <td class="n"><?= $t['cerrado'] ? bs($t['contado']) : '' ?><td><?= $t['cerrado'] ? cuadre($t['diferencia']) : '<span class="estado espera">Abierta</span>' ?>
  <?php endforeach ?>
  </tbody>
</table></div>
<?= $paginas ?>
