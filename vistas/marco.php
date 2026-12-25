<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(SECCIONES[$seccion ?? ''][0] ?? 'Entrar') ?> | Punto de venta</title>
<link rel="icon" href="/icono.svg">
<link rel="stylesheet" href="/estilo.css">
</head>
<body class="<?= h($vista) ?>">
<?php if ($yo): ?>
<header class="barra">
  <nav aria-label="Secciones">
    <?php foreach ($mias as $r => [$nombre]): ?>
    <a href="<?= $r ?>"<?= $r === $seccion ? ' aria-current="page"' : '' ?>><?= $nombre ?></a>
    <?php endforeach ?>
  </nav>
  <form method="post" action="/salir"><?= sello() ?>
    <span><?= h($yo['nombre']) ?><small>Sucursal <?= h($yo['zona']) ?></small></span>
    <button class="suave">Salir</button>
  </form>
</header>
<?php endif ?>
<main>
<?php if ($aviso): ?><p class="aviso<?= $aviso[1] ? ' mal' : '' ?>" role="status"><?= h($aviso[0]) ?></p><?php endif ?>
<?php require __DIR__ . "/$vista.php" ?>
</main>
</body>
</html>
