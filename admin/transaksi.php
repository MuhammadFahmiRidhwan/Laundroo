<?php
// Daftar transaksi + semua endpoint AJAX transaksi: transaksi.php/data, transaksi.php/5/status, dst.
// Halaman lain: transaksi_baru.php (form) dan transaksi_detail.php?id=5 (detail).

require __DIR__ . '/../includes/functions.php';
wajib_admin();   // halaman ini hanya untuk admin yang sudah login

// ---------- fungsi khusus halaman ini ----------

const TRANSAKSI_PER_HALAMAN = 10;

const TRANSAKSI_MAKS_QTY = 1000;

/** $f: q, status, payment, source, from, to (Y-m-d), customer_id. Mengembalikan [rows, total] */
function transaksi_halaman(array $f, int $page): array
{
    $where = [];
    $params = [];
    if (($f['q'] ?? '') !== '') {
        $where[] = '(t.invoice_code LIKE ? OR c.name LIKE ? OR c.phone LIKE ?)';
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        array_push($params, $like, $like, $like);
    }
    if (!empty($f['status'])) {
        $where[] = 't.current_status = ?';
        $params[] = $f['status'];
    }
    if (!empty($f['payment'])) {
        $where[] = 'p.status = ?';
        $params[] = $f['payment'];
    }
    if (!empty($f['source'])) {
        $where[] = 't.source = ?';
        $params[] = $f['source'];
    }
    if (!empty($f['customer_id'])) {
        $where[] = 't.customer_id = ?';
        $params[] = (int) $f['customer_id'];
    }
    if (!empty($f['from'])) {
        $where[] = 't.entry_date >= ?';
        $params[] = $f['from'] . ' 00:00:00';
    }
    if (!empty($f['to'])) {
        $where[] = 't.entry_date < ?';
        $params[] = date('Y-m-d', strtotime($f['to'] . ' +1 day')) . ' 00:00:00';
    }
    $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $from = ' FROM transactions t JOIN customers c ON c.id = t.customer_id LEFT JOIN payments p ON p.transaction_id = t.id';

    $total = (int) db_one("SELECT COUNT(*) AS n$from$w", $params)['n'];
    $offset = max(0, ($page - 1) * TRANSAKSI_PER_HALAMAN);
    $rows = db_all(
        "SELECT t.id, t.invoice_code, t.source, t.is_confirmed, t.entry_date, t.estimated_done, t.total_amount, t.current_status,
                c.name AS customer_name, c.phone AS customer_phone, p.status AS payment_status, p.method AS payment_method
         $from$w ORDER BY t.entry_date DESC, t.id DESC LIMIT " . TRANSAKSI_PER_HALAMAN . " OFFSET $offset",
        $params
    );
    return [$rows, $total];
}

/** Bentuk satu baris daftar transaksi untuk JSON (dipakai admin/transactions.js) */
function transaksi_format(array $r): array
{
    $confirmed = (int) $r['is_confirmed'];
    $payStatus = $r['payment_status'] ?? 'belum_dibayar';
    return [
        'id' => (int) $r['id'],
        'invoice_code' => $r['invoice_code'],
        'customer_name' => $r['customer_name'],
        'customer_phone' => $r['customer_phone'],
        'source' => $r['source'],
        'source_label' => TRANSACTION_SOURCES[$r['source']] ?? $r['source'],
        'is_confirmed' => (bool) $confirmed,
        'entry_label' => tanggal($r['entry_date'], true),
        'estimated_label' => tanggal($r['estimated_done']),
        'total' => (float) $r['total_amount'],
        'total_label' => $confirmed ? rupiah($r['total_amount']) : 'Menunggu konfirmasi',
        'status' => $r['current_status'],
        'status_label' => status_label($r['current_status']),
        'status_badge' => status_badge($r['current_status']),
        'next_status' => $confirmed ? status_next($r['current_status']) : null,
        'payment_status' => $payStatus,
        'payment_label' => payment_label($payStatus),
        'payment_badge' => payment_badge($payStatus),
        'payment_method' => $r['payment_method'] ? (PAYMENT_METHODS[$r['payment_method']] ?? $r['payment_method']) : null,
        'url' => transaksi_url((int) $r['id']),
    ];
}


