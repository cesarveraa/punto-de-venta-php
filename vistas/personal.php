<?php $titulo = 'Personal'; $de = fn(string $n) => h(escrito($n, $f[$n] ?? '')) ?>
<h1>Personal</h1>
<details class="ficha"<?= $f || escrito('nombre') !== '' ? ' open' : '' ?>><summary class="boton suave"><?= $f ? 'Cambiar ' . h($f['nombre']) : 'Agregar persona' ?></summary>
  <form class="linea" method="post" action="/personal"><?= sello() ?><input type="hidden" name="id" value="<?= $f['id'] ?? '' ?>">
    <label>Nombre <input name="nombre" required maxlength="80" autocomplete="off" value="<?= $de('nombre') ?>"></label>
    <label>Usuario <input name="usuario" required pattern="[a-z0-9._\-]{3,30}" autocapitalize="none" autocomplete="off" value="<?= $de('usuario') ?>"></label>
    <label><?= $f ? 'Clave nueva' : 'Clave' ?> <input name="clave" type="password" minlength="8" autocomplete="new-password"<?= $f ? ' placeholder="Dejar la que tiene"' : ' required' ?>></label>
    <label>Puesto <select name="rol"><?= opciones(ROLES, escrito('rol', $f['rol'] ?? 'cajero')) ?></select></label>
    <label>Sucursal <select name="sucursal"><?= opciones($sucursales, escrito('sucursal', $f['sucursal_id'] ?? $yo['sucursal_id'])) ?></select></label>
    <button><?= $f ? 'Guardar cambios' : 'Agregar' ?></button>
    <?php if ($f): ?><a href="/personal">Cancelar</a><?php endif ?>
  </form>
</details>
<div class="tabla"><table>
  <thead><tr><th>Nombre<th>Usuario<th>Puesto<th>Sucursal<th></thead>
  <tbody>
  <?php foreach ($personal as $x): ?>
  <tr<?= $x['activo'] ? '' : ' class="apagada"' ?>><td><b><?= h($x['nombre']) ?></b><td><?= h($x['usuario']) ?><td><?= ROLES[$x['rol']] ?><td><?= h($x['zona']) ?>
    <td class="fila"><a href="/personal?editar=<?= $x['id'] ?>" aria-label="Editar a <?= h($x['nombre']) ?>">Editar</a>
      <?php if ($x['id'] !== $yo['id']): ?><form method="post" action="/personal/<?= $x['id'] ?>/activar"><?= sello() ?><button class="texto" name="activo" value="<?= $x['activo'] ? 0 : 1 ?>"><?= $x['activo'] ? 'Desactivar' : 'Activar' ?></button></form><?php endif ?>
  <?php endforeach ?>
  </tbody>
</table></div>
