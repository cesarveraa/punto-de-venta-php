<h1>Personal</h1>
<form class="linea" method="post"><?= sello() ?>
  <label>Nombre <input name="nombre" required maxlength="80" autocomplete="off"></label>
  <label>Usuario <input name="usuario" required pattern="[a-z0-9._\-]{3,30}" autocapitalize="none" autocomplete="off"></label>
  <label>Clave <input name="clave" type="password" required minlength="8" autocomplete="new-password"></label>
  <label>Puesto <select name="rol"><?php foreach (array_reverse(ROLES) as $k => $n): ?><option value="<?= $k ?>"><?= $n ?></option><?php endforeach ?></select></label>
  <label>Sucursal <select name="sucursal"><?php foreach ($sucursales as $s): ?><option value="<?= $s['id'] ?>"><?= h($s['zona']) ?></option><?php endforeach ?></select></label>
  <button>Agregar</button>
</form>
<div class="tabla"><table>
  <thead><tr><th>Nombre<th>Usuario<th>Puesto<th>Sucursal<th></thead>
  <tbody>
  <?php foreach ($personal as $f): ?>
  <tr<?= $f['activo'] ? '' : ' class="anulada"' ?>><td><b><?= h($f['nombre']) ?></b><td><?= h($f['usuario']) ?><td><?= ROLES[$f['rol']] ?><td><?= h($f['zona']) ?>
    <td><?php if ($f['id'] === $yo['id']): ?>Tu cuenta<?php else: ?>
      <form method="post" action="/personal/activar"><?= sello() ?><input type="hidden" name="id" value="<?= $f['id'] ?>">
      <button class="suave" name="activo" value="<?= $f['activo'] ? 0 : 1 ?>"><?= $f['activo'] ? 'Desactivar' : 'Activar' ?></button></form><?php endif ?>
  <?php endforeach ?>
  </tbody>
</table></div>
