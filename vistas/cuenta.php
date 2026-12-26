<?php $titulo = 'Mi cuenta' ?>
<form class="papel angosto" method="post"><?= sello() ?>
  <h1>Mi cuenta</h1>
  <p><?= h($yo['nombre']) ?>, usuario <?= h($yo['usuario']) ?><br><?= ROLES[$yo['rol']] ?>, sucursal <?= h($yo['zona']) ?></p>
  <input type="hidden" autocomplete="username" value="<?= h($yo['usuario']) ?>">
  <label>Clave actual <input name="actual" type="password" required autocomplete="current-password"></label>
  <label>Clave nueva <input name="nueva" type="password" required minlength="8" autocomplete="new-password"></label>
  <label>Repite la clave nueva <input name="repetida" type="password" required minlength="8" autocomplete="new-password"></label>
  <button>Cambiar clave</button>
</form>
