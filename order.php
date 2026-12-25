<?php
// Pesan laundry tanpa akun. GET = form, POST = kirim pesanan (name, phone, address, svc_<id>=1, notes, website = honeypot).

require __DIR__ . '/includes/functions.php';

// ---------- fungsi khusus halaman ini ----------

const PESANAN_MAKS_MENUNGGU = 5;      // permintaan online belum dikonfirmasi per pelanggan (cegah spam)

const PESANAN_JEDA_DETIK = 20;        // jeda antar pesanan dari sesi yang sama

function pesanan_hitung_menunggu(int $customerId): int
{
    return (int) db_one(
        "SELECT COUNT(*) AS n FROM transactions WHERE customer_id = ? AND source = 'online' AND is_confirmed = 0",
        [$customerId]
    )['n'];
}

/**
 * Pesanan online: pilih layanan saja, TANPA berat/jumlah (diisi admin lewat halaman admin/transaksi.php).
 * $customer: [name, phone, address] -> dicocokkan dengan pelanggan lama lewat no. HP.
 * Berhasil: hasil_ok('', ['id' => ..., 'invoice_code' => ...]).
 */
function pesanan_online_buat(array $customer, ?int $userId, array $serviceIds, ?string $notes): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $serviceIds), fn($i) => $i > 0)));
    if (!$ids) return gagal_field('services', 'Pilih minimal satu layanan');
    if (count($ids) > TRANSAKSI_MAKS_BARIS) {
        return gagal_field('services', 'Maksimal ' . TRANSAKSI_MAKS_BARIS . ' jenis layanan per pesanan');
    }

    $existing = pelanggan_cari_hp($customer['phone']);
    $knownId = $existing ? (int) $existing['id'] : null;
    if ($knownId && pesanan_hitung_menunggu($knownId) >= PESANAN_MAKS_MENUNGGU) {
        return hasil_gagal('Masih ada ' . PESANAN_MAKS_MENUNGGU . ' pesanan yang menunggu konfirmasi. Tunggu admin memprosesnya dulu.', 409);
    }

    $in = implode(',', array_fill(0, count($ids), '?'));
    $services = [];
    foreach (db_all("SELECT id, price, is_active FROM services WHERE id IN ($in)", $ids) as $sv) $services[(int) $sv['id']] = $sv;
    foreach ($ids as $sid) {
        if (empty($services[$sid]) || !(int) $services[$sid]['is_active']) {
            return gagal_field('services', 'Ada layanan yang sudah tidak tersedia, muat ulang halaman');
        }
    }

    $now = date('Y-m-d H:i:s');
    db_begin();
    try {
        $customerId = $knownId ?? pelanggan_tambah($customer['name'], $customer['phone'], $customer['address']);
        [$id, $invoice] = transaksi_simpan_header($customerId, $userId, $now, null, 0.0, $notes, 'online', 0);
        foreach ($ids as $sid) {
            db_execute(
                'INSERT INTO transaction_details (transaction_id, service_id, quantity, price_at_order, subtotal) VALUES (?, ?, 0, ?, 0)',
                [$id, $sid, (float) $services[$sid]['price']]
            );
        }
        db_execute("INSERT INTO payments (transaction_id, amount, status) VALUES (?, 0, 'belum_dibayar')", [$id]);
        transaksi_catat_riwayat($id, 'diterima', 'Permintaan pesanan dikirim, menunggu konfirmasi admin', $userId, $now);
        db_commit();
    } catch (Throwable $e) {
        db_rollback();
        error_log('Pesanan online gagal: ' . $e->getMessage());
        return hasil_gagal('Pesanan gagal dikirim, coba lagi', 500);
    }
    return hasil_ok('', ['id' => $id, 'invoice_code' => $invoice]);
}

