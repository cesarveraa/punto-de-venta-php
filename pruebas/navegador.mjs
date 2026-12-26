// Una tarde en la tienda, con un navegador de verdad. Cambia los datos de ejemplo.
// Necesita Node y Chrome: npm install --no-save --prefix . playwright-core@1 && node pruebas/navegador.mjs
import assert from 'node:assert/strict';
import { chromium } from 'playwright-core';

const navegador = await chromium.launch({ channel: 'chrome' });
const errores = [];

async function entrar(usuario, clave, ancho = 1280) {
  const contexto = await navegador.newContext({ baseURL: process.env.WEB ?? 'http://127.0.0.1:8080', viewport: { width: ancho, height: 800 } });
  const p = await contexto.newPage();
  p.setDefaultTimeout(8000);
  p.on('pageerror', e => errores.push(`${p.url()}: ${e.message}`));
  await p.goto('/');
  await p.fill('[name=usuario]', usuario);
  await p.fill('[name=clave]', clave);
  await p.getByRole('button', { name: 'Iniciar sesión' }).click();
  await p.waitForURL(u => u.pathname !== '/');
  return p;
}

async function lee(p, donde) {
  return (await p.locator(donde).first().innerText()).replaceAll('\u00a0', ' ').trim();
}

async function paso(que, f) {
  try {
    await f();
    console.log(`bien   ${que}`);
  } catch (e) {
    console.log(`FALLA  ${que}: ${e.message}`);
    process.exit(1);
  }
}

const caja = await entrar('tarde', 'caja1234');
await paso('se vende con el lector de códigos y con el buscador, y el cambio sale solo', async () => {
  await caja.goto('/caja');
  if (await caja.getByRole('button', { name: 'Cerrar caja' }).count()) {
    await caja.getByRole('button', { name: 'Cerrar caja' }).click();
    await caja.goto('/caja');
  }
  await caja.fill('[name=fondo]', '100');
  await caja.getByRole('button', { name: 'Abrir caja' }).click();
  await caja.goto('/vender');
  await caja.fill('#buscar', await caja.locator('[data-nombre="Leche entera 1 L"]').getAttribute('data-codigo'));
  await caja.press('#buscar', 'Enter');
  await caja.fill('#buscar', 'pan');
  assert.deepEqual(await caja.locator('.producto:visible .nombre').allInnerTexts(), ['Pan molde integral']);
  await caja.press('#buscar', 'Enter');
  await caja.fill('#buscar', '');
  await caja.selectOption('#categoria', 'Limpieza');
  assert.equal(await caja.locator('.producto:visible').count(), 5);
  await caja.getByLabel('Cuántas unidades de Esponja 3 u.').fill('3');
  await caja.getByLabel('Agregar Esponja 3 u.').click();
  assert.equal(await lee(caja, '#total'), '42,00 Bs');
  await caja.getByLabel('Quitar Esponja 3 u.').click();
  await caja.getByLabel('Agregar uno: Leche entera 1 L').click();
  assert.equal(await lee(caja, '#total'), '29,50 Bs');
  await caja.fill('#recibido', '20');
  assert.equal(await lee(caja, '.cambio'), 'Falta 9,50 Bs'.replace(' ', '\n'));
  assert.equal(await caja.locator('#cobrar').isDisabled(), true);
  await caja.fill('#recibido', '50');
  await caja.click('#cobrar');
  assert.equal(await lee(caja, '.vuelto'), 'Entrega 20,50 Bs de cambio');
});
await paso('se devuelve un producto de ese ticket', async () => {
  await caja.getByRole('link', { name: 'Devolver productos' }).click();
  await caja.getByLabel('Cuántas unidades de Pan molde integral devuelve').fill('1');
  assert.equal(await lee(caja, '[data-suma]'), '15,50 Bs');
  await caja.fill('[name=motivo]', 'Vencido');
  await caja.getByRole('button', { name: 'Registrar devolución' }).click();
  assert.match(await lee(caja, 'article'), /Devolución del[^]*−15,50 Bs/);
});
await paso('la caja cuadra al contar los billetes y las monedas', async () => {
  await caja.goto('/caja');
  await caja.fill('[name=monto]', '20');
  await caja.fill('[name=motivo]', 'Bolsas');
  await caja.getByRole('button', { name: 'Anotar' }).click();
  for (const [pieza, n] of [[5000, 1], [2000, 2], [200, 2]]) await caja.fill(`[name="piezas[${pieza}]"]`, String(n));
  assert.equal(await lee(caja, '[data-suma]'), '94,00 Bs');
  await caja.getByRole('button', { name: 'Cerrar caja' }).click();
  assert.equal(await lee(caja, '.resultado'), 'Cuadra');
});

