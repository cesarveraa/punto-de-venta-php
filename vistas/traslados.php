<?php $titulo = 'Traslados'; $paginas = paginar($traslados, $pagina, 30) ?>
<div class="titulo"><h1>Traslados entre sucursales</h1><a class="boton" href="/traslados/nuevo">Enviar productos</a></div>
<?php if (!$traslados): ?><p>Todavía no hubo traslados en esta sucursal.</p><?php return; endif ?>
<div class="tabla"><table>
  <thead><tr><th>Traslado<th>De<th>A<th>Salió<th>Envió<th class="n">Unidades<th>Estado</thead>
  <tbody>
  <?php foreach ($traslados as $t): ?>
  <tr><td><a href="/traslados/<?= $t['id'] ?>">N.º&nbsp;<?= $t['id'] ?></a><td><?= h($t['origen']) ?><td><?= h($t['destino']) ?><td><?= dia($t['enviado']) ?>, <?= hora($t['enviado']) ?><td><?= h($t['envio']) ?><td class="n"><?= $t['unidades'] ?>
    <td><?= $t['estado'] === 'en camino' ? '<span class="estado espera">' . ($t['destino_id'] === $yo['sucursal_id'] ? 'Por confirmar' : 'En camino') . '</span>' : ucfirst($t['estado']) ?>
  <?php endforeach ?>
  </tbody>
</table></div>
<?= $paginas ?>
