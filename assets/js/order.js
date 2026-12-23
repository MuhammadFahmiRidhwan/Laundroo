// Ringkasan pesanan langsung di halaman /order (tanpa harga total: berat ditimbang admin)
const form = document.getElementById('order-form');
if (form) {
  const boxes = [...form.querySelectorAll('[data-svc]')];
  const list = document.getElementById('sum-list');
  const empty = document.getElementById('sum-empty');
  const count = document.getElementById('sum-count');
  const etaWrap = document.getElementById('sum-eta');
  const esc = (s) => s.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const render = () => {
    const on = boxes.filter((b) => b.checked);
    count.textContent = `${on.length} layanan`;
    empty.classList.toggle('hidden', on.length > 0);
    list.innerHTML = on.map((b) => `<li class="flex items-start justify-between gap-3"><span class="font-medium">${esc(b.dataset.name)}</span><span class="shrink-0 text-slate-500">${esc(b.dataset.price)}/${esc(b.dataset.unit)}</span></li>`).join('');
    const slowest = on.reduce((m, b) => (Number(b.dataset.hours) > Number(m?.dataset.hours ?? -1) ? b : m), null);
    etaWrap.classList.toggle('hidden', !slowest);
    etaWrap.classList.toggle('flex', !!slowest);
    if (slowest) etaWrap.querySelector('span').textContent = `Estimasi pengerjaan terlama: ${slowest.dataset.eta}`;
    const err = form.querySelector('[data-error-for="services"]');
    if (on.length && err) err.classList.add('hidden');
  };
  form.addEventListener('change', (e) => { if (e.target.matches('[data-svc]')) render(); });
  render();
}
