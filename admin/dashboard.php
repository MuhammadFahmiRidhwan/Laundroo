<?php
// Dashboard admin.

require __DIR__ . '/../includes/functions.php';
wajib_admin();   // halaman ini hanya untuk admin yang sudah login

// ---------- fungsi khusus halaman ini ----------

function pelanggan_terbaru(int $limit = 5): array
{
    return db_all(
        'SELECT c.id, c.name, c.phone, c.created_at FROM customers c ORDER BY c.created_at DESC, c.id DESC LIMIT ' . (int) $limit
    );
}

function pelanggan_hitung(): array
{
    $r = db_one('SELECT COUNT(*) AS total FROM customers');
    return ['total' => (int) ($r['total'] ?? 0)];
}

/** Statistik utama dashboard admin */
function dashboard_statistik(): array
{
    $transactions = db_one("SELECT COUNT(*) AS total, COALESCE(SUM(current_status <> 'selesai'), 0) AS active FROM transactions");
    $revenue = db_one("SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE status = 'lunas'");
    $unpaid = db_one(
        "SELECT COUNT(*) AS total FROM payments p JOIN transactions t ON t.id = p.transaction_id
         WHERE p.status = 'belum_dibayar' AND t.is_confirmed = 1"
    );
    $pending = db_one('SELECT COUNT(*) AS total FROM transactions WHERE is_confirmed = 0');

    return [
        'pending_online' => (int) $pending['total'],
        'total' => (int) $transactions['total'],
        'active' => (int) $transactions['active'],
        'revenue' => (float) $revenue['total'],
        'unpaid' => (int) $unpaid['total'],
    ];
}

/** Pendapatan per bulan selama enam bulan terakhir (hanya bulan yang ada pembayaran) */
function dashboard_pendapatan_bulanan(): array
{
    return db_all(
        "SELECT DATE_FORMAT(paid_at, '%Y-%m') AS month, COALESCE(SUM(amount), 0) AS revenue
         FROM payments
         WHERE status = 'lunas'
           AND paid_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
         GROUP BY DATE_FORMAT(paid_at, '%Y-%m')
         ORDER BY month ASC"
    );
}

/** Label + nilai enam bulan untuk Chart.js, bulan tanpa pendapatan diisi 0. Return [labels, revenue] */
function dashboard_data_grafik(): array
{
    $map = [];
    foreach (dashboard_pendapatan_bulanan() as $row) $map[$row['month']] = (float) $row['revenue'];

    $labels = [];
    $revenue = [];
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m', strtotime(date('Y-m-01') . " -$i months"));
        $labels[] = date('M Y', strtotime($month . '-01'));
        $revenue[] = $map[$month] ?? 0;
    }
    return [$labels, $revenue];
}

/** Lima transaksi terbaru untuk dashboard */
function dashboard_transaksi_terbaru(): array
{
    return db_all(
        "SELECT t.id, t.invoice_code, t.entry_date, t.total_amount, t.current_status, t.is_confirmed,
                c.name AS customer_name, p.status AS payment_status
         FROM transactions t
         JOIN customers c ON c.id = t.customer_id
         LEFT JOIN payments p ON p.transaction_id = t.id
         ORDER BY t.created_at DESC, t.id DESC
         LIMIT 5"
    );
}

// ---------- proses ----------

$ringkasan = transaksi_ringkasan();
[$chartLabels, $chartRevenue] = dashboard_data_grafik();

// ---------- tampilan ----------

$title = 'Dashboard';
$subtitle = hari_ini();
$services = layanan_hitung();
$customers = pelanggan_hitung();
$latest = pelanggan_terbaru(5);
$transactionStats = dashboard_statistik();
$statusCounts = $ringkasan['by_status'];
$latestTransactions = dashboard_transaksi_terbaru();
$scripts = ['dashboard'];
$layout = 'admin';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<?php
$text = 'Pantau transaksi, pendapatan, dan perkembangan operasional laundry dari satu tempat.';
$heading = salam() . ', ' . explode(' ', trim(user_login()['name']))[0];

$statusLabels = [
  'diterima' => 'Pesanan diterima',
  'dicuci' => 'Sedang dicuci',
  'dikeringkan' => 'Sedang dikeringkan',
  'disetrika' => 'Sedang disetrika',
  'siap_diambil' => 'Siap diambil',
  'selesai' => 'Selesai',
];

$stats = [
  [
    'label' => 'Total transaksi',
    'value' => $transactionStats['total'],
    'icon' => 'receipt-text',
    'color' => 'bg-blue-50 text-blue-600',
  ],
  [
    'label' => 'Pendapatan lunas',
    'value' => rupiah($transactionStats['revenue']),
    'icon' => 'wallet',
    'color' => 'bg-emerald-50 text-emerald-600',
  ],
  [
    'label' => 'Pesanan aktif',
    'value' => $transactionStats['active'],
    'icon' => 'washing-machine',
    'color' => 'bg-amber-50 text-amber-600',
  ],
  [
    'label' => 'Total pelanggan',
    'value' => $customers['total'],
    'icon' => 'users',
    'color' => 'bg-violet-50 text-violet-600',
  ],
];
?>

