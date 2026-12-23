import { api, toast, stateView, esc, debounce, icons, setLoading } from '../ui.js';

const money = (n) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(n || 0));

export function initTransactions() {
  const root = document.querySelector('[data-page="transactions"]');
  if (!root) return;
  const base = root.dataset.base, list = root.querySelector('#tr-list'), pager = root.querySelector('#tr-pager');
  const state = { q: '', status: '', payment: '', source: '', from: '', to: '', page: 1 };
  const qsSource = new URLSearchParams(location.search).get('source');
  if (['admin', 'online'].includes(qsSource)) state.source = qsSource;
  let request = 0, pages = 1;
  const load = async () => {
    const current = ++request;
    stateView(list, 'loading'); pager.innerHTML = '';
    const res = await api(`${base}/data?${new URLSearchParams(state)}`, { method: 'GET' });
    if (current !== request) return;
    if (!res.ok) return stateView(list, 'error', { title: 'Transaksi gagal dimuat', text: res.message || 'Terjadi kesalahan', onRetry: load });
    const s = res.summary || {};
    root.querySelector('[data-summary="total"]').textContent = s.total ?? 0;
    root.querySelector('[data-summary="unpaid"]').textContent = s.unpaid ?? 0;
    root.querySelector('[data-summary="process"]').textContent = Object.entries(s.by_status || {}).filter(([k]) => !['siap_diambil', 'selesai'].includes(k)).reduce((a, [,v]) => a + Number(v), 0);
    root.querySelector('[data-summary="ready"]').textContent = s.by_status?.siap_diambil ?? 0;
    pages = res.meta.pages;
    if (!res.data.length) return stateView(list, 'empty', { title: 'Belum ada transaksi', text: 'Buat transaksi baru atau ubah filter pencarian.' });
    list.innerHTML = `<div class="panel overflow-hidden"><div class="hidden grid-cols-[1.2fr_1.3fr_.9fr_.8fr_.8fr_2rem] gap-3 border-b border-slate-100 bg-slate-50 px-5 py-3 text-xs font-semibold text-slate-500 lg:grid"><span>Invoice</span><span>Pelanggan</span><span>Tanggal masuk</span><span>Status</span><span>Pembayaran</span><span></span></div><div class="divide-y divide-slate-100">${res.data.map(t => `<a href="${esc(t.url)}" class="grid gap-2 px-5 py-4 transition hover:bg-slate-50 lg:grid-cols-[1.2fr_1.3fr_.9fr_.8fr_.8fr_2rem] lg:items-center lg:gap-3"><div><p class="font-bold text-brand-600">${esc(t.invoice_code)}</p><p class="text-xs text-slate-400">${esc(t.source_label)}</p></div><div><p class="text-sm font-semibold">${esc(t.customer_name)}</p><p class="text-xs text-slate-500">${esc(t.customer_phone)}</p></div><p class="text-sm text-slate-600">${esc(t.entry_label)}</p><span class="badge w-fit ${esc(t.status_badge)}">${esc(t.status_label)}</span><div><span class="badge ${esc(t.payment_badge)}">${esc(t.payment_label)}</span><p class="mt-1 text-xs text-slate-500">${esc(t.total_label)}</p></div><i data-lucide="chevron-right" class="hidden size-4 text-slate-400 lg:block"></i></a>`).join('')}</div></div>`;
    const m = res.meta, from = (m.page - 1) * m.per_page + 1, to = Math.min(m.page * m.per_page, m.total);
    pager.innerHTML = `<p class="text-sm text-slate-500">Menampilkan ${from}–${to} dari ${m.total} transaksi</p><div class="flex items-center gap-2"><button class="btn-outline" data-page="${m.page - 1}" ${m.page <= 1 ? 'disabled' : ''}>Sebelumnya</button><span class="text-sm font-semibold">${m.page} / ${m.pages}</span><button class="btn-outline" data-page="${m.page + 1}" ${m.page >= m.pages ? 'disabled' : ''}>Berikutnya</button></div>`;
    icons();
  };
  root.querySelector('#tr-q').addEventListener('input', debounce(e => { state.q = e.target.value.trim(); state.page = 1; load(); }));
  const srcSel = root.querySelector('#tr-source'); if (srcSel) srcSel.value = state.source;
  [['status','tr-status'],['payment','tr-payment'],['source','tr-source'],['from','tr-from'],['to','tr-to']].forEach(([k,id]) => root.querySelector(`#${id}`).addEventListener('change', e => { state[k] = e.target.value; state.page = 1; load(); }));
  pager.addEventListener('click', e => { const b = e.target.closest('[data-page]'); if (!b || b.disabled) return; state.page = Number(b.dataset.page); load(); });
  load();
}

