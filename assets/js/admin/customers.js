import { api, toast, confirmModal, stateView, esc, debounce, icons } from '../ui.js';
import { openFormModal } from './form-modal.js';

const COLS = 'md:grid-cols-[minmax(0,2fr)_minmax(0,1.5fr)_7.5rem_6rem_5.5rem]';

export function initCustomers() {
  const root = document.querySelector('[data-page="customers"]');
  const base = root.dataset.base;
  const list = root.querySelector('#list');
  const pager = root.querySelector('#pager');
  const state = { q: '', page: 1 };
  let items = [];
  let reqId = 0;

  const row = (c) => `
    <div class="grid items-center gap-x-4 gap-y-2 px-5 py-4 ${COLS}">
      <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-100 font-bold text-brand-600">${esc(c.name.charAt(0).toUpperCase())}</span>
        <div class="min-w-0">
          <p class="truncate text-sm font-semibold">${esc(c.name)}</p>
          <p class="truncate text-xs text-slate-500">${esc(c.address || 'Alamat belum diisi')}</p>
        </div>
      </div>
      <div class="min-w-0 text-sm">
        <p class="flex items-center gap-1.5"><i data-lucide="phone" class="size-3.5 shrink-0 text-slate-400"></i>${esc(c.phone)}</p>
      </div>
      <div class="flex items-center gap-3 md:contents">
        <span class="text-sm text-slate-500">${esc(c.created_label)}</span>
        <p class="text-sm text-slate-600">${c.transaction_count} transaksi</p>
      </div>
      <div class="flex justify-end gap-1">
        <button type="button" class="icon-btn" data-action="edit" data-id="${c.id}" aria-label="Ubah ${esc(c.name)}"><i data-lucide="pencil" class="size-4"></i></button>
        <button type="button" class="icon-btn danger" data-action="delete" data-id="${c.id}" aria-label="Hapus ${esc(c.name)}"><i data-lucide="trash-2" class="size-4"></i></button>
      </div>
    </div>`;

  const renderPager = (m) => {
    if (!m.total) { pager.innerHTML = ''; return; }
    const from = (m.page - 1) * m.per_page + 1;
    const to = Math.min(m.page * m.per_page, m.total);
    pager.innerHTML = `<p class="text-sm text-slate-500">Menampilkan ${from}-${to} dari ${m.total} pelanggan</p>
      <div class="flex items-center gap-2">
        <button type="button" class="btn-outline" data-page-go="${m.page - 1}" ${m.page <= 1 ? 'disabled' : ''}><i data-lucide="chevron-left" class="size-4"></i> Sebelumnya</button>
        <span class="px-2 text-sm font-semibold">${m.page} / ${m.pages}</span>
        <button type="button" class="btn-outline" data-page-go="${m.page + 1}" ${m.page >= m.pages ? 'disabled' : ''}>Berikutnya <i data-lucide="chevron-right" class="size-4"></i></button>
      </div>`;
  };

  const load = async () => {
    const id = ++reqId;
    pager.innerHTML = '';
    stateView(list, 'loading');
    const res = await api(`${base}/data?${new URLSearchParams(state)}`, { method: 'GET' });
    if (id !== reqId) return;
    if (!res.ok) return stateView(list, 'error', { title: 'Gagal memuat pelanggan', text: res.message ?? 'Terjadi kesalahan', onRetry: load });

    items = res.data;
    state.page = res.meta.page;
    if (!items.length) {
      return stateView(list, 'empty', state.q
        ? { title: 'Pelanggan tidak ditemukan', text: 'Coba ubah kata kunci atau filter pencarian.' }
        : { title: 'Belum ada pelanggan', text: 'Gunakan tombol Tambah pelanggan untuk menambahkan pelanggan. Pelanggan dari form pesan online juga masuk otomatis.' });
    }
    list.innerHTML = `<div class="panel overflow-hidden">
      <div class="hidden border-b border-slate-100 bg-slate-50/70 px-5 py-3 text-xs font-semibold text-slate-500 md:grid ${COLS} gap-x-4">
        <span>Pelanggan</span><span>Kontak</span><span>Terdaftar</span><span>Riwayat</span><span class="text-right">Aksi</span>
      </div>
      <div class="divide-y divide-slate-100">${items.map(row).join('')}</div></div>`;
    renderPager(res.meta);
    icons();
  };

  const openForm = (c = null) => openFormModal({
    title: c ? 'Ubah pelanggan' : 'Tambah pelanggan',
    templateId: 'customer-form',
    values: c ? { name: c.name, phone: c.phone, address: c.address } : {},
    action: c ? `${base}/${c.id}/update` : base,
    onSaved: load,
  });

  list.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-action]');
    if (!btn) return;
    const c = items.find((x) => x.id === Number(btn.dataset.id));
    if (!c) return;
    if (btn.dataset.action === 'edit') openForm(c);
    if (btn.dataset.action === 'delete') {
      const ok = await confirmModal({ title: 'Hapus pelanggan?', danger: true, confirmText: 'Ya, hapus', message: `Data "${c.name}" akan dihapus permanen. Pelanggan yang sudah punya transaksi tidak dapat dihapus.` });
      if (!ok) return;
      const res = await api(`${base}/${c.id}/delete`);
      toast(res.message ?? (res.ok ? 'Pelanggan dihapus' : 'Terjadi kesalahan'), res.ok ? 'success' : 'error');
      if (res.ok) load();
    }
  });

  pager.addEventListener('click', (e) => {
    const b = e.target.closest('[data-page-go]');
    if (!b || b.disabled) return;
    state.page = Number(b.dataset.pageGo);
    load();
    scrollTo({ top: 0, behavior: 'smooth' });
  });

  root.querySelector('#q').addEventListener('input', debounce((e) => { state.q = e.target.value.trim(); state.page = 1; load(); }));
  root.querySelector('#btn-add').addEventListener('click', () => openForm());

  load();
  if (new URLSearchParams(location.search).get('new') === '1') { history.replaceState(null, '', location.pathname); openForm(); }
}
