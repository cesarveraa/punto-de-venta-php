const $ = s => document.querySelector(s);
const etiquetas = [...document.querySelectorAll('.etiqueta')];
const lista = new Map();
const centavos = t => Math.round(Number(String(t).trim().replace(',', '.')) * 100);
const bs = c => (c / 100).toLocaleString('de-DE', { minimumFractionDigits: 2 }) + ' Bs';
const simple = t => t.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();

function poner(id, n) {
  const p = lista.get(id);
  if (n <= 0) lista.delete(id);
  else p.n = Math.min(n, p.hay);
  dibujar();
}

function agregar(e) {
  const { id, nombre, precio, hay } = e.dataset;
  if (!lista.has(id)) lista.set(id, { nombre, precio: centavos(precio), hay: +hay, n: 0 });
  poner(id, lista.get(id).n + 1);
}

const total = () => [...lista.values()].reduce((s, p) => s + p.n * p.precio, 0);

function dibujar() {
  $('#lista').replaceChildren(...[...lista].map(([id, p]) => {
    const li = document.createElement('li');
    const boton = (texto, titulo, n) => {
      const b = Object.assign(document.createElement('button'), { type: 'button', textContent: texto, title: titulo });
      b.setAttribute('aria-label', titulo);
      b.disabled = n > p.hay;
      b.dataset.foco = id + texto;
      b.onclick = () => { poner(id, n); ($(`[data-foco="${id + texto}"]:enabled`) ?? $('#buscar')).focus(); };
      return b;
    };
    const cuanto = Object.assign(document.createElement('span'), { className: 'cuanto' });
    cuanto.append(boton('−', `Quitar un ${p.nombre}`, p.n - 1), String(p.n), boton('+', `Agregar un ${p.nombre}`, p.n + 1));
    li.append(
      Object.assign(document.createElement('span'), { textContent: p.nombre }),
      cuanto,
      Object.assign(document.createElement('b'), { textContent: bs(p.n * p.precio) }),
      Object.assign(document.createElement('input'), { type: 'hidden', name: `lista[${id}]`, value: p.n }),
    );
    return li;
  }));
  for (const e of etiquetas) e.classList.toggle('puesta', lista.has(e.dataset.id));
  cobro();
}

function cobro() {
  const t = total(), efectivo = $('[name=pago]:checked').value === 'efectivo', escrito = $('#recibido').value.trim();
  const falta = efectivo && escrito ? centavos(escrito) - t : 0;
  $('.ir-venta').hidden = !lista.size;
  $('.ir-venta b').textContent = bs(t);
  $('#vacia').hidden = lista.size > 0;
  $('#total').textContent = bs(t);
  $('#efectivo').hidden = !efectivo;
  $('.cambio span').textContent = falta < 0 ? 'Falta' : 'Cambio';
  $('#cambio').textContent = Number.isNaN(falta) ? 'Revisa el monto' : bs(Math.abs(falta));
  $('#cobrar').disabled = !lista.size || !(falta >= 0);
  $('#cobrar').textContent = lista.size ? `Cobrar ${bs(t)}` : 'Cobrar';
}

function filtrar() {
  const q = simple($('#buscar').value.trim());
  for (const e of etiquetas) e.hidden = !simple(e.dataset.nombre).includes(q);
  for (const g of document.querySelectorAll('.gondola')) g.hidden = !g.querySelector('.etiqueta:not([hidden])');
  $('#nada').hidden = etiquetas.some(e => !e.hidden);
}

for (const e of etiquetas) e.onclick = () => agregar(e);
$('#buscar').oninput = filtrar;
$('#buscar').onkeydown = ev => {
  if (ev.key !== 'Enter' || !ev.target.value.trim()) return;
  const e = etiquetas.find(e => !e.hidden && !e.disabled);
  if (!e) return;
  agregar(e);
  ev.target.value = '';
  filtrar();
};
$('#recibido').oninput = cobro;
for (const r of document.querySelectorAll('[name=pago]')) r.onchange = cobro;
$('#venta').onsubmit = () => { $('#cobrar').disabled = true; };
// Al volver atrás con el navegador, la lista empieza vacía.
addEventListener('pageshow', () => { $('#recibido').value = ''; dibujar(); });
