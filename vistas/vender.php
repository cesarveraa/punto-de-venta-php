<h1 class="oculto">Vender</h1>
<?php if (!$turno): ?>
<form class="papel angosto" method="post" action="/caja/abrir"><?= sello() ?><input type="hidden" name="desde" value="vender">
  <h2>Abre tu caja para vender</h2>
  <label>Efectivo con el que empiezas (Bs) <input name="fondo" inputmode="decimal" autocomplete="off" required autofocus value="<?= h(escrito('fondo')) ?>"></label>
  <button>Abrir caja</button>
</form>
<?php return; endif ?>
<div class="mostrador">
  <section aria-label="Productos">
    <div class="buscar">
      <input id="buscar" type="search" placeholder="Buscar o leer un código de barras" aria-label="Buscar producto o leer un código de barras" autocomplete="off" autofocus>
      <small>Enter agrega el primero de la lista</small>
    </div>
    <?php $categoria = null; foreach ($productos as $p):
      if ($p['categoria'] !== $categoria): ?>
        <?= $categoria === null ? '' : '</div></div>' ?>
        <?php $categoria = $p['categoria'] ?>
        <div class="gondola"><h2><?= h($categoria) ?></h2><div class="estante">
      <?php endif;
      [$bs, $cent] = explode('.', $p['precio_venta']) ?>
      <button type="button" class="etiqueta" data-id="<?= $p['id'] ?>" data-codigo="<?= h($p['codigo']) ?>" data-nombre="<?= h($p['nombre']) ?>" data-precio="<?= $p['precio_venta'] ?>" data-hay="<?= $p['cantidad'] ?>"<?= $p['cantidad'] > 0 ? '' : ' disabled' ?>>
        <span class="nombre"><?= h($p['nombre']) ?></span>
        <span class="precio"><?= $bs ?><sup><?= $cent ?></sup> <small>Bs</small></span>
        <span class="hay"><?= $p['cantidad'] > 0 ? 'quedan ' . $p['cantidad'] : 'agotado' ?></span>
      </button>
    <?php endforeach ?>
    <?= $categoria === null ? '<p>Todavía no hay productos. Administración los agrega en Productos.</p>' : '</div></div>' ?>
    <p id="nada" hidden>Ningún producto coincide con la búsqueda.</p>
  </section>

  <form class="papel" method="post" id="venta"><?= sello() ?>
    <h2>Venta</h2>
    <p id="vacia">Toca una etiqueta para empezar.</p>
    <ul id="lista"></ul>
    <p class="total"><span>Total</span> <output id="total">0,00 Bs</output></p>
    <fieldset class="pago"><legend>Paga con</legend>
      <?php foreach (PAGOS as $k => $nombre): ?>
      <label><input type="radio" name="pago" value="<?= $k ?>"<?= $k === 'efectivo' ? ' checked' : '' ?>><span><?= $nombre ?></span></label>
      <?php endforeach ?>
    </fieldset>
    <div id="efectivo">
      <label>Recibido <input name="recibido" id="recibido" inputmode="decimal" autocomplete="off" placeholder="Monto exacto"></label>
      <p class="cambio"><span>Cambio</span> <output id="cambio">0,00 Bs</output></p>
    </div>
    <details><summary>Poner nombre y CI o NIT</summary>
      <label>CI o NIT <input name="ci" id="ci" autocomplete="off"></label>
      <label>Nombre <input name="cliente" id="cliente" autocomplete="off"></label>
    </details>
    <button id="cobrar" disabled>Cobrar</button>
  </form>
</div>
<a class="ir-venta" href="#venta" hidden>Ver la venta, <b></b></a>
<script src="/vender.js" defer></script>