export function initTransactionCreate() {
  const root = document.querySelector('[data-page="transaction-create"]');
  if (!root) return;
  const base = root.dataset.base, form = root.querySelector('#transaction-form'), lines = root.querySelector('#transaction-lines');
  const services = JSON.parse(root.querySelector('#transaction-services').textContent || '[]');
  const rupiah = n => money(n);
  const selectedMode = () => form.querySelector('[name="customer_mode"]:checked').value;
  const updateCustomerMode = () => {
    const isNew = selectedMode() === 'new';
    root.querySelector('#existing-customer').classList.toggle('hidden', isNew);
    root.querySelector('#new-customer').classList.toggle('hidden', !isNew);
  };
  form.querySelectorAll('[name="customer_mode"]').forEach(r => r.addEventListener('change', updateCustomerMode));
  const addLine = () => {
    const row = document.createElement('div'); row.className = 'grid gap-2 rounded-2xl bg-slate-50 p-3 sm:grid-cols-[minmax(0,1fr)_9rem_8rem_2.5rem] sm:items-end';
    row.innerHTML = `<div><label class="label">Layanan</label><select class="input service-choice"><option value="">Pilih layanan...</option>${services.map(s => `<option value="${s.id}">${esc(s.name)} · ${money(s.price)}/${s.unit}</option>`).join('')}</select></div><div><label class="label">Jumlah</label><input class="input quantity" type="number" min="0.1" step="0.01" value="1"></div><div class="pb-2 text-sm font-semibold text-slate-600 line-total">Rp 0</div><button type="button" class="icon-btn danger remove-line" aria-label="Hapus layanan"><i data-lucide="trash-2" class="size-4"></i></button>`;
    lines.append(row); row.querySelectorAll('select,input').forEach(el => el.addEventListener('input', recalc)); row.querySelector('.remove-line').addEventListener('click', () => { row.remove(); recalc(); }); icons();
  };
  const recalc = () => {
    let total = 0;
    lines.querySelectorAll(':scope > div').forEach(row => {
      const service = services.find(s => s.id === Number(row.querySelector('.service-choice').value));
      const q = Number(row.querySelector('.quantity').value || 0), sub = service && q > 0 ? service.price * q : 0;
      row.querySelector('.line-total').textContent = money(sub); total += sub;
      row.querySelector('.quantity').step = service?.unit === 'pcs' ? '1' : '0.01';
      row.querySelector('.quantity').min = service?.unit === 'pcs' ? '1' : '0.1';
    });
    root.querySelector('#transaction-total').textContent = rupiah(total);
  };
  root.querySelector('#add-line').addEventListener('click', addLine);
  addLine();
  form.addEventListener('submit', async e => {
    e.preventDefault();
    const items = [...lines.querySelectorAll(':scope > div')].map(row => ({ service_id: Number(row.querySelector('.service-choice').value), quantity: row.querySelector('.quantity').value })).filter(x => x.service_id && Number(x.quantity) > 0);
    if (!items.length) return toast('Pilih minimal satu layanan dan isi jumlahnya.', 'error');
    let payload = { items, notes: root.querySelector('#notes').value.trim() };
    if (selectedMode() === 'existing') {
      payload.customer_id = Number(root.querySelector('#customer_id').value);
      if (!payload.customer_id) return toast('Pilih pelanggan terlebih dahulu.', 'error');
    } else {
      payload.new_customer = { name: root.querySelector('#new-name').value.trim(), phone: root.querySelector('#new-phone').value.trim(), address: root.querySelector('#new-address').value.trim() };
      if (!payload.new_customer.name || !payload.new_customer.phone) return toast('Nama dan nomor telepon pelanggan wajib diisi.', 'error');
    }
    const button = form.querySelector('[type="submit"]'); setLoading(button, true);
    const res = await api(base, { body: payload });
    if (res.ok && res.data?.redirect) { toast(res.message || 'Transaksi berhasil dibuat', 'success'); location.href = res.data.redirect; }
    else { toast(res.message || 'Transaksi gagal disimpan', 'error'); setLoading(button, false); }
  });
}

export function initTransactionShow() {
  const root = document.querySelector('[data-page="transaction-show"]');
  if (!root) return;
  const base = `${root.dataset.base}/${root.dataset.id}`;
  const submit = async (form, url, bodyFactory, success) => {
    form.addEventListener('submit', async e => {
      e.preventDefault(); const button = form.querySelector('[type="submit"]'); setLoading(button, true);
      const res = await api(url, { body: bodyFactory() }); toast(res.message || (res.ok ? success : 'Permintaan gagal'), res.ok ? 'success' : 'error');
      if (res.ok) location.reload(); else setLoading(button, false);
    });
  };
  const status = root.querySelector('#status-form');
  if (status) submit(status, `${base}/status`, () => ({ status: status.elements.status.value, note: status.elements.note.value.trim() }), 'Status diperbarui');
  const payment = root.querySelector('#payment-form');
  if (payment) submit(payment, `${base}/payment`, () => ({ method: payment.elements.method.value }), 'Pembayaran dicatat');
}