/** "2026-12-09" valid -> dikembalikan; selain itu string kosong */
function tanggal_atau_kosong($v): string
{
    return (is_string($v) && $v !== '' && tanggal_valid($v)) ? $v : '';
}

/** Rapikan bentuk item dari klien. Angka & harga final tetap dihitung ulang di server. */
function transaksi_baca_item($raw, array &$errors): array
{
    if (!is_array($raw) || !$raw) { $errors['items'] = 'Pilih minimal satu layanan'; return []; }
    $out = [];
    foreach ($raw as $it) {
        $q = is_array($it) ? str_replace(',', '.', teks($it['quantity'] ?? '')) : '';
        if (!is_array($it) || (int) ($it['service_id'] ?? 0) <= 0 || !is_numeric($q) || (float) $q <= 0) {
            $errors['items'] = 'Layanan dan jumlah wajib diisi dengan benar';
            return [];
        }
        $out[] = ['service_id' => (int) $it['service_id'], 'quantity' => (float) $q];
    }
    return $out;
}

/**
 * Normalisasi item, ambil harga dari DB, hitung subtotal & total.
 * Berhasil: hasil_ok('', ['lines' => ..., 'total' => ..., 'max_hours' => ...]); gagal: hasil_gagal(pesan, 422).
 */
function transaksi_susun_baris(array $items): array
{
    $qty = [];
    foreach ($items as $it) {
        $sid = (int) ($it['service_id'] ?? 0);
        $q = (float) ($it['quantity'] ?? 0);
        if ($sid <= 0 || $q <= 0) return hasil_gagal('Layanan dan jumlah wajib diisi dengan benar');
        $qty[$sid] = ($qty[$sid] ?? 0) + $q;   // layanan sama digabung
    }
    if (!$qty) return hasil_gagal('Pilih minimal satu layanan');
    if (count($qty) > TRANSAKSI_MAKS_BARIS) return hasil_gagal('Maksimal ' . TRANSAKSI_MAKS_BARIS . ' jenis layanan per transaksi');

    $ids = array_keys($qty);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $services = [];
    foreach (db_all("SELECT * FROM services WHERE id IN ($in)", $ids) as $s) $services[(int) $s['id']] = $s;

    $lines = [];
    $total = 0.0;
    $maxHours = 0;
    foreach ($qty as $sid => $q) {
        $s = $services[$sid] ?? null;
        if (!$s || !(int) $s['is_active']) return hasil_gagal('Ada layanan yang sudah tidak tersedia, muat ulang halaman');
        if ($s['unit'] === 'pcs') {
            if (fmod($q, 1.0) !== 0.0) return hasil_gagal("Jumlah {$s['name']} harus bilangan bulat");
            $min = 1;
        } else {
            $q = round($q, 2);
            $min = 0.1;
        }
        if ($q < $min) return hasil_gagal("Jumlah {$s['name']} minimal $min {$s['unit']}");
        if ($q > TRANSAKSI_MAKS_QTY) return hasil_gagal("Jumlah {$s['name']} maksimal " . TRANSAKSI_MAKS_QTY . " {$s['unit']}");

        $price = (float) $s['price'];
        $sub = round($price * $q, 2);
        $total += $sub;
        $maxHours = max($maxHours, (int) $s['estimated_hours']);
        $lines[] = ['service_id' => $sid, 'quantity' => $q, 'price' => $price, 'subtotal' => $sub];
    }
    return hasil_ok('', ['lines' => $lines, 'total' => round($total, 2), 'max_hours' => $maxHours]);
}

/**
 * Buat transaksi kasir. $customer: id pelanggan, atau array [name, phone, address] untuk walk-in baru.
 * $items: [['service_id' => int, 'quantity' => float], ...]. Harga & total dihitung di sini dari DB.
 * Header + detail + pembayaran + riwayat status disimpan dalam satu transaksi database.
 */
