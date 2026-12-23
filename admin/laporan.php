<?php
// Laporan transaksi: ?from=&to=&status=&payment=

require __DIR__ . '/../includes/functions.php';
wajib_admin();   // halaman ini hanya untuk admin yang sudah login

// ---------- fungsi khusus halaman ini ----------

/** Laporan transaksi berdasarkan tanggal masuk, status, dan pembayaran. $f: from, to, status, payment */
function laporan_transaksi(array $f): array
{
    $where = [];
    $params = [];
    if (!empty($f['from'])) { $where[] = 't.entry_date >= ?'; $params[] = $f['from']; }
    if (!empty($f['to'])) { $where[] = 't.entry_date <= ?'; $params[] = $f['to']; }
    if (!empty($f['status'])) { $where[] = 't.current_status = ?'; $params[] = $f['status']; }
    if (!empty($f['payment'])) { $where[] = 'p.status = ?'; $params[] = $f['payment']; }
    $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $base = ' FROM transactions t JOIN customers c ON c.id = t.customer_id LEFT JOIN payments p ON p.transaction_id = t.id ';

    $rows = db_all(
        "SELECT t.id, t.invoice_code, t.entry_date, t.current_status, t.is_confirmed, t.total_amount,
                c.name AS customer_name, p.status AS payment_status, p.method AS payment_method,
                p.amount AS payment_amount, p.paid_at
         $base $sqlWhere ORDER BY t.entry_date DESC, t.id DESC",
        $params
    );

    $summary = db_one(
        "SELECT COUNT(*) AS total_transactions,
                COALESCE(SUM(t.total_amount), 0) AS total_value,
                COALESCE(SUM(CASE WHEN p.status = 'lunas' THEN p.amount ELSE 0 END), 0) AS total_revenue,
                COALESCE(SUM(CASE WHEN p.status = 'belum_dibayar' THEN 1 ELSE 0 END), 0) AS unpaid_count
         $base $sqlWhere",
        $params
    );

    return ['rows' => $rows, 'summary' => $summary];
}

// ---------- proses ----------

$from = teks($_GET['from'] ?? date('Y-m-01'));
$to = teks($_GET['to'] ?? date('Y-m-d'));
$errors = [];

if (!tanggal_valid($from)) { $errors[] = 'Tanggal awal tidak valid.'; $from = ''; }
if (!tanggal_valid($to)) { $errors[] = 'Tanggal akhir tidak valid.'; $to = ''; }
if ($from && $to && $from > $to) {
    $errors[] = 'Tanggal awal tidak boleh melewati tanggal akhir.';
    $from = '';
    $to = '';
}

$status = teks($_GET['status'] ?? '');
if ($status !== '' && !status_valid($status)) $status = '';

$payment = teks($_GET['payment'] ?? '');
if ($payment !== '' && !isset(PAYMENT_LABELS[$payment])) $payment = '';

$filters = ['from' => $from, 'to' => $to, 'status' => $status, 'payment' => $payment];

// ---------- tampilan ----------

$title = 'Laporan';
$subtitle = 'Rekap transaksi dan pendapatan laundry.';
$report = laporan_transaksi($filters);
$layout = 'admin';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<?php
$summary = $report['summary'];
$rows = $report['rows'];
?>

<style>
    @media print {
        body {
            background: white !important;
        }

        #sidebar,
        header,
        #sidebar-overlay,
        .no-print {
            display: none !important;
        }

        main {
            max-width: none !important;
            padding: 0 !important;
        }

        .panel {
            box-shadow: none !important;
            border: 1px solid #ddd !important;
            break-inside: avoid;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #ddd !important;
            padding: 8px !important;
        }

        .print-title {
            display: block !important;
        }
    }

    .print-title {
        display: none;
    }
</style>

