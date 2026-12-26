<?php $titulo = 'Realizar venta'; $suelta = (bool) $turno ?>
<?php if (!$turno): ?>
<form class="papel angosto" method="post" action="/caja/abrir"><?= sello() ?><input type="hidden" name="desde" value="vender">
  <h2>Abre tu caja para vender</h2>
  <label>Efectivo con el que empiezas (Bs) <input name="fondo" inputmode="decimal" autocomplete="off" required autofocus value="<?= h(escrito('fondo')) ?>"></label>
  <button>Abrir caja</button>
</form>
<?php return; endif ?>
<div class="mostrador">
  <section class="panel" aria-label="Productos">
    <div class="buscar">
      <input id="buscar" type="search" placeholder="Buscar o leer un código de barras" aria-label="Buscar producto o leer un código de barras" autocomplete="off" autofocus>
      <select id="categoria" aria-label="Categoría"><?= opciones(['' => 'Todas las categorías'] + array_column($productos, 'categoria', 'categoria'), '') ?></select>
    </div>
    <div class="productos">
    <?php foreach ($productos as $p): ?>
      <article class="producto<?= $p['cantidad'] > 0 ? '' : ' agotado' ?>" data-id="<?= $p['id'] ?>" data-codigo="<?= h($p['codigo']) ?>" data-nombre="<?= h($p['nombre']) ?>" data-categoria="<?= h($p['categoria']) ?>" data-precio="<?= $p['precio_venta'] ?>" data-hay="<?= $p['cantidad'] ?>">
        <?= dibujo($p) ?>
        <h2 class="nombre"><?= h($p['nombre']) ?></h2>
        <p>Precio: <b><?= bs($p['precio_venta']) ?></b><br>Cantidad: <?= $p['cantidad'] ?></p>
        <?php if ($p['cantidad'] > 0): ?>
        <div class="poner"><button type="button" class="pastilla" aria-label="Agregar <?= h($p['nombre']) ?>">Agregar</button>
          <input type="number" min="1" max="<?= $p['cantidad'] ?>" value="1" aria-label="Cuántas unidades de <?= h($p['nombre']) ?>"></div>
        <?php else: ?><p><span class="estado cero">Agotado</span></p><?php endif ?>
      </article>
    <?php endforeach ?>
    </div>
    <?php if (!$productos): ?><p>Todavía no hay productos. Administración los agrega en Productos.</p><?php endif ?>
    <p id="nada" hidden>Ningún producto coincide con la búsqueda.</p>
  </section>

  <form class="panel rojo" method="post" id="venta"><?= sello() ?><div class="papel">
    <h2>Venta</h2>
    <p>Detalles de la venta</p>
    <div class="detalle">
      <p id="vacia">Agrega un producto para empezar.</p>
      <ul id="lista"></ul>
    </div>
    <p class="total"><span>Total</span> <output id="total">0,00 Bs</output></p>
    <fieldset class="pago"><legend>Método de pago</legend>
      <?php foreach (PAGOS as $k => $nombre): ?>
      <label><input type="radio" name="pago" value="<?= $k ?>"<?= $k === 'efectivo' ? ' checked' : '' ?>><span><?= $nombre ?></span></label>
      <?php endforeach ?>
    </fieldset>
    <div id="efectivo">
      <label>Recibido <input name="recibido" id="recibido" inputmode="decimal" autocomplete="off" placeholder="Monto exacto"></label>
      <p class="cambio"><span>Cambio</span> <output id="cambio">0,00 Bs</output></p>
    </div>
    <details><summary>Datos del cliente</summary>
      <label>CI o NIT <input name="ci" id="ci" autocomplete="off"></label>
      <label>Nombre <input name="cliente" id="cliente" autocomplete="off"></label>
    </details>
    <button id="cobrar" disabled>Realizar venta</button>
  </div></form>
</div>
<a class="ir-venta" href="#venta" hidden>Ver la venta, <b></b></a>
<script src="/vender.js" defer></script>
