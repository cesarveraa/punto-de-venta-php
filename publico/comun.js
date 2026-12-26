// Ayudas de los formularios. Sin JavaScript todo se puede guardar igual; el servidor vuelve a calcular.
const enBs = c => (c / 100).toLocaleString('de-DE', { minimumFractionDigits: 2 }) + ' Bs';
const sinTildes = t => t.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();

// Suma en vivo: cada casilla vale lo que dice data-vale, en centavos.
for (const f of document.querySelectorAll('[data-sumar]')) {
  const sumar = () => {
    let suma = 0, cuenta = 0;
    for (const i of f.querySelectorAll('[data-vale]')) {
      const n = Math.max(0, Math.trunc(Number(i.value) || 0));
      suma += n * i.dataset.vale;
      cuenta += n;
    }
    for (const s of f.querySelectorAll('[data-suma]')) s.textContent = enBs(suma);
    for (const s of f.querySelectorAll('[data-cuenta]')) s.textContent = cuenta;
  };
  f.addEventListener('input', sumar);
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

// En una pantalla angosta el menú se desliza: que se vea la sección en la que estás.
document.querySelector('.barra [aria-current]')?.scrollIntoView({ inline: 'center', block: 'nearest' });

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
