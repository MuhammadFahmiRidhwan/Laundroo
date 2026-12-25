<?php
// Lacak pesanan tanpa akun: GET ?code=<kode invoice>&phone=<4 digit terakhir no. HP>.

require __DIR__ . '/includes/functions.php';

// ---------- fungsi khusus halaman ini ----------

const LACAK_MAKS_GAGAL = 8;           // percobaan salah per sesi

const LACAK_JENDELA_DETIK = 600;      // dalam rentang waktu ini

/** Cari transaksi untuk halaman tracking publik: kode invoice + 4 digit terakhir no. HP harus cocok. */
function pelacakan_cari(string $code, string $last4): ?array
{
    $r = db_one(
        'SELECT t.id, c.phone FROM transactions t JOIN customers c ON c.id = t.customer_id WHERE t.invoice_code = ?',
        [$code]
    );
    if (!$r) return null;
    $digits = preg_replace('/\D/', '', $r['phone']);
    if (strlen($last4) !== 4 || !hash_equals(substr($digits, -4), $last4)) return null;
    return transaksi_cari_id((int) $r['id']);
}

function pelacakan_terlalu_banyak_gagal(): bool
{
    $f = $_SESSION['track_fails'] ?? null;
    if (!$f || time() - $f['t'] > LACAK_JENDELA_DETIK) return false;
    return $f['n'] >= LACAK_MAKS_GAGAL;
}

function pelacakan_catat_gagal(): void
{
    $f = $_SESSION['track_fails'] ?? null;
    $_SESSION['track_fails'] = (!$f || time() - $f['t'] > LACAK_JENDELA_DETIK)
        ? ['n' => 1, 't' => time()]
        : ['n' => $f['n'] + 1, 't' => $f['t']];
}

// ---------- proses ----------

$code = strtoupper(teks($_GET['code'] ?? ''));
$phone = preg_replace('/\D/', '', teks($_GET['phone'] ?? ''));
$t = null;
$error = null;

if ($code !== '' || $phone !== '') {
    if (pelacakan_terlalu_banyak_gagal()) {
        $error = 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.';
    } elseif ($code === '' || strlen($phone) < 4) {
        $error = 'Isi kode invoice dan 4 digit terakhir no. HP.';
    } else {
        $t = pelacakan_cari(mb_substr($code, 0, 30), substr($phone, -4));
        if (!$t) {
            pelacakan_catat_gagal();
            $error = 'Pesanan tidak ditemukan. Periksa kembali kode dan nomor HP.';
        }
    }
}

// ---------- tampilan ----------

$title = 'Lacak Pesanan';
$phone = $phone === '' ? '' : substr($phone, -4);
$details = $t ? transaksi_detail((int) $t['id']) : [];
$history = $t ? transaksi_riwayat((int) $t['id']) : [];
$isNew = $t && ($_GET['new'] ?? '') === '1';
$contact = config('contact');
$layout = 'publik';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<?php
$wa = preg_replace('/\D/', '', $contact['whatsapp'] ?? '');
$stepIcon = ['diterima' => 'inbox', 'dicuci' => 'waves', 'dikeringkan' => 'wind', 'disetrika' => 'flame', 'siap_diambil' => 'package-check', 'selesai' => 'badge-check'];
?>
<div class="up-wrap py-10 lg:py-14">
<section class="up-grid items-end border-b-4 border-navy pb-8">
  <div class="lg:col-span-5">
    <h1 class="up-title text-6xl sm:text-7xl">Lacak pesanan</h1>
    <p class="mt-4 max-w-[44ch] leading-relaxed">Masukkan kode invoice dan 4 digit terakhir nomor HP yang dipakai saat memesan.</p>
  </div>
  <form method="get" action="<?= url('/track.php') ?>" data-loading class="uc-card-navy up-paper-navy grid gap-4 bg-navy p-5 sm:grid-cols-[1fr_8.5rem] sm:p-6 lg:col-span-7">
    <div>
      <label class="label !text-offwhite" for="code">Kode invoice</label>
      <input class="input font-mono uppercase" id="code" name="code" value="<?= e($code) ?>" required maxlength="30" placeholder="LDR-261210-AB12" autocomplete="off">
    </div>
    <div>
      <label class="label !text-offwhite" for="phone">4 digit akhir HP</label>
      <input class="input font-mono" id="phone" name="phone" value="<?= e($phone) ?>" required inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="1234" autocomplete="off">
    </div>
    <button class="btn-pesan uc-on-navy sm:col-span-2" type="submit"><i data-lucide="search" class="size-4"></i> Cari pesanan</button>
  </form>