<div class="space-y-6">

  <?php /** Banner sapaan dashboard. Variabel: $heading, $text */ ?>
<section class="relative overflow-hidden rounded-3xl bg-linear-to-br from-brand-500 via-brand-400 to-accent p-6 text-snow shadow-lg shadow-brand-500/20 sm:p-8">
  <span class="pointer-events-none absolute -right-10 -top-12 size-52 rounded-full bg-snow/15"></span>
  <span class="pointer-events-none absolute right-24 top-24 size-20 rounded-full border-4 border-snow/25"></span>
  <span class="pointer-events-none absolute -bottom-10 right-1/3 size-32 rounded-full bg-snow/10"></span>
  <div class="relative max-w-xl">
    <h2 class="font-display text-2xl font-extrabold leading-tight sm:text-3xl"><?= e($heading) ?></h2>
    <p class="mt-2 text-sm leading-relaxed text-snow/90 sm:text-base"><?= e($text) ?></p>
  </div>
</section>

  <?php if (!empty($transactionStats['pending_online'])): ?>
    <a href="<?= url('/admin/transaksi.php?source=online') ?>" class="flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm font-semibold text-amber-700 transition hover:bg-amber-100">
      <i data-lucide="inbox" class="size-5"></i>
      <?= (int) $transactionStats['pending_online'] ?> pesanan online menunggu ditimbang &amp; dikonfirmasi
      <i data-lucide="arrow-up-right" class="ml-auto size-4"></i>
    </a>
  <?php endif; ?>

  <!-- Statistik -->
  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

    <?php foreach ($stats as $s): ?>

      <section class="panel flex items-center gap-4 p-5">

        <span class="grid size-12 shrink-0 place-items-center rounded-2xl <?= $s['color'] ?>">
          <i data-lucide="<?= $s['icon'] ?>" class="size-6"></i>
        </span>

        <div class="min-w-0">
          <p class="font-display text-2xl font-extrabold">
            <?= e($s['value']) ?>
          </p>

          <p class="mt-1 text-sm text-slate-500">
            <?= e($s['label']) ?>
          </p>
        </div>

      </section>

    <?php endforeach; ?>

  </div>

  <!-- Grafik dan pembayaran -->
  <div class="grid gap-6 lg:grid-cols-[1.5fr_1fr]">

    <section class="panel p-5 sm:p-6">

      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="font-display text-lg font-bold">
            Grafik Pendapatan
          </h2>

          <p class="mt-1 text-sm text-slate-500">
            Pendapatan pembayaran lunas selama enam bulan terakhir.
          </p>
        </div>

        <span class="badge badge-info">6 Bulan</span>
      </div>

      <div class="relative mt-6 h-64">
        <canvas id="revenueChart" data-labels="<?= e(json_encode($chartLabels)) ?>"
          data-values="<?= e(json_encode($chartRevenue)) ?>">
        </canvas>
      </div>

    </section>

    <section class="panel p-5 sm:p-6">

      <h2 class="font-display text-lg font-bold">
        Ringkasan Pesanan
      </h2>

      <p class="mt-1 text-sm text-slate-500">
        Jumlah pesanan berdasarkan status pengerjaan.
      </p>

      <div class="mt-5 space-y-4">

        <?php foreach ($statusLabels as $key => $label): ?>

          <?php
          $count = (int) ($statusCounts[$key] ?? 0);
          $total = max(1, $transactionStats['total']);
          $percent = round(($count / $total) * 100);
          ?>

          <div>

            <div class="mb-2 flex justify-between gap-3 text-sm">
              <span class="text-slate-600">
                <?= e($label) ?>
              </span>

              <span class="font-semibold">
                <?= $count ?>
              </span>
            </div>

            <div class="h-2 overflow-hidden rounded-full bg-slate-100">
              <div class="h-full rounded-full bg-brand-500" style="width: <?= $percent ?>%">
              </div>
            </div>

          </div>

        <?php endforeach; ?>

      </div>

      <div class="mt-6 border-t border-slate-100 pt-4">

        <p class="text-sm text-slate-500">
          Pembayaran belum lunas
        </p>

        <p class="mt-1 font-display text-2xl font-extrabold text-amber-600">
          <?= (int) $transactionStats['unpaid'] ?>
        </p>

      </div>

    </section>

  </div>

  <!-- Transaksi terbaru -->
  <section class="panel overflow-hidden">

    <div class="flex flex-wrap items-center justify-between gap-3 p-5 sm:p-6">

      <div>
        <h2 class="font-display text-lg font-bold">
          Transaksi Terbaru
        </h2>

        <p class="mt-1 text-sm text-slate-500">
          Lima transaksi terakhir yang tercatat.
        </p>
      </div>

      <a href="<?= url('/admin/transaksi.php') ?>" class="text-sm font-semibold text-brand-600 hover:underline">
        Lihat semua
      </a>

    </div>

    <?php if (!$latestTransactions): ?>

      <div class="px-5 pb-8 text-center text-sm text-slate-500">
        Belum ada transaksi.
      </div>

    <?php else: ?>

      <div class="overflow-x-auto">

        <table class="w-full text-left text-sm">

          <thead class="bg-slate-50 text-xs text-slate-500">
            <tr>
              <th class="px-5 py-3 font-semibold">Invoice</th>
              <th class="px-5 py-3 font-semibold">Pelanggan</th>
              <th class="px-5 py-3 font-semibold">Total</th>
              <th class="px-5 py-3 font-semibold">Status</th>
              <th class="px-5 py-3 font-semibold">Pembayaran</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100">

            <?php foreach ($latestTransactions as $t): ?>

              <tr class="hover:bg-slate-50/70">

                <td class="whitespace-nowrap px-5 py-4">
                  <a href="<?= transaksi_url((int) $t['id']) ?>"
                    class="font-semibold text-brand-600 hover:underline">
                    <?= e($t['invoice_code']) ?>
                  </a>

                  <p class="mt-1 text-xs text-slate-400">
                    <?= e(tanggal($t['entry_date'])) ?>
                  </p>
                </td>

                <td class="whitespace-nowrap px-5 py-4 font-medium">
                  <?= e($t['customer_name']) ?>
                </td>

                <td class="whitespace-nowrap px-5 py-4 font-semibold">
                  <?= (int) $t['is_confirmed']
                    ? e(rupiah($t['total_amount']))
                    : 'Belum final' ?>
                </td>

                <td class="whitespace-nowrap px-5 py-4">
                  <span class="badge <?= e(status_badge($t['current_status'])) ?>">
                    <?= e(status_label($t['current_status'])) ?>
                  </span>
                </td>

                <td class="whitespace-nowrap px-5 py-4">
                  <?php
                  $paymentStatus = $t['payment_status'] ?? 'belum_dibayar';
                  ?>

                  <span class="badge <?= e(payment_badge($paymentStatus)) ?>">
                    <?= e(payment_label($paymentStatus)) ?>
                  </span>
                </td>

              </tr>

            <?php endforeach; ?>

          </tbody>

        </table>

      </div>

    <?php endif; ?>

  </section>

  <!-- Pelanggan terbaru dan aksi cepat -->
  <div class="grid gap-6 lg:grid-cols-[1.4fr_1fr]">

    <section class="panel p-6">

      <div class="flex items-center justify-between gap-3">
        <h3 class="font-display text-lg font-bold">
          Pelanggan Terbaru
        </h3>

        <a href="<?= url('/admin/pelanggan.php') ?>" class="text-sm font-semibold text-brand-600 hover:underline">
          Lihat semua
        </a>
      </div>

      <?php if (!$latest): ?>

        <p class="mt-5 text-sm text-slate-500">
          Belum ada pelanggan.
        </p>

      <?php else: ?>

        <ul class="mt-4 divide-y divide-slate-100">

          <?php foreach ($latest as $c): ?>

            <li class="flex items-center gap-3 py-3">

              <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-100 font-bold text-brand-600">
                <?= e(mb_strtoupper(mb_substr($c['name'], 0, 1))) ?>
              </span>

              <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold">
                  <?= e($c['name']) ?>
                </p>

                <p class="truncate text-xs text-slate-500">
                  <?= e($c['phone']) ?>
                </p>
              </div>

              <span class="text-xs text-slate-400"><?= e(tanggal($c['created_at'])) ?></span>

            </li>

          <?php endforeach; ?>

        </ul>

      <?php endif; ?>

    </section>

    <section class="panel p-6">

      <h3 class="font-display text-lg font-bold">
        Aksi Cepat
      </h3>

      <div class="mt-4 grid gap-3">

        <a href="<?= url('/admin/transaksi_baru.php') ?>"
          class="flex items-center gap-3 rounded-2xl border border-slate-200 p-4 transition hover:border-brand-400 hover:bg-brand-50/50">

          <span class="grid size-10 place-items-center rounded-xl bg-brand-50 text-brand-600">
            <i data-lucide="plus" class="size-5"></i>
          </span>

          <span class="text-sm font-semibold">
            Buat transaksi baru
          </span>

          <i data-lucide="arrow-up-right" class="ml-auto size-4 text-slate-400"></i>

        </a>

        <a href="<?= url('/admin/pelanggan.php?new=1') ?>"
          class="flex items-center gap-3 rounded-2xl border border-slate-200 p-4 transition hover:border-brand-400 hover:bg-brand-50/50">

          <span class="grid size-10 place-items-center rounded-xl bg-cyan-50 text-cyan-700">
            <i data-lucide="users" class="size-5"></i>
          </span>

          <span class="text-sm font-semibold">
            Tambah pelanggan
          </span>

          <i data-lucide="arrow-up-right" class="ml-auto size-4 text-slate-400"></i>

        </a>

      </div>

    </section>

  </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
