<?php
// Detail transaksi: transaksi_detail.php?id=5. Aksi (status, bayar, konfirmasi) memakai endpoint transaksi.php/5/...

require __DIR__ . '/../includes/functions.php';
wajib_admin();   // halaman ini hanya untuk admin yang sudah login

// ---------- proses ----------

$id = teks($_GET['id'] ?? '');
$t = ctype_digit($id) ? transaksi_cari_id((int) $id) : null;
if (!$t) http_response_code(404);

// ---------- tampilan ----------

$title = $t ? $t['invoice_code'] : 'Transaksi tidak ditemukan';
$subtitle = $t ? 'Masuk ' . tanggal($t['entry_date'], true) : '';
$details = $t ? transaksi_detail((int) $t['id']) : [];
$history = $t ? transaksi_riwayat((int) $t['id']) : [];
// status berikutnya hanya ada bila pesanan sudah dikonfirmasi
$next = $t && (int) $t['is_confirmed'] ? status_next($t['current_status']) : null;
$scripts = ['admin'];
$layout = 'admin';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<?php if (!$t): ?><div class="panel p-10 text-center"><h2 class="font-display text-xl font-bold">Transaksi tidak ditemukan</h2><a class="btn-primary mt-4" href="<?= url('/admin/transaksi.php') ?>">Kembali</a></div>
<?php else: $paymentStatus=$t['payment_status'] ?? 'belum_dibayar'; ?>
<section data-page="transaction-show" data-base="<?= url('/admin/transaksi.php') ?>" data-id="<?= (int)$t['id'] ?>" class="space-y-5">
  <a href="<?= url('/admin/transaksi.php') ?>" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-brand-600"><i data-lucide="arrow-left" class="size-4"></i> Semua transaksi</a>
  <div class="panel flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6"><div><p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Nomor invoice</p><h2 class="mt-1 font-display text-2xl font-extrabold"><?= e($t['invoice_code']) ?></h2><p class="mt-1 text-sm text-slate-500">Dibuat <?= e(tanggal($t['entry_date'],true)) ?> · oleh <?= e($t['created_by_name'] ?? 'pelanggan (online)') ?></p></div><span class="badge <?= e(status_badge($t['current_status'])) ?>"><?= e(status_label($t['current_status'])) ?></span></div>
  <div class="grid gap-5 lg:grid-cols-[1.3fr_.7fr]">
    <div class="space-y-5">
      <div class="panel p-5"><h3 class="font-display font-bold">Informasi pelanggan</h3><p class="mt-3 font-semibold"><?= e($t['customer_name']) ?></p><p class="text-sm text-slate-500"><?= e($t['customer_phone']) ?></p><p class="mt-1 text-sm text-slate-500"><?= nl2br(e($t['customer_address'] ?? '-')) ?></p></div>
            <?php if (!(int) $t['is_confirmed']): ?>
      <form method="post" action="<?= url('/admin/transaksi.php/' . (int) $t['id'] . '/confirm') ?>" data-ajax data-confirm="Simpan berat/jumlah dan konfirmasi pesanan ini?" class="panel overflow-hidden">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="border-b border-slate-100 bg-amber-50 px-5 py-4"><h3 class="font-display font-bold text-amber-700">Pesanan online menunggu konfirmasi</h3><p class="mt-1 text-sm text-amber-700/80">Timbang cucian pelanggan, lalu isi berat/jumlah tiap layanan. Total dan estimasi selesai dihitung otomatis.</p></div>
        <div class="divide-y divide-slate-100">
          <?php foreach ($details as $d): $dec = $d['service_unit'] === 'kg'; ?>
            <div class="flex items-center justify-between gap-3 px-5 py-4">
              <div><p class="font-semibold"><?= e($d['service_name']) ?></p><p class="text-xs text-slate-500"><?= rupiah($d['price_at_order']) ?> / <?= e($d['service_unit']) ?></p></div>
              <div class="flex items-center gap-2"><input name="qty_<?= (int) $d['service_id'] ?>" class="input w-28 text-right" type="number" inputmode="decimal" required min="<?= $dec ? '0.1' : '1' ?>" step="<?= $dec ? '0.1' : '1' ?>" placeholder="0"><span class="w-8 text-sm text-slate-500"><?= e($d['service_unit']) ?></span></div>
            </div>
          <?php endforeach; ?>
        </div>
        <p data-error-for="items" class="hidden px-5 pt-3 text-sm text-red-500"></p>
        <div class="px-5 py-4"><button type="submit" class="btn-primary w-full"><i data-lucide="save" class="size-4"></i> Simpan &amp; konfirmasi pesanan</button></div>
      </form>
      <?php else: ?>
      <div class="panel overflow-hidden"><div class="border-b border-slate-100 px-5 py-4"><h3 class="font-display font-bold">Rincian layanan</h3></div><div class="divide-y divide-slate-100"><?php foreach ($details as $d): ?><div class="flex items-center justify-between gap-3 px-5 py-4"><div><p class="font-semibold"><?= e($d['service_name']) ?></p><p class="text-xs text-slate-500"><?= rtrim(rtrim(number_format((float)$d['quantity'],2,',','.'),'0'),',') ?> <?= e($d['service_unit']) ?> × <?= rupiah($d['price_at_order']) ?></p></div><strong><?= rupiah($d['subtotal']) ?></strong></div><?php endforeach; ?></div><div class="flex justify-between bg-slate-50 px-5 py-4"><span class="font-semibold">Total</span><strong class="text-lg text-brand-600"><?= rupiah($t['total_amount']) ?></strong></div></div>
      <?php endif; ?>
      <div class="panel p-5"><h3 class="font-display font-bold">Riwayat status</h3><ol class="mt-4 space-y-4"><?php foreach ($history as $h): ?><li class="flex gap-3"><span class="mt-1 size-2.5 shrink-0 rounded-full bg-brand-500"></span><div><p class="text-sm font-semibold"><?= e(status_label($h['status'])) ?></p><p class="text-xs text-slate-500"><?= e(tanggal($h['changed_at'],true)) ?> · <?= e($h['changed_by_name'] ?? 'Sistem') ?></p><?php if ($h['note']): ?><p class="mt-1 text-sm text-slate-600"><?= e($h['note']) ?></p><?php endif; ?></div></li><?php endforeach; ?></ol></div>
    </div>
    <aside class="space-y-5">
      <div class="panel space-y-3 p-5"><h3 class="font-display font-bold">Progres pengerjaan</h3><p class="text-sm text-slate-500">Estimasi selesai: <?= e(tanggal($t['estimated_done'],true)) ?></p><div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-brand-500" style="width:<?= status_progress($t['current_status']) ?>%"></div></div><p class="text-sm font-semibold"><?= status_progress($t['current_status']) ?>% selesai</p>
        <?php if ($next): ?><form id="status-form" class="space-y-3 border-t border-slate-100 pt-4"><input type="hidden" name="status" value="<?= e($next) ?>"><p class="text-sm">Langkah berikutnya: <strong><?= e(status_label($next)) ?></strong></p><input name="note" class="input" maxlength="255" placeholder="Catatan status (opsional)"><button class="btn-primary w-full" type="submit">Perbarui status</button></form><?php elseif ($t['current_status']==='selesai'): ?><p class="badge badge-ok">Pesanan selesai</p><?php endif; ?></div>
      <div class="panel space-y-3 p-5"><div class="flex items-center justify-between"><h3 class="font-display font-bold">Pembayaran</h3><span class="badge <?= e(payment_badge($paymentStatus)) ?>"><?= e(payment_label($paymentStatus)) ?></span></div><p class="font-display text-2xl font-extrabold"><?= (int) $t['is_confirmed'] ? rupiah($t['total_amount']) : 'Menunggu konfirmasi' ?></p><?php if (!(int) $t['is_confirmed']): ?><p class="text-sm text-slate-500">Pembayaran bisa dicatat setelah pesanan dikonfirmasi.</p><?php elseif ($paymentStatus !== 'lunas'): ?><form id="payment-form" class="space-y-3"><label class="label" for="payment-method">Metode pembayaran</label><select id="payment-method" name="method" class="input" required><option value="">Pilih metode</option><?php foreach (PAYMENT_METHODS as $k=>$v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select><button class="btn-primary w-full" type="submit">Catat pembayaran lunas</button></form><?php else: ?><p class="text-sm text-slate-500"><?= e(PAYMENT_METHODS[$t['payment_method']] ?? '-') ?> · <?= e(tanggal($t['paid_at'],true)) ?></p><?php endif; ?></div>
      <?php if ($t['notes']): ?><div class="panel p-5"><h3 class="font-display font-bold">Catatan pesanan</h3><p class="mt-2 text-sm text-slate-600"><?= nl2br(e($t['notes'])) ?></p></div><?php endif; ?>
    </aside>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