function transaksi_buat($customer, array $items, ?string $notes, int $userId): array
{
    $b = transaksi_susun_baris($items);
    if (!$b['ok']) return gagal_field('items', $b['message']);

    $now = date('Y-m-d H:i:s');
    $done = date('Y-m-d H:i:s', strtotime("+{$b['max_hours']} hours"));

    db_begin();
    try {
        $customerId = is_array($customer)
            ? pelanggan_tambah($customer['name'], $customer['phone'], $customer['address'])
            : (int) $customer;

        [$id, $invoice] = transaksi_simpan_header($customerId, $userId, $now, $done, $b['total'], $notes);

        foreach ($b['lines'] as $l) {
            db_execute(
                'INSERT INTO transaction_details (transaction_id, service_id, quantity, price_at_order, subtotal) VALUES (?, ?, ?, ?, ?)',
                [$id, $l['service_id'], $l['quantity'], $l['price'], $l['subtotal']]
            );
        }
        db_execute("INSERT INTO payments (transaction_id, amount, status) VALUES (?, ?, 'belum_dibayar')", [$id, $b['total']]);
        transaksi_catat_riwayat($id, 'diterima', 'Pesanan diterima', $userId, $now);
        db_commit();
    } catch (Throwable $e) {
        db_rollback();
        error_log('Buat transaksi gagal: ' . $e->getMessage());
        return hasil_gagal('Transaksi gagal disimpan, coba lagi', 500);
    }
    return hasil_ok('', ['id' => $id, 'invoice_code' => $invoice, 'total' => $b['total']]);
}

/**
 * Admin mengisi berat/jumlah pesanan online yang sudah tiba. $items: [['service_id','quantity'], ...]
 * harus mencakup semua layanan yang dipilih pelanggan. Harga diambil ulang dari tabel services.
 * Hasil: total dihitung, estimasi selesai diisi, pembayaran disesuaikan, pesanan menjadi is_confirmed=1.
 */
function transaksi_konfirmasi(int $id, array $items, int $userId): array
{
    db_begin();
    try {
        $t = db_one('SELECT id, is_confirmed FROM transactions WHERE id = ? FOR UPDATE', [$id]);
        if (!$t) { db_rollback(); return hasil_gagal('Transaksi tidak ditemukan', 409); }
        if ((int) $t['is_confirmed']) { db_rollback(); return hasil_gagal('Pesanan ini sudah dikonfirmasi', 409); }

        $existing = array_map('intval', array_column(
            db_all('SELECT service_id FROM transaction_details WHERE transaction_id = ?', [$id]), 'service_id'
        ));
        $given = array_map(fn($i) => (int) ($i['service_id'] ?? 0), $items);
        sort($existing);
        sort($given);
        if ($existing !== $given) {
            db_rollback();
            return gagal_field('items', 'Isi berat/jumlah untuk semua layanan dalam pesanan');
        }

        $b = transaksi_susun_baris($items);
        if (!$b['ok']) { db_rollback(); return gagal_field('items', $b['message']); }

        foreach ($b['lines'] as $l) {
            db_execute(
                'UPDATE transaction_details SET quantity = ?, price_at_order = ?, subtotal = ? WHERE transaction_id = ? AND service_id = ?',
                [$l['quantity'], $l['price'], $l['subtotal'], $id, $l['service_id']]
            );
        }
        $now = date('Y-m-d H:i:s');
        db_execute(
            'UPDATE transactions SET is_confirmed = 1, total_amount = ?, estimated_done = ? WHERE id = ?',
            [$b['total'], date('Y-m-d H:i:s', strtotime("+{$b['max_hours']} hours")), $id]
        );
        db_execute('UPDATE payments SET amount = ? WHERE transaction_id = ?', [$b['total'], $id]);
        transaksi_catat_riwayat($id, 'diterima', 'Cucian diterima dan ditimbang, total ' . rupiah($b['total']), $userId, $now);
        db_commit();
        return hasil_ok('Pesanan dikonfirmasi, total ' . rupiah($b['total']), ['redirect' => transaksi_url($id)]);
    } catch (Throwable $e) {
        db_rollback();
        error_log('Konfirmasi pesanan gagal: ' . $e->getMessage());
        return hasil_gagal('Konfirmasi gagal disimpan, coba lagi', 500);
    }
}

