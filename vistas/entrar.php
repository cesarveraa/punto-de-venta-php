<form class="papel" method="post" action="/entrar"><?= sello() ?>
  <h1>Abrir caja</h1>
  <label>Usuario <input name="usuario" autocomplete="username" autocapitalize="none" required autofocus></label>
  <label>Clave <input name="clave" type="password" autocomplete="current-password" required></label>
  <button>Entrar</button>
</form>
