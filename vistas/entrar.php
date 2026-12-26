<?php $suelta = true ?>
<form class="acceso" method="post" action="/entrar"><?= sello() ?>
  <img src="/icono.svg" alt="" width="120" height="120">
  <h1>Punto de venta</h1>
  <label>Usuario <input name="usuario" autocomplete="username" autocapitalize="none" required autofocus></label>
  <label>Clave <input name="clave" type="password" autocomplete="current-password" required></label>
  <button>Iniciar sesión</button>
</form>