/** Maju satu langkah. $to harus tepat status berikutnya. */
function transaksi_maju_status(int $id, string $to, ?string $note, int $userId): array
{
    db_begin();
    try {
        $t = db_one('SELECT id, current_status, is_confirmed FROM transactions WHERE id = ? FOR UPDATE', [$id]);
        if (!$t) { db_rollback(); return hasil_gagal('Transaksi tidak ditemukan', 409); }
        if (!(int) $t['is_confirmed']) {
            db_rollback();
            return hasil_gagal('Pesanan online belum dikonfirmasi. Isi berat/jumlah terlebih dahulu.', 409);
        }
        $next = status_next($t['current_status']);
        if ($next === null) { db_rollback(); return hasil_gagal('Transaksi sudah selesai, status tidak bisa diubah lagi', 409); }
        if ($to !== $next) { db_rollback(); return hasil_gagal('Status harus berurutan. Berikutnya: ' . status_label($next), 409); }

        db_execute('UPDATE transactions SET current_status = ? WHERE id = ?', [$next, $id]);
        transaksi_catat_riwayat($id, $next, $note, $userId, date('Y-m-d H:i:s'));
        db_commit();
    } catch (Throwable $e) {
        db_rollback();
        error_log('Ubah status gagal: ' . $e->getMessage());
        return hasil_gagal('Status gagal diperbarui, coba lagi', 500);
    }
    return hasil_ok('Status diubah menjadi ' . status_label($next), [
        'data' => ['status' => $next, 'status_label' => status_label($next), 'next' => status_next($next)],
    ]);
}

/** Catat pembayaran lunas. Nominal selalu = total transaksi (dari server). */
function transaksi_bayar(int $id, string $method, int $userId): array
{
    if (!isset(PAYMENT_METHODS[$method])) return gagal_field('method', 'Metode pembayaran tidak valid');

    db_begin();
    try {
        $t = db_one('SELECT id, total_amount, is_confirmed FROM transactions WHERE id = ? FOR UPDATE', [$id]);
        if (!$t) { db_rollback(); return hasil_gagal('Transaksi tidak ditemukan', 409); }
        if (!(int) $t['is_confirmed'] || (float) $t['total_amount'] <= 0) {
            db_rollback();
            return hasil_gagal('Total belum final. Konfirmasi pesanan online terlebih dahulu.', 409);
        }
        $p = db_one('SELECT status FROM payments WHERE transaction_id = ? FOR UPDATE', [$id]);
        if (!$p) { db_rollback(); return hasil_gagal('Data pembayaran tidak ditemukan', 409); }
        if ($p['status'] === 'lunas') { db_rollback(); return hasil_gagal('Pembayaran sudah lunas', 409); }

        db_execute(
            "UPDATE payments SET method = ?, amount = ?, status = 'lunas', paid_at = ?, recorded_by = ? WHERE transaction_id = ?",
            [$method, (float) $t['total_amount'], date('Y-m-d H:i:s'), $userId, $id]
        );
        db_commit();
    } catch (Throwable $e) {
        db_rollback();
        error_log('Catat pembayaran gagal: ' . $e->getMessage());
        return hasil_gagal('Pembayaran gagal dicatat, coba lagi', 500);
    }
    return hasil_ok('Pembayaran ' . rupiah($t['total_amount']) . ' dicatat lunas');
}