</section>

<div class="mt-10 space-y-10">
  <?php if ($error): ?>
    <div class="uc-alert" role="alert">
      <i data-lucide="circle-alert" class="size-5 shrink-0"></i><p><?= e($error) ?></p>
    </div>
  <?php elseif (!$t): ?>
    <div class="up-grid">
      <h2 class="up-title text-3xl lg:col-span-5">Cek status cucianmu</h2>
      <p class="max-w-[52ch] leading-relaxed lg:col-span-7">Kode invoice ada di struk atau pesan WhatsApp dari admin. Belum punya pesanan? <a class="font-bold text-brick underline underline-offset-4" href="<?= url('/order.php') ?>">Pesan sekarang</a>.</p>
    </div>
  <?php endif; ?>

  <?php if ($t):
    $status = $t['current_status'];
    $confirmed = (int) $t['is_confirmed'];
    $flow = STATUS_FLOW;
    $idx = (int) array_search($status, $flow, true);
    $cur = $confirmed ? $idx : 0;
    $pct = (int) round((($cur + 1) / count($flow)) * 100);
    $payStatus = $t['payment_status'] ?? 'belum_dibayar';
    $waText = rawurlencode('Halo Laundro, saya mau tanya pesanan ' . $t['invoice_code']);
    $kg = 0.0;
    foreach ($details as $d) if ($d['service_unit'] === 'kg') $kg += (float) $d['quantity'];
  ?>
    <?php if ($isNew): ?>
      <section class="uc-in uc-card uc-card-yellow p-5 sm:p-6">
        <p class="up-title flex items-center gap-2 text-3xl"><i data-lucide="circle-check" class="size-6"></i> Pesanan terkirim</p>
        <p class="mt-2 text-sm">Simpan kode di bawah. Buka halaman ini lagi kapan saja bersama 4 digit terakhir no. HP untuk melihat perkembangan cucian.</p>
        <div class="mt-4 flex flex-wrap items-center gap-3">
          <code class="border-2 border-navy bg-offwhite px-4 py-2 font-mono text-lg font-semibold"><?= e($t['invoice_code']) ?></code>
          <button type="button" class="btn-lacak btn-sm" onclick="navigator.clipboard.writeText('<?= e($t['invoice_code']) ?>').then(()=>Laundro.toast('Kode disalin','success'))"><i data-lucide="copy" class="size-4"></i> Salin kode</button>
        </div>
      </section>
    <?php endif; ?>

    <section class="uc-in">
      <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
          <p class="break-all font-mono text-sm font-semibold"><?= e($t['invoice_code']) ?></p>
          <h2 class="up-title mt-1 text-5xl sm:text-6xl"><?= e(status_label($confirmed ? $status : 'diterima')) ?></h2>
          <p class="mt-2 text-sm"><?= e($t['customer_name']) ?> · masuk <?= e(tanggal($t['entry_date'])) ?></p>
        </div>
        <p class="bg-navy px-3 py-2 font-mono text-xs text-offwhite"><?= $pct ?>% selesai</p>
      </div>

      <?php if (!$confirmed): ?>
        <p class="mt-5 bg-utility-yellow px-4 py-3 text-sm font-bold">Menunggu cucian diterima dan ditimbang admin. Total dan estimasi selesai akan muncul setelah itu.</p>
      <?php endif; ?>

      <div class="mt-6 h-2 bg-navy/15"><div class="uc-bar h-full bg-navy" style="width: <?= $pct ?>%"></div></div>
      <ol class="mt-5 grid gap-x-4 sm:grid-cols-3 lg:grid-cols-6">
        <?php foreach ($flow as $i => $s):
          $done = $i < $cur || ($i === $cur && $cur === count($flow) - 1);
          $now = $i === $cur && !$done; ?>
          <li class="uc-step <?= $done ? 'is-done' : ($now ? 'is-now' : 'is-next') ?>" style="--i: <?= $i ?>" <?= $now ? 'aria-current="step"' : '' ?>>
            <span class="uc-mark"><i data-lucide="<?= e($done ? 'check' : $stepIcon[$s]) ?>" class="size-5"></i></span>
            <span>
              <span class="block text-sm font-bold"><?= e(status_label($s)) ?></span>
              <span class="block font-mono text-[11px]"><?= $done ? 'Selesai' : ($now ? 'Berlangsung' : 'Berikutnya') ?></span>
            </span>
          </li>
        <?php endforeach; ?>
      </ol>

      <dl class="mt-8 grid border-y-2 border-navy sm:grid-cols-2 lg:grid-cols-4">
        <div class="py-4 pr-4"><dt class="font-mono text-xs">Estimasi selesai</dt><dd class="mt-1 font-bold"><?= $confirmed ? e(tanggal($t['estimated_done'], true)) : '-' ?></dd></div>
        <div class="py-4 pr-4"><dt class="font-mono text-xs">Berat akhir</dt><dd class="up-title mt-1 text-3xl"><?= $confirmed && $kg > 0 ? rtrim(rtrim(number_format($kg, 2, ',', '.'), '0'), ',') . ' kg' : '-' ?></dd></div>
        <div class="py-4 pr-4"><dt class="font-mono text-xs">Total tagihan</dt><dd class="up-title mt-1 text-3xl"><?= $confirmed ? e(rupiah($t['total_amount'])) : 'Menunggu penimbangan' ?></dd></div>
        <div class="py-4"><dt class="font-mono text-xs">Pembayaran</dt><dd class="mt-2"><span class="badge <?= e(payment_badge($payStatus)) ?>"><?= e(payment_label($payStatus)) ?></span></dd></div>
      </dl>
    </section>

    <div class="uc-in grid gap-10 md:grid-cols-2">
      <section>
        <h2 class="up-title border-b-2 border-navy pb-3 text-3xl">Rincian layanan</h2>
        <div class="mt-4 space-y-3">
          <?php foreach ($details as $d): ?>
            <div class="flex justify-between gap-3 border-b border-navy/30 pb-3 last:border-0 last:pb-0">
              <div>
                <p class="text-sm font-semibold"><?= e($d['service_name']) ?></p>
                <p class="mt-0.5 text-xs ">
                  <?php if ($confirmed): ?>
                    <?= rtrim(rtrim(number_format((float) $d['quantity'], 2, ',', '.'), '0'), ',') ?> <?= e($d['service_unit']) ?> × <?= e(rupiah($d['price_at_order'])) ?>
                  <?php else: ?>
                    Menunggu penimbangan · <?= e(rupiah($d['price_at_order'])) ?>/<?= e($d['service_unit']) ?>
                  <?php endif; ?>
                </p>
              </div>
              <p class="text-sm font-semibold"><?= $confirmed ? e(rupiah($d['subtotal'])) : '-' ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <section>
        <h2 class="up-title border-b-2 border-navy pb-3 text-3xl">Riwayat pengerjaan</h2>
        <ol class="relative mt-4 space-y-5 border-l-2 border-navy pl-5">
          <?php foreach (array_reverse($history) as $n => $h): ?>
            <li class="relative">
              <span class="absolute -left-[1.6rem] top-1 size-3 <?= $n === 0 ? 'bg-brick' : 'bg-navy' ?>"></span>
              <p class="text-sm font-semibold"><?= e(status_label($h['status'])) ?></p>
              <p class="text-xs "><?= e(tanggal($h['changed_at'], true)) ?></p>
              <?php if ($h['note']): ?><p class="mt-1 text-sm "><?= e($h['note']) ?></p><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      </section>
    </div>

    <?php if ($wa): ?>
      <a href="https://wa.me/<?= e($wa) ?>?text=<?= $waText ?>" target="_blank" rel="noopener" class="btn-lacak w-full"><i data-lucide="message-circle" class="size-4"></i> Tanya admin via WhatsApp</a>
    <?php endif; ?>
  <?php endif; ?>
</div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
