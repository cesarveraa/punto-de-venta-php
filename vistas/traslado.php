<?php $titulo = "Traslado N.º {$t['id']}"; $llega = $t['destino_id'] === $yo['sucursal_id'] ?>
<article class="papel angosto">
  <h1><?= $titulo ?></h1>
  <p>De <?= h($t['origen']) ?> a <?= h($t['destino']) ?><br>Envió <?= h($t['envio']) ?>, <?= dia($t['enviado']) ?> a las <?= hora($t['enviado']) ?>
  <?php if ($t['cerrado']): ?><br><?= $t['estado'] === 'recibido' ? 'Recibió' : 'Canceló' ?> <?= h($t['cerro']) ?>, <?= dia($t['cerrado']) ?> a las <?= hora($t['cerrado']) ?><?php endif ?></p>
  <table><?php foreach ($t['lineas'] as $l): ?><tr><td><?= h($l['nombre']) ?><td class="n"><?= $l['cantidad'] ?><?php endforeach ?></table>
  <p class="total"><span>Unidades</span> <b><?= $t['unidades'] ?></b></p>
</article>
<div class="acciones">
  <?php if ($t['estado'] === 'en camino'): ?>
  <form method="post" action="/traslados/<?= $t['id'] ?>/cerrar"><?= sello() ?>
    <?php if ($llega): ?><p>Cuenta los productos antes de confirmar. Entran al inventario al recibirlos.</p><button name="estado" value="recibido">Confirmar que llegó</button>
    <?php else: ?><p>En <?= h($t['destino']) ?> tienen que confirmar cuando llegue.</p><button class="suave" name="estado" value="cancelado">Cancelar el envío</button><?php endif ?>
  </form>
  <?php endif ?>
  <div class="botones"><button type="button" class="suave" data-imprimir>Imprimir</button><a class="boton suave" href="/traslados">Ver los traslados</a></div>
</div>