/** POST JSON: { customer_id | new_customer:{name,phone,address}, items:[{service_id,quantity}], notes } */
function aksi_transaksi_buat(array $d, int $userId): array
{
    $errors = [];
    $customer = null;
    $cid = (int) ($d['customer_id'] ?? 0);
    if ($cid > 0) {
        if (pelanggan_cari_id($cid)) $customer = $cid;
        else $errors['customer_id'] = 'Pelanggan tidak ditemukan';
    } elseif (is_array($d['new_customer'] ?? null)) {
        [$ce, $customer] = pelanggan_validasi($d['new_customer']);
        foreach ($ce as $k => $msg) $errors['customer_' . $k] = $msg;
    } else {
        $errors['customer_id'] = 'Pilih pelanggan atau isi data pelanggan baru';
    }

    $items = transaksi_baca_item($d['items'] ?? null, $errors);

    $notes = teks($d['notes'] ?? '');
    if (mb_strlen($notes) > 500) $errors['notes'] = 'Catatan maksimal 500 karakter';
    if ($errors) return gagal_validasi($errors);

    $r = transaksi_buat($customer, $items, $notes === '' ? null : $notes, $userId);
    if (!$r['ok']) return $r;

    $data = ['id' => $r['id'], 'invoice_code' => $r['invoice_code'], 'total' => $r['total']];
    return hasil_ok('Transaksi ' . $r['invoice_code'] . ' berhasil dibuat',
        ['data' => $data + ['redirect' => transaksi_url((int) $r['id'])]], 201);
}

/** POST JSON/form: qty_<service_id> = berat/jumlah untuk tiap layanan pesanan online */
function aksi_transaksi_konfirmasi(int $id, array $d, int $userId): array
{
    $items = [];
    $errors = [];
    foreach ($d as $key => $val) {
        if (!preg_match('/^qty_(\d+)$/', (string) $key, $m)) continue;
        $q = str_replace(',', '.', teks($val));
        if (!is_numeric($q) || (float) $q <= 0) {
            $errors[(string) $key] = 'Isi dengan angka lebih dari 0';
            continue;
        }
        $items[] = ['service_id' => (int) $m[1], 'quantity' => (float) $q];
    }
    if ($errors) return gagal_validasi($errors);
    return transaksi_konfirmasi($id, $items, $userId);
}

/** POST JSON: { status, note } */
function aksi_transaksi_status(int $id, array $d, int $userId): array
{
    $to = teks($d['status'] ?? '');
    $note = teks($d['note'] ?? '');
    if (!status_valid($to)) return gagal_field('status', 'Status tidak valid');
    if (mb_strlen($note) > 255) return gagal_field('note', 'Catatan maksimal 255 karakter');
    return transaksi_maju_status($id, $to, $note === '' ? null : $note, $userId);
}

// ---------- proses ----------

$aksi = aksi_url();   // "" | "data" | "5/status" | "5/confirm" | "5/payment"
$method = $_SERVER['REQUEST_METHOD'];

if ($aksi === 'data' && $method === 'GET') {   // ?q=&status=&payment=&source=&from=&to=&page=
    $f = [
        'q' => mb_substr(teks($_GET['q'] ?? ''), 0, 100),
        'status' => status_valid($_GET['status'] ?? null) ? $_GET['status'] : '',
        'payment' => isset(PAYMENT_LABELS[teks($_GET['payment'] ?? '')]) ? $_GET['payment'] : '',
        'source' => isset(TRANSACTION_SOURCES[teks($_GET['source'] ?? '')]) ? $_GET['source'] : '',
        'from' => tanggal_atau_kosong($_GET['from'] ?? ''),
        'to' => tanggal_atau_kosong($_GET['to'] ?? ''),
    ];
    if ($f['from'] && $f['to'] && $f['from'] > $f['to']) {
        kirim_json(['ok' => false, 'message' => 'Tanggal awal tidak boleh melewati tanggal akhir'], 422);
    }

    $page = max(1, (int) ($_GET['page'] ?? 1));
    [$rows, $total] = transaksi_halaman($f, $page);
    $pages = max(1, (int) ceil($total / TRANSAKSI_PER_HALAMAN));
    if ($page > $pages) { $page = $pages; [$rows, $total] = transaksi_halaman($f, $page); }

    kirim_json([
        'ok' => true,
        'data' => array_map('transaksi_format', $rows),
        'summary' => transaksi_ringkasan(),
        'meta' => ['page' => $page, 'per_page' => TRANSAKSI_PER_HALAMAN, 'total' => $total, 'pages' => $pages],
    ]);
}
if ($aksi === '' && $method === 'POST') {   // simpan transaksi baru (dari transaksi_baru.php)
    csrf_verify();
    kirim_hasil(aksi_transaksi_buat(ambil_input(), (int) user_login()['id']));
}
if ($method === 'POST' && preg_match('#^(\d+)/(status|confirm|payment)$#', $aksi, $m)) {
    csrf_verify();
    $t = transaksi_cari_id((int) $m[1]);
    if (!$t) kirim_json(['ok' => false, 'message' => 'Transaksi tidak ditemukan'], 404);
    $id = (int) $t['id'];
    $adminId = (int) user_login()['id'];

    if ($m[2] === 'status') {          // { status, note }
        kirim_hasil(aksi_transaksi_status($id, ambil_input(), $adminId));
    }
    if ($m[2] === 'confirm') {         // qty_<service_id>
        kirim_hasil(aksi_transaksi_konfirmasi($id, ambil_input(), $adminId));
    }
    $hasil = transaksi_bayar($id, teks(ambil_input()['method'] ?? ''), $adminId);   // { method: tunai|transfer|qris }
    if ($hasil['ok']) $hasil['message'] = 'Pembayaran ' . rupiah($t['total_amount']) . ' dicatat lunas';
    kirim_hasil($hasil);
}
if ($aksi !== '') kirim_json(['ok' => false, 'message' => 'Alamat tidak ditemukan'], 404);