/** POST JSON/form: name, phone, address, svc_<id>=1, notes, website (honeypot) */
function aksi_pesanan_kirim(array $d): array
{
    if (teks($d['website'] ?? '') !== '') return hasil_gagal('Permintaan ditolak', 422);

    $tunggu = PESANAN_JEDA_DETIK - (time() - (int) ($_SESSION['last_order'] ?? 0));
    if ($tunggu > 0) return hasil_gagal("Tunggu $tunggu detik sebelum mengirim pesanan lagi", 429);

    [$errors, $customer] = pelanggan_validasi($d);
    $notes = teks($d['notes'] ?? '');
    if (mb_strlen($notes) > 500) $errors['notes'] = 'Catatan maksimal 500 karakter';

    $ids = [];
    foreach ($d as $key => $val) {
        if (preg_match('/^svc_(\d+)$/', (string) $key, $m) && $val) $ids[] = (int) $m[1];
    }
    if (!$ids) $errors['services'] = 'Pilih minimal satu layanan';
    if ($errors) return gagal_validasi($errors);

    $r = pesanan_online_buat($customer, null, $ids, $notes === '' ? null : $notes);
    if (!$r['ok']) return $r;

    $_SESSION['last_order'] = time();
    $last4 = substr(preg_replace('/\D/', '', $customer['phone']), -4);
    return hasil_ok('Pesanan terkirim. Simpan kode ' . $r['invoice_code'],
        ['redirect' => url('/track.php?code=' . urlencode($r['invoice_code']) . '&phone=' . $last4 . '&new=1')], 201);
}

// ---------- proses ----------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    kirim_hasil(aksi_pesanan_kirim(ambil_input()));
}

// ---------- tampilan ----------

$title = 'Pesan Laundry';
$services = layanan_aktif();
$contact = config('contact');
$layout = 'publik';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<?php $groups = ['kg' => ['Per kilogram', 'scale'], 'pcs' => ['Satuan', 'shirt']]; ?>
<div class="up-wrap py-10 lg:py-14">
  <header class="up-grid items-end border-b-4 border-navy pb-8">
    <div class="lg:col-span-8">
      <h1 class="up-title text-6xl sm:text-7xl">Pesan laundry</h1>
      <p class="mt-4 max-w-[58ch] leading-relaxed">Tanpa daftar akun. Pilih layanan dan isi kontak, lalu kamu dapat kode untuk melacak status. Berat ditimbang saat cucian diterima.</p>
    </div>
    <ol class="font-mono text-xs lg:col-span-4">
      <?php foreach (['Pilih layanan', 'Isi data kontak', 'Dapat kode pelacakan'] as $i => $step): ?>
        <li class="flex gap-4 border-t border-navy/30 py-2"><span class="font-semibold text-brick">0<?= $i + 1 ?></span><?= e($step) ?></li>
      <?php endforeach; ?>
    </ol>
  </header>

<?php if (!$services): ?>
  <div class="py-16 text-center">
    <h2 class="up-title text-3xl">Belum ada layanan tersedia</h2>
    <p class="mt-2">Silakan kembali lagi nanti.</p>
  </div>
