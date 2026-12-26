// Ayudas de los formularios. Sin JavaScript todo se puede guardar igual; el servidor vuelve a calcular.
const enBs = c => (c / 100).toLocaleString('de-DE', { minimumFractionDigits: 2 }) + ' Bs';
const sinTildes = t => t.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();

// Suma en vivo: cada casilla vale lo que dice data-vale, en centavos. Con data-resumen, también arma la lista.
for (const f of document.querySelectorAll('[data-sumar]')) {
  const sumar = () => {
    let suma = 0, cuenta = 0;
    const lineas = [];
    for (const i of f.elements) {
      const n = i.dataset.vale ? Math.max(0, Math.trunc(Number(i.value) || 0)) : 0;
      if (!n) continue;
      suma += n * i.dataset.vale;
      cuenta += n;
      const li = document.createElement('li');
      li.append(`${i.dataset.nombre} × ${n}`, Object.assign(document.createElement('b'), { textContent: enBs(n * i.dataset.vale) }));
      lineas.push(li);
    }
    const resumen = f.querySelector('[data-resumen]');
    resumen?.replaceChildren(...(lineas.length ? lineas : [resumen.dataset.resumen]));
    for (const s of f.querySelectorAll('[data-suma]')) s.textContent = enBs(suma);
    for (const s of f.querySelectorAll('[data-cuenta]')) s.textContent = cuenta;
  };
  document.addEventListener('input', sumar); // Las casillas pueden estar fuera del formulario.
  sumar();
}

// Filtro rápido de las filas de una tabla larga.
for (const i of document.querySelectorAll('[data-filtra]')) {
  const filas = [...document.querySelectorAll(`${i.dataset.filtra} tbody tr`)];
  i.addEventListener('input', () => {
    const q = sinTildes(i.value.trim());
    for (const f of filas) f.hidden = !sinTildes(f.textContent).includes(q);
  });
  i.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
}

// En una pantalla angosta las pestañas se deslizan: que se vea la sección en la que estás.
document.querySelector('.pestanas [aria-current]')?.scrollIntoView({ inline: 'center', block: 'nearest' });

// «Ver más» cambia el panel de detalles sin perder el lugar en la lista.
for (const a of document.querySelectorAll('[data-detalle]')) a.addEventListener('click', async e => {
  if (e.ctrlKey || e.metaKey || e.shiftKey) return;
  e.preventDefault();
  const r = await fetch(a.href).catch(() => null);
  const nuevo = r?.ok && new DOMParser().parseFromString(await r.text(), 'text/html').querySelector('#detalle');
  if (!nuevo) return location.assign(a.href);
  document.querySelector('#detalle').replaceWith(nuevo);
  history.replaceState(null, '', a.href.split('#')[0]);
  nuevo.focus({ preventScroll: true });
  nuevo.scrollIntoView({ block: 'nearest' });
});

for (const s of document.querySelectorAll('select[data-enviar]')) s.addEventListener('change', () => s.form.requestSubmit());
for (const b of document.querySelectorAll('[data-imprimir]')) b.addEventListener('click', () => print());

// Un doble clic no guarda dos veces.
for (const f of document.querySelectorAll('form[method=post]')) {
  f.addEventListener('submit', e => {
    if (f.dataset.enviado) return e.preventDefault();
    f.dataset.enviado = '1';
  });
}
addEventListener('pageshow', () => { for (const f of document.forms) delete f.dataset.enviado; });
