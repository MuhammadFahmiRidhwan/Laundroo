import { api, toast, confirmModal, stateView, esc, debounce, icons } from '../ui.js';
import { openFormModal } from './form-modal.js';

const TAB_ON = ['bg-brand-500', 'text-snow', 'shadow-sm'];
const TAB_OFF = ['text-slate-600', 'hover:bg-slate-100'];

export function initServices() {
  const root = document.querySelector('[data-page="services"]');
  const base = root.dataset.base;
  const list = root.querySelector('#list');
  const state = { q: '', status: 'aktif' };
  let items = [];
  let reqId = 0;

  const paintTabs = () => root.querySelectorAll('[data-status]').forEach((b) => {
    const on = b.dataset.status === state.status;
    b.setAttribute('aria-selected', on);
    b.classList.remove(...TAB_ON, ...TAB_OFF);
    b.classList.add(...(on ? TAB_ON : TAB_OFF));
  });

  const card = (s) => `
    <article class="panel flex flex-col p-5 ${s.is_active ? '' : 'bg-slate-50/70'}">
      <div class="flex items-start justify-between gap-3">
        <span class="grid size-11 place-items-center rounded-2xl ${s.is_active ? 'bg-brand-50 text-brand-600' : 'bg-slate-100 text-slate-400'}"><i data-lucide="shirt" class="size-5"></i></span>
        <span class="badge ${s.is_active ? 'badge-ok' : 'badge-off'}">${s.is_active ? 'Aktif' : 'Nonaktif'}</span>
      </div>
      <h3 class="mt-4 font-semibold">${esc(s.name)}</h3>
      <p class="mt-1 flex-1 text-sm text-slate-500">${esc(s.description || 'Tanpa deskripsi')}</p>
      <div class="mt-4 flex items-end justify-between gap-2 border-t border-slate-100 pt-4">
        <div>
          <p class="font-display text-xl font-extrabold">${esc(s.price_label)}<span class="text-sm font-medium text-slate-500"> /${esc(s.unit)}</span></p>
          <p class="mt-0.5 flex items-center gap-1 text-xs text-slate-500"><i data-lucide="clock" class="size-3.5"></i> ${esc(s.duration_label)}</p>
        </div>
        <div class="flex items-center gap-1">
          <button type="button" class="icon-btn" data-action="edit" data-id="${s.id}" aria-label="Ubah ${esc(s.name)}"><i data-lucide="pencil" class="size-4"></i></button>
          ${s.is_active
            ? `<button type="button" class="icon-btn danger" data-action="delete" data-id="${s.id}" aria-label="Hapus ${esc(s.name)}"><i data-lucide="trash-2" class="size-4"></i></button>`
            : `<button type="button" class="icon-btn" data-action="restore" data-id="${s.id}" aria-label="Aktifkan ${esc(s.name)}"><i data-lucide="rotate-ccw" class="size-4"></i></button>`}
        </div>
      </div>
    </article>`;

  const load = async () => {
    const id = ++reqId;
    stateView(list, 'loading');
    const params = new URLSearchParams(state);
    const res = await api(`${base}/data?${params}`, { method: 'GET' });
    if (id !== reqId) return; // abaikan respons usang
    if (!res.ok) return stateView(list, 'error', { title: 'Gagal memuat layanan', text: res.message ?? 'Terjadi kesalahan', onRetry: load });

    items = res.data;
    ['aktif', 'nonaktif'].forEach((k) => { const el = root.querySelector(`[data-count="${k}"]`); if (el) el.textContent = res.counts[k]; });
    if (!items.length) {
      return stateView(list, 'empty', state.q
        ? { title: 'Layanan tidak ditemukan', text: `Tidak ada hasil untuk "${state.q}".` }
        : { title: state.status === 'nonaktif' ? 'Tidak ada layanan nonaktif' : 'Belum ada layanan', text: 'Gunakan tombol Tambah layanan untuk membuat layanan baru.' });
    }
    list.innerHTML = `<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">${items.map(card).join('')}</div>`;
    icons();
  };

  const openForm = (s = null) => openFormModal({
    title: s ? 'Ubah layanan' : 'Tambah layanan',
    templateId: 'service-form',
    values: s ? { name: s.name, description: s.description, price: s.price, unit: s.unit, estimated_hours: s.estimated_hours } : { unit: 'kg' },
    action: s ? `${base}/${s.id}/update` : base,
    onSaved: load,
  });

  const mutate = async (path) => {
    const res = await api(`${base}/${path}`);
    toast(res.message ?? (res.ok ? 'Berhasil' : 'Terjadi kesalahan'), res.ok ? 'success' : 'error');
    if (res.ok) load();
  };

  list.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-action]');
    if (!btn) return;
    const s = items.find((x) => x.id === Number(btn.dataset.id));
    if (!s) return;
    if (btn.dataset.action === 'edit') openForm(s);
    if (btn.dataset.action === 'restore') mutate(`${s.id}/restore`);
    if (btn.dataset.action === 'delete') {
      const ok = await confirmModal({
        title: 'Hapus layanan?', danger: true, confirmText: 'Ya, hapus',
        message: `"${s.name}" akan disembunyikan dari daftar harga. Riwayat transaksi lama tetap aman dan layanan bisa diaktifkan lagi.`,
      });
      if (ok) mutate(`${s.id}/delete`);
    }
  });

  root.querySelectorAll('[data-status]').forEach((b) => b.addEventListener('click', () => { state.status = b.dataset.status; paintTabs(); load(); }));
  root.querySelector('#q').addEventListener('input', debounce((e) => { state.q = e.target.value.trim(); load(); }));
  root.querySelector('#btn-add').addEventListener('click', () => openForm());

  paintTabs();
  load();
  if (new URLSearchParams(location.search).get('new') === '1') { history.replaceState(null, '', location.pathname); openForm(); }
}