<div class="space-y-6">

    <!-- Judul cetak -->
    <div class="print-title mb-6">
        <h1 class="text-2xl font-bold">LAPORAN TRANSAKSI LAUNDRO</h1>
        <p class="mt-2 text-sm">
            Periode:
            <?= e($filters['from'] ?: 'Semua tanggal') ?>
            sampai
            <?= e($filters['to'] ?: 'Semua tanggal') ?>
        </p>
        <p class="text-sm">Dicetak: <?= e(tanggal(date('Y-m-d'), true)) ?></p>
    </div>

    <!-- Filter laporan -->
    <section class="panel p-5 no-print">

        <div class="mb-4">
            <h2 class="font-display text-lg font-bold">
                Filter Laporan
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Tentukan periode dan kategori transaksi yang ingin ditampilkan.
            </p>
        </div>

        <?php if ($errors): ?>
            <div class="mb-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="GET" action="<?= url('/admin/laporan.php') ?>" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">

            <div>
                <label class="mb-1.5 block text-sm font-medium">
                    Dari tanggal
                </label>

                <input type="date" name="from" value="<?= e($filters['from']) ?>" class="input w-full">
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium">
                    Sampai tanggal
                </label>

                <input type="date" name="to" value="<?= e($filters['to']) ?>" class="input w-full">
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium">
                    Status pesanan
                </label>

                <select name="status" class="input w-full">
                    <option value="">Semua status</option>

                    <?php foreach (STATUS_LABELS as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium">
                    Status pembayaran
                </label>

                <select name="payment" class="input w-full">
                    <option value="">Semua pembayaran</option>

                    <?php foreach (PAYMENT_LABELS as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $filters['payment'] === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-4">

                <button type="submit" class="btn-primary">
                    <i data-lucide="filter" class="size-4"></i>
                    Terapkan Filter
                </button>

                <a href="<?= url('/admin/laporan.php') ?>" class="btn-ghost">
                    Reset
                </a>

            </div>

        </form>

    </section>

    <!-- Ringkasan -->
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <section class="panel p-5">
            <p class="text-sm text-slate-500">Jumlah transaksi</p>

            <p class="mt-2 font-display text-2xl font-extrabold">
                <?= (int) $summary['total_transactions'] ?>
            </p>
        </section>

        <section class="panel p-5">
            <p class="text-sm text-slate-500">Total nilai transaksi</p>

            <p class="mt-2 font-display text-xl font-extrabold">
                <?= e(rupiah($summary['total_value'])) ?>
            </p>
        </section>

        <section class="panel p-5">
            <p class="text-sm text-slate-500">Pendapatan lunas</p>

            <p class="mt-2 font-display text-xl font-extrabold text-emerald-600">
                <?= e(rupiah($summary['total_revenue'])) ?>
            </p>
        </section>

        <section class="panel p-5">
            <p class="text-sm text-slate-500">Belum dibayar</p>

            <p class="mt-2 font-display text-2xl font-extrabold text-red-600">
                <?= (int) $summary['unpaid_count'] ?>
            </p>
        </section>

    </div>

    <!-- Tabel laporan -->
    <section class="panel overflow-hidden">

        <div class="flex flex-wrap items-center justify-between gap-3 p-5">

            <div>
                <h2 class="font-display text-lg font-bold">
                    Data Transaksi
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    <?= count($rows) ?> transaksi ditemukan.
                </p>
            </div>

            <button type="button" onclick="window.print()" class="btn-primary no-print">
                <i data-lucide="printer" class="size-4"></i>
                Cetak Laporan
            </button>

        </div>

        <div class="overflow-x-auto">

            <table class="w-full text-left text-sm">

                <thead class="bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="px-5 py-3">No.</th>
                        <th class="px-5 py-3">Invoice</th>
                        <th class="px-5 py-3">Pelanggan</th>
                        <th class="px-5 py-3">Tanggal Masuk</th>
                        <th class="px-5 py-3">Status Pesanan</th>
                        <th class="px-5 py-3">Pembayaran</th>
                        <th class="px-5 py-3 text-right">Total</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    <?php if (!$rows): ?>

                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-500">
                                Tidak ada transaksi pada periode ini.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($rows as $i => $r): ?>

                            <tr class="hover:bg-slate-50">

                                <td class="px-5 py-4">
                                    <?= $i + 1 ?>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 font-semibold">
                                    <a href="<?= transaksi_url((int) $r['id']) ?>"
                                        class="text-brand-600 hover:underline no-print">
                                        <?= e($r['invoice_code']) ?>
                                    </a>
                                    <span class="print-title">
                                        <?= e($r['invoice_code']) ?>
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    <?= e($r['customer_name']) ?>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    <?= e(tanggal($r['entry_date'])) ?>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    <?= e(status_label($r['current_status'])) ?>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    <?= e(payment_label(
                                        $r['payment_status'] ?? 'belum_dibayar'
                                    )) ?>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right font-semibold">
                                    <?= (int) $r['is_confirmed']
                                        ? e(rupiah($r['total_amount']))
                                        : 'Belum final' ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="border-t border-slate-100 p-5 text-right">
            <p class="text-sm text-slate-500">
                Total pendapatan dari transaksi lunas
            </p>

            <p class="mt-1 font-display text-xl font-extrabold text-emerald-600">
                <?= e(rupiah($summary['total_revenue'])) ?>
            </p>
        </div>

    </section>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
