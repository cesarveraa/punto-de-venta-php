const $ = s => document.querySelector(s);
const productos = [...document.querySelectorAll('.producto')];
const lista = new Map();
let ventaALaVista = false;
const centavos = t => Math.round(Number(String(t).trim().replace(',', '.')) * 100);

function poner(id, n) {
  const p = lista.get(id);
  if (n <= 0) lista.delete(id);
  else p.n = Math.min(n, p.hay);
  dibujar();
}

function agregar(e) {
  const { id, nombre, precio, hay } = e.dataset, casilla = e.querySelector('input');
  if (!lista.has(id)) lista.set(id, { nombre, precio: centavos(precio), hay: +hay, n: 0 });
  poner(id, lista.get(id).n + Math.max(1, Math.trunc(casilla.value) || 1));
  casilla.value = 1;
}

const total = () => [...lista.values()].reduce((s, p) => s + p.n * p.precio, 0);

function dibujar() {
  $('#lista').replaceChildren(...[...lista].map(([id, p]) => {
    const li = document.createElement('li');
    const boton = (texto, titulo, n, clase = '') => {
      const b = Object.assign(document.createElement('button'), { type: 'button', textContent: texto, title: titulo, className: clase });
      b.setAttribute('aria-label', titulo);
      b.disabled = n > p.hay;
      b.dataset.foco = id + texto;
      b.onclick = () => { poner(id, n); ($(`[data-foco="${id + texto}"]:enabled`) ?? $('#buscar')).focus(); };
      return b;
    };
    const cuanto = Object.assign(document.createElement('span'), { className: 'cuanto' });
    cuanto.append(boton('−', `Quitar uno: ${p.nombre}`, p.n - 1), String(p.n), boton('+', `Agregar uno: ${p.nombre}`, p.n + 1));
    li.append(
      Object.assign(document.createElement('span'), { textContent: p.nombre }),
      boton('×', `Quitar ${p.nombre}`, 0, 'quitar'),
      Object.assign(document.createElement('span'), { className: 'precio', textContent: `${enBs(p.precio).slice(0, -3)} × ${p.n} = ${enBs(p.n * p.precio)}` }),
      cuanto,
      Object.assign(document.createElement('input'), { type: 'hidden', name: `lista[${id}]`, value: p.n }),
    );
    return li;
  }));
  for (const e of productos) e.classList.toggle('puesta', lista.has(e.dataset.id));
  cobro();
}

function cobro() {
  const t = total(), efectivo = $('[name=pago]:checked').value === 'efectivo', escrito = $('#recibido').value.trim();
  const falta = efectivo && escrito ? centavos(escrito) - t : 0;
  $('.ir-venta').hidden = !lista.size || ventaALaVista;
  $('.ir-venta b').textContent = enBs(t);
  $('#vacia').hidden = lista.size > 0;
  $('#total').textContent = enBs(t);
  $('#efectivo').hidden = !efectivo;
  $('.cambio span').textContent = falta < 0 ? 'Falta' : 'Cambio';
  $('#cambio').textContent = Number.isNaN(falta) ? 'Revisa el monto' : enBs(Math.abs(falta));
  $('#cobrar').disabled = !lista.size || !(falta >= 0);
  $('#cobrar').textContent = lista.size ? `Realizar venta de ${enBs(t)}` : 'Realizar venta';
}

function filtrar() {
  const q = sinTildes($('#buscar').value.trim());
  // Con «pan» tiene que salir el pan, no la empanada: manda el principio de cada palabra, y si ninguna empieza así, cualquier parte.
  const empieza = e => ` ${sinTildes(e.dataset.nombre)}`.includes(` ${q}`);
  const cat = $('#categoria').value;
  const sirve = productos.some(empieza) ? empieza : e => sinTildes(e.dataset.nombre).includes(q);
  for (const e of productos) e.hidden = (cat && e.dataset.categoria !== cat) || (!sirve(e) && !(q && e.dataset.codigo.startsWith(q)));
  $('#nada').hidden = productos.some(e => !e.hidden);
}

const seVende = e => !e.classList.contains('agotado');
// Toda la tarjeta agrega, no solo el botón. La casilla es para escribir cuántos.
for (const e of productos.filter(seVende)) {
  e.onclick = ev => { if (ev.target.tagName !== 'INPUT') agregar(e); };
  e.querySelector('input').onkeydown = ev => { if (ev.key === 'Enter') agregar(e); };
}
// En el celular el botón que lleva a la venta sobra cuando ya estás en ella.
new IntersectionObserver(([v]) => { ventaALaVista = v.isIntersecting; cobro(); }).observe($('#venta'));
$('#buscar').oninput = $('#categoria').onchange = filtrar;
$('#buscar').onkeydown = ev => {
  const q = ev.target.value.trim();
  if (ev.key !== 'Enter' || !q) return;
  // Un lector de códigos escribe los números y termina con Enter.
  const e = productos.find(e => e.dataset.codigo === q && seVende(e)) ?? productos.find(e => !e.hidden && seVende(e));
  if (!e) return;
  agregar(e);
  ev.target.value = '';
  filtrar();
};
$('#recibido').oninput = cobro;
for (const r of document.querySelectorAll('[name=pago]')) r.onchange = cobro;
$('#ci').onchange = async ev => {
  const ci = ev.target.value.trim();
  if (!ci) return;
  const r = await fetch('/clientes/buscar?ci=' + encodeURIComponent(ci)).catch(() => null);
  const c = r?.ok ? await r.json() : null;
  if (c && !$('#cliente').value.trim()) $('#cliente').value = c.nombre;
};
// Al volver atrás con el navegador, la lista empieza vacía.
addEventListener('pageshow', () => { $('#recibido').value = ''; dibujar(); });
