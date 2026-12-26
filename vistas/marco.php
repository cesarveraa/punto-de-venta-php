<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titulo) ?> | Punto de venta</title>
<link rel="icon" href="/icono.svg">
<link rel="stylesheet" href="/estilo.css">
<script src="/comun.js" defer></script>
</head>
<body class="pagina-<?= h($vista) ?>">
<?php if ($yo): ?>
<header class="barra">
  <nav aria-label="Secciones">
    <?php foreach (MENU as $r => [$nombre, $puestos]): if (!in_array($yo['rol'], $puestos, true)) continue ?>
    <a href="<?= $r ?>"<?= $r === $seccion ? ' aria-current="page"' : '' ?>><?= $nombre ?></a>
    <?php endforeach ?>
  </nav>
  <div class="quien">
    <?php if ($yo['rol'] === 'administrador'): ?>
    <form method="post" action="/sucursales/trabajar"><?= sello() ?><input type="hidden" name="volver" value="<?= h('/' . (explode('/', $ruta)[1] ?? '')) ?>">
      <select name="sucursal" aria-label="Sucursal" data-enviar><?= opciones(array_column(sucursales(), 'zona', 'id'), $yo['sucursal_id']) ?></select>
      <noscript><button class="suave">Cambiar</button></noscript>
    </form>
    <a href="/cuenta"><?= h($yo['nombre']) ?></a>
    <?php else: ?>
    <a href="/cuenta"><?= h($yo['nombre']) ?><small>Sucursal <?= h($yo['zona']) ?></small></a>
    <?php endif ?>
    <form method="post" action="/salir"><?= sello() ?><button class="suave">Salir</button></form>
  </div>
</header>
<?php endif ?>
<main>
<?php if ($yo && isset(PESTANAS[$seccion])): ?>
<nav class="pestanas" aria-label="<?= MENU[$seccion][0] ?>">
  <?php foreach (PESTANAS[$seccion] as $r => $nombre): if ($yo['rol'] === 'cajero' && $r === '/traslados') continue ?>
  <a href="<?= $r ?>"<?= str_starts_with("$ruta/", "$r/") ? ' aria-current="page"' : '' ?>><?= $nombre ?></a>
  <?php endforeach ?>
</nav>
<?php endif ?>
<?php if ($aviso): ?><p class="aviso<?= $aviso[1] ? ' mal' : '' ?>" role="status"><?= h($aviso[0]) ?></p><?php endif ?>
<?= $contenido ?>
</main>
</body>
</html>
