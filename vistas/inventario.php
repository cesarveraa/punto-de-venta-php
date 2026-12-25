<?php
$editar = $yo['rol'] !== 'cajero';
$pocos = array_filter($productos, fn($p) => $p['cantidad'] <= $p['minimo']);
?>
<h1>Inventario</h1>
<p class="cuenta"><?= $pocos ? '<b>' . count($pocos) . '</b> ' . (count($pocos) === 1 ? 'producto' : 'productos') . ' en el mínimo o por debajo' : 'Todo está por encima del mínimo.' ?></p>
<div class="tabla"><table>
  <thead><tr><th>Producto<th>Categoría<th>Estado<th class="n">Hay<th class="n">Mínimo<?= $editar ? '<th>' : '' ?></thead>
  <tbody>
  <?php foreach ([...$pocos, ...array_diff_key($productos, $pocos)] as $p): ?>
  <tr>
    <td><b><?= h($p['nombre']) ?></b><td><?= h($p['categoria']) ?>
    <td><?= $p['cantidad'] === 0 ? '<span class="estado cero">Agotado</span>' : ($p['cantidad'] <= $p['minimo'] ? '<span class="estado poco">Por acabarse</span>' : 'Bien') ?>
    <?php if ($editar): $f = "f{$p['id']}" ?>
    <td class="n"><input form="<?= $f ?>" name="cantidad" type="number" min="0" required value="<?= $p['cantidad'] ?>" aria-label="Unidades de <?= h($p['nombre']) ?>">
    <td class="n"><input form="<?= $f ?>" name="minimo" type="number" min="0" required value="<?= $p['minimo'] ?>" aria-label="Mínimo de <?= h($p['nombre']) ?>">
    <td class="fila"><form id="<?= $f ?>" method="post"><?= sello() ?><input type="hidden" name="producto" value="<?= $p['id'] ?>"><button class="suave">Guardar</button></form>
      <?php if ($p['cantidad'] <= $p['minimo']): ?><a href="/pedidos?producto=<?= $p['id'] ?>">Pedir más</a><?php endif ?>
    <?php else: ?><td class="n"><?= $p['cantidad'] ?><td class="n"><?= $p['minimo'] ?><?php endif ?>
  <?php endforeach ?>
  </tbody>
</table></div>
