<?php $titulo = 'Menú de opciones'; $suelta = true ?>
<nav class="opciones" aria-label="Opciones">
  <?php foreach (MENU as $r => [$nombre, $puestos]): if (!in_array($yo['rol'], $puestos, true)) continue ?>
  <a href="<?= $r ?>"><?= $nombre ?></a>
  <?php endforeach ?>
</nav>
