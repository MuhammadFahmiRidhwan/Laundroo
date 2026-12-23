<?php
// Form transaksi baru (kasir). Penyimpanan lewat POST ke transaksi.php.

require __DIR__ . '/../includes/functions.php';
wajib_admin();   // halaman ini hanya untuk admin yang sudah login

// ---------- fungsi khusus halaman ini ----------

/** Daftar ringkas pelanggan untuk pilihan transaksi. */
function pelanggan_opsi(): array
{
    return db_all('SELECT id, name, phone FROM customers ORDER BY name ASC');
}

// ---------- tampilan ----------

$title = 'Transaksi baru';
$subtitle = 'Catat cucian yang masuk. Harga dan total dihitung otomatis.';
$services = layanan_aktif();
$customers = pelanggan_opsi();
$scripts = ['admin'];
$layout = 'admin';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<section data-page="transaction-create" data-base="<?= url('/admin/transaksi.php') ?>" class="mx-auto max-w-4xl space-y-5">
  <a href="<?= url('/admin/transaksi.php') ?>" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-brand-600"><i data-lucide="arrow-left" class="size-4"></i> Kembali ke transaksi</a>
  <form id="transaction-form" class="space-y-5">
    <div class="panel space-y-4 p-5 sm:p-6">
      <div><h2 class="font-display text-lg font-bold">Data pelanggan</h2><p class="text-sm text-slate-500">Pilih pelanggan terdaftar atau masukkan pelanggan baru.</p></div>
      <div class="flex flex-wrap gap-2"><label class="flex items-center gap-2 text-sm"><input type="radio" name="customer_mode" value="existing" <?= $customers ? 'checked' : '' ?>> Pelanggan terdaftar</label><label class="flex items-center gap-2 text-sm"><input type="radio" name="customer_mode" value="new" <?= !$customers ? 'checked' : '' ?>> Pelanggan baru</label></div>
      <div id="existing-customer"><label class="label" for="customer_id">Pilih pelanggan</label><select id="customer_id" class="input"><option value="">Pilih pelanggan...</option><?php foreach ($customers as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?> · <?= e($c['phone']) ?></option><?php endforeach; ?></select><?php if (!$customers): ?><p class="mt-2 text-xs text-amber-700">Belum ada pelanggan. Pilih opsi pelanggan baru.</p><?php endif; ?></div>
      <div id="new-customer" class="hidden grid gap-3 sm:grid-cols-2">
        <div><label class="label" for="new-name">Nama pelanggan</label><input id="new-name" class="input" maxlength="100"></div>
        <div><label class="label" for="new-phone">Nomor telepon</label><input id="new-phone" class="input" maxlength="20" inputmode="tel"></div>
        <div class="sm:col-span-2"><label class="label" for="new-address">Alamat (opsional)</label><textarea id="new-address" class="input" rows="2" maxlength="500"></textarea></div>
      </div>
    </div>
    <div class="panel space-y-4 p-5 sm:p-6">
      <div class="flex items-center justify-between gap-3"><div><h2 class="font-display text-lg font-bold">Layanan laundry</h2><p class="text-sm text-slate-500">Harga mengikuti master layanan.</p></div><button type="button" id="add-line" class="btn-outline"><i data-lucide="plus" class="size-4"></i> Tambah layanan</button></div>
      <div id="transaction-lines" class="space-y-3"></div>
      <div class="flex items-center justify-between border-t border-slate-100 pt-4"><span class="font-semibold">Perkiraan total</span><strong id="transaction-total" class="font-display text-2xl text-brand-600">Rp 0</strong></div>
    </div>
    <div class="panel space-y-3 p-5 sm:p-6"><label class="label" for="notes">Catatan (opsional)</label><textarea id="notes" class="input" rows="3" maxlength="500" placeholder="Catatan khusus untuk pesanan..."></textarea></div>
    <div class="flex justify-end gap-2"><a href="<?= url('/admin/transaksi.php') ?>" class="btn-ghost">Batal</a><button class="btn-primary" type="submit"><i data-lucide="save" class="size-4"></i> Simpan transaksi</button></div>
  </form>
  <script type="application/json" id="transaction-services"><?= json_encode(array_map(fn($s)=>['id'=>(int)$s['id'],'name'=>$s['name'],'price'=>(float)$s['price'],'unit'=>$s['unit'],'hours'=>(int)$s['estimated_hours']],$services), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?></script>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