<?php else: ?>
  <form id="order-form" method="post" action="<?= url('/order.php') ?>" data-ajax class="up-grid mt-10">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="hidden" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>

    <div class="min-w-0 space-y-12 lg:col-span-8">
      <div class="space-y-8">
        <h2 class="up-title text-3xl">Pilih layanan</h2>
        <?php foreach ($groups as $unit => [$label, $gIcon]):
          $items = array_filter($services, fn($s) => $s['unit'] === $unit);
          if (!$items) continue; ?>
          <fieldset class="uc-card min-w-0 overflow-hidden">
            <legend class="sr-only"><?= e($label) ?></legend>
            <div aria-hidden="true" class="border-b-2 border-navy bg-navy px-5 py-3 font-heading text-xl font-bold uppercase tracking-wide text-offwhite"><?= e($label) ?></div>
            <?php foreach ($items as $s): ?>
              <label class="uc-row last:border-b-0">
                <input type="checkbox" name="svc_<?= (int) $s['id'] ?>" value="1" class="peer sr-only"
                  data-svc data-name="<?= e($s['name']) ?>" data-price="<?= e(rupiah($s['price'])) ?>" data-unit="<?= e($s['unit']) ?>" data-hours="<?= (int) $s['estimated_hours'] ?>" data-eta="<?= e(durasi((int) $s['estimated_hours'])) ?>">
                <span class="uc-check" aria-hidden="true"><i data-lucide="check" class="size-4"></i></span>
                <span class="min-w-0 flex-1">
                  <span class="block font-bold"><?= e($s['name']) ?></span>
                  <span class="block text-sm"><?= e($s['description'] ?: 'Tanpa deskripsi') ?></span>
                  <span class="mt-1 block font-mono text-xs"><?= e(durasi((int) $s['estimated_hours'])) ?></span>
                </span>
                <span class="shrink-0 text-right"><strong class="up-title text-2xl"><?= e(rupiah($s['price'])) ?></strong><span class="block font-mono text-xs">/<?= e($s['unit']) ?></span></span>
              </label>
            <?php endforeach; ?>
          </fieldset>
        <?php endforeach; ?>
        <p data-error-for="services" class="uc-error hidden" role="alert"></p>
      </div>

      <div>
        <h2 class="up-title border-b-2 border-navy pb-3 text-3xl">Data pelanggan</h2>
        <div class="mt-6 grid gap-5 sm:grid-cols-2">
          <div>
            <label class="label" for="name">Nama</label>
            <input class="input" id="name" name="name" required minlength="3" maxlength="100" autocomplete="name" placeholder="Nama lengkap">
            <p data-error-for="name" class="uc-error hidden"></p>
          </div>
          <div>
            <label class="label" for="phone">No. HP / WhatsApp</label>
            <input class="input" id="phone" name="phone" type="tel" required minlength="8" maxlength="20" pattern="[0-9+\-\s]+" autocomplete="tel" inputmode="tel" placeholder="08xxxxxxxxxx">
            <p data-error-for="phone" class="uc-error hidden"></p>
          </div>
          <div>
            <label class="label" for="address">Alamat <span class="font-normal">(opsional)</span></label>
            <textarea class="input" id="address" name="address" rows="3" maxlength="255"></textarea>
            <p data-error-for="address" class="uc-error hidden"></p>
          </div>
          <div>
            <label class="label" for="notes">Catatan <span class="font-normal">(opsional)</span></label>
            <textarea id="notes" name="notes" rows="3" maxlength="500" class="input" placeholder="Contoh: jangan pakai pewangi"></textarea>
            <p data-error-for="notes" class="uc-error hidden"></p>
          </div>
        </div>
      </div>
    </div>

    <aside class="up-side min-w-0 lg:col-span-4">
      <div class="uc-card overflow-hidden">
        <h3 class="flex items-center justify-between gap-3 bg-navy px-5 py-4 text-offwhite"><span class="up-title text-2xl">Pesananmu</span> <span id="sum-count" class="font-mono text-xs text-utility-yellow">0 layanan</span></h3>
        <div class="p-5">
          <ul id="sum-list" class="space-y-2 text-sm"></ul>
          <p id="sum-empty" class="text-sm text-navy/70">Belum ada layanan dipilih.</p>
          <p id="sum-eta" class="mt-4 hidden items-center gap-2 border-t border-navy/25 pt-3 font-mono text-xs"><i data-lucide="clock" class="size-4 shrink-0"></i> <span></span></p>
          <button id="order-submit" type="submit" class="btn-pesan mt-6 w-full"><i data-lucide="send" class="size-4"></i> Kirim pesanan</button>
          <p class="mt-5 text-xs leading-relaxed text-navy/75">Total dihitung setelah cucian ditimbang. Simpan kode pesanan dan ingat 4 digit terakhir no. HP untuk melacak status.</p>
        </div>
      </div>
    </aside>
  </form>
  <script type="module" src="<?= url('/assets/dist/order.js') ?>"></script>
<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