await paso('administración elige la sucursal y el menú la lleva a todo', async () => {
  const admin = await entrar('admin', 'admin1234');
  assert.equal(await lee(admin, 'h1'), 'Elige la sucursal');
  await admin.getByRole('button', { name: 'Miraflores' }).click();
  assert.equal(await admin.locator('.opciones a').count(), 15);
  await admin.getByRole('link', { name: 'Inventario', exact: true }).click();
  assert.equal(await lee(admin, 'h1'), 'Inventario de Miraflores');
  await admin.getByLabel('Ver más de Queso criollo 500 g').click();
  await admin.locator('#detalle dd', { hasText: 'Queso criollo 500 g' }).waitFor();
  await admin.getByRole('link', { name: 'Movimientos y ajustes' }).click();
  assert.equal(await lee(admin, 'h1'), 'Queso criollo 500 g');
});

const almacen = await entrar('almacen', 'almacen1234');
const saldo = async p => Number(await lee(p, 'tbody tr td:last-child'));
await paso('un pedido que llega en parte entra al inventario', async () => {
  await almacen.goto('/inventario/3');
  const [producto, habia] = [await lee(almacen, 'h1'), await saldo(almacen)];
  await almacen.goto('/compras/nuevo?proveedor=1');
  await almacen.getByLabel(`Unidades de ${producto}`).fill('10');
  assert.match(await lee(almacen, '[data-resumen]'), new RegExp(`${producto} × 10`));
  await almacen.getByRole('button', { name: 'Hacer el pedido' }).click();
  await almacen.getByLabel(`Cuántas unidades de ${producto} llegaron`).fill('4');
  await almacen.getByRole('button', { name: 'Registrar lo que llegó' }).click();
  assert.equal(await lee(almacen, '.estado'), 'Llegó una parte');
  await almacen.goto('/inventario/3');
  assert.equal(await saldo(almacen), habia + 4);
});
await paso('un traslado entra en la otra sucursal cuando confirman que llegó', async () => {
  const otra = await entrar('almacen2', 'almacen1234');
  await otra.goto('/inventario/3');
  const habia = await saldo(otra);
  await almacen.goto('/traslados/nuevo');
  await almacen.fill('[name="cantidad[3]"]', '2');
  assert.equal(await lee(almacen, '[data-cuenta]'), '2');
  await almacen.getByRole('button', { name: 'Enviar', exact: true }).click();
  await almacen.waitForURL(/traslados\/\d+/);
  await otra.goto(new URL(almacen.url()).pathname);
  await otra.getByRole('button', { name: 'Confirmar que llegó' }).click();
  await otra.goto('/inventario/3');
  assert.equal(await saldo(otra), habia + 2);
});

const celular = await entrar('admin', 'admin1234', 360);
await paso('en un celular de 360 px ninguna página se sale de la pantalla', async () => {
  for (const r of ['elegir-sucursal', 'menu', 'inventario?vista=lista', 'productos?editar=3', 'vender', 'caja', 'turnos', 'ventas', 'ventas/1', 'clientes', 'inventario', 'inventario/3', 'traslados', 'traslados/nuevo', 'compras',
    'compras/nuevo?proveedor=1', 'proveedores', 'productos', 'reportes', 'personal', 'sucursales', 'bitacora', 'cuenta']) {
    await celular.goto('/' + r);
    assert.ok(await celular.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `/${r} es más ancha`);
  }
});
await paso('ninguna página tuvo errores de JavaScript', () => assert.deepEqual(errores, []));
await navegador.close();
