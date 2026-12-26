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
  <a class="icono" href="/menu" aria-label="Menú de opciones"><img src="/icono.svg" alt="" width="56" height="56"></a>
  <h1><?= h($titulo) ?></h1>
  <p class="quien"><a href="/cuenta" title="Mi cuenta"><?= h($yo['nombre']) ?></a>
    <small><span>Sucursal </span><?= h($yo['zona']) ?><?php if ($yo['rol'] === 'administrador' && $vista !== 'elegir-sucursal'): ?>, <a href="/elegir-sucursal<?= $vista === 'menu' ? '' : '?volver=' . h($seccion) ?>">cambiar</a><?php endif ?></small></p>
  <?php if ($vista === 'menu' || $vista === 'elegir-sucursal'): ?>
  <form method="post" action="/salir"><?= sello() ?><button>Salir</button></form>
  <?php else: ?>
  <a class="boton" href="/menu">Menú</a>
  <?php endif ?>
</header>
<?php endif ?>
<main>
<?php if ($yo && $pestanas = pestanas($seccion, $yo['rol'])): ?>
<nav class="pestanas" aria-label="Secciones">
  <?php foreach ($pestanas as $r): ?>
  <a href="<?= $r ?>"<?= $r === $seccion ? ' aria-current="page"' : '' ?>><?= MENU[$r][0] ?></a>
  <?php endforeach ?>
</nav>
<?php endif ?>
<?php if ($aviso): ?><p class="aviso<?= $aviso[1] ? ' mal' : '' ?>" role="status"><?= h($aviso[0]) ?></p><?php endif ?>
<?= $suelta ? $contenido : "<div class=\"hoja\">$contenido</div>" ?>
</main>
</body>
</html>