// ---------- tampilan ----------

$title = 'Transaksi';
$subtitle = 'Semua pesanan laundry, status pengerjaan, dan pembayaran.';
$summary = transaksi_ringkasan();
$scripts = ['admin'];
$layout = 'admin';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<section data-page="transactions" data-base="<?= url('/admin/transaksi.php') ?>" class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div><p class="text-sm text-slate-500">Kelola pesanan, progres pengerjaan, dan pembayaran.</p></div>
    <a href="<?= url('/admin/transaksi_baru.php') ?>" class="btn-primary"><i data-lucide="plus" class="size-4"></i> Buat transaksi</a>
  </div>
  <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <article class="panel p-4"><p class="text-xs font-semibold text-slate-500">Total transaksi</p><p class="mt-2 font-display text-2xl font-bold" data-summary="total"><?= (int)$summary['total'] ?></p></article>
    <article class="panel p-4"><p class="text-xs font-semibold text-slate-500">Belum dibayar</p><p class="mt-2 font-display text-2xl font-bold text-red-600" data-summary="unpaid"><?= (int)$summary['unpaid'] ?></p></article>
    <article class="panel p-4"><p class="text-xs font-semibold text-slate-500">Dalam proses</p><p class="mt-2 font-display text-2xl font-bold" data-summary="process">—</p></article>
    <article class="panel p-4"><p class="text-xs font-semibold text-slate-500">Siap diambil</p><p class="mt-2 font-display text-2xl font-bold text-amber-600" data-summary="ready"> <?= (int)($summary['by_status']['siap_diambil'] ?? 0) ?></p></article>
  </div>
  <div class="panel p-4 sm:p-5">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
      <input id="tr-q" class="input lg:col-span-2" placeholder="Cari invoice, nama, atau telepon...">
      <select id="tr-status" class="input"><option value="">Semua status</option><?php foreach (STATUS_LABELS as $k=>$v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select>
      <select id="tr-payment" class="input"><option value="">Semua pembayaran</option><?php foreach (PAYMENT_LABELS as $k=>$v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select>
      <select id="tr-source" class="input"><option value="">Semua sumber</option><?php foreach (TRANSACTION_SOURCES as $k=>$v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select>
      <input id="tr-from" type="date" class="input" aria-label="Dari tanggal"><input id="tr-to" type="date" class="input" aria-label="Sampai tanggal">
    </div>
  </div>
  <div id="tr-list"><div class="panel p-8 text-center text-sm text-slate-500">Memuat transaksi...</div></div>
  <div id="tr-pager" class="flex flex-wrap items-center justify-between gap-3"></div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
