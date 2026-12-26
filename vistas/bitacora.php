<?php $titulo = 'Bitácora'; $paginas = paginar($filas, $pagina, 50) ?>
<h1>Bitácora</h1>
<p>Quién cambió precios, cuentas, sucursales y proveedores, y quién anuló ventas.</p>
<form class="linea filtros">
  <label>Persona <select name="quien"><?= opciones(['' => 'Todas'] + $personal, filtro('quien')) ?></select></label>
  <label>Tema <select name="tema"><?= opciones(['' => 'Todos'] + $temas, filtro('tema')) ?></select></label>
  <button class="suave">Buscar</button>
</form>
<?php if (!$filas): ?><p>No hay cambios anotados.</p><?php return; endif ?>
<div class="tabla"><table>
  <thead><tr><th>Fecha<th>Persona<th>Tema<th>Qué hizo</thead>
  <tbody><?php foreach ($filas as $b): ?><tr><td><?= dia($b['fecha']) ?>, <?= hora($b['fecha']) ?><td><?= h($b['nombre']) ?><td><?= h($b['tema']) ?><td><?= h($b['detalle']) ?><?php endforeach ?></tbody>
</table></div>
<?= $paginas ?>
