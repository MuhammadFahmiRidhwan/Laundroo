<?php
// Pelanggan (admin): tampil, tambah, ubah, hapus. Halaman ini juga endpoint AJAX-nya: pelanggan.php/data, pelanggan.php/5/update, dst.

require __DIR__ . '/../includes/functions.php';
wajib_admin();   // halaman ini hanya untuk admin yang sudah login

// ---------- fungsi khusus halaman ini ----------

const PELANGGAN_PER_HALAMAN = 10;

/** Daftar pelanggan per halaman. Mengembalikan [rows, total] */
function pelanggan_halaman(string $q, int $page): array
{
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = '(c.name LIKE ? OR c.phone LIKE ?)';
        $like = '%' . addcslashes($q, '%_\\') . '%';
        array_push($params, $like, $like);
    }
    $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $total = (int) db_one("SELECT COUNT(*) AS n FROM customers c$w", $params)['n'];
    $offset = max(0, ($page - 1) * PELANGGAN_PER_HALAMAN);
    $rows = db_all(
        "SELECT c.*,
                (SELECT COUNT(*) FROM transactions t WHERE t.customer_id = c.id) AS transaction_count
         FROM customers c$w
         ORDER BY c.created_at DESC, c.id DESC LIMIT " . PELANGGAN_PER_HALAMAN . " OFFSET $offset",
        $params
    );
    return [$rows, $total];
}

function pelanggan_ubah(int $id, array $d): void
{
    db_execute('UPDATE customers SET name = ?, phone = ?, address = ? WHERE id = ?', [$d['name'], $d['phone'], $d['address'], $id]);
}

function pelanggan_hapus(int $id): void
{
    db_execute('DELETE FROM customers WHERE id = ?', [$id]);
}

/** Bentuk satu pelanggan untuk JSON (dipakai admin/customers.js) */
function pelanggan_format(array $c): array
{
    return [
        'id' => (int) $c['id'],
        'name' => $c['name'],
        'phone' => $c['phone'],
        'address' => $c['address'],
        'transaction_count' => (int) $c['transaction_count'],
        'created_label' => tanggal($c['created_at']),
    ];
}


function aksi_pelanggan_tambah(array $d): array
{
    [$errors, $c] = pelanggan_validasi($d);
    if ($errors) return hasil_gagal('Periksa kembali isian Anda', 422, ['errors' => $errors]);
    pelanggan_tambah($c['name'], $c['phone'], $c['address']);
    return hasil_ok('Pelanggan berhasil ditambahkan', [], 201);
}

function aksi_pelanggan_ubah(int $id, array $d): array
{
    $cust = pelanggan_cari_id($id);
    if (!$cust) return hasil_gagal('Pelanggan tidak ditemukan', 404);
    [$errors, $c] = pelanggan_validasi($d);
    if ($errors) return hasil_gagal('Periksa kembali isian Anda', 422, ['errors' => $errors]);
    try {
        pelanggan_ubah((int) $cust['id'], $c);
    } catch (Throwable $e) {
        error_log('Ubah pelanggan gagal: ' . $e->getMessage());
        return hasil_gagal('Data gagal disimpan, coba lagi', 500);
    }
    return hasil_ok('Data pelanggan diperbarui');
}

function aksi_pelanggan_hapus(int $id): array
{
    $cust = pelanggan_cari_id($id);
    if (!$cust) return hasil_gagal('Pelanggan tidak ditemukan', 404);
    if ((int) $cust['transaction_count'] > 0) {
        return hasil_gagal("Tidak bisa dihapus: pelanggan ini punya {$cust['transaction_count']} transaksi", 409);
    }
    try {
        pelanggan_hapus((int) $cust['id']);
    } catch (mysqli_sql_exception $e) {
        // jaring pengaman bila ada relasi lain (FK RESTRICT)
        return hasil_gagal('Tidak bisa dihapus: data pelanggan masih terhubung dengan data lain', 409);
    }
    return hasil_ok('Pelanggan dihapus');
}

// ---------- proses ----------

$aksi = aksi_url();   // "" | "data" | "5/update" | "5/delete"
$method = $_SERVER['REQUEST_METHOD'];

if ($aksi === 'data' && $method === 'GET') {   // ?q=&page=
    $q = teks($_GET['q'] ?? '');
    $page = max(1, (int) ($_GET['page'] ?? 1));
    [$rows, $total] = pelanggan_halaman($q, $page);
    $pages = max(1, (int) ceil($total / PELANGGAN_PER_HALAMAN));
    if ($page > $pages) { $page = $pages; [$rows, $total] = pelanggan_halaman($q, $page); }

    kirim_json([
        'ok' => true,
        'data' => array_map('pelanggan_format', $rows),
        'meta' => ['page' => $page, 'per_page' => PELANGGAN_PER_HALAMAN, 'total' => $total, 'pages' => $pages],
    ]);
}
if ($aksi === '' && $method === 'POST') {   // tambah
    csrf_verify();
    kirim_hasil(aksi_pelanggan_tambah(ambil_input()));
}
if ($method === 'POST' && preg_match('#^(\d+)/(update|delete)$#', $aksi, $m)) {
    csrf_verify();
    $id = (int) $m[1];
    kirim_hasil($m[2] === 'update' ? aksi_pelanggan_ubah($id, ambil_input()) : aksi_pelanggan_hapus($id));
}
if ($aksi !== '') kirim_json(['ok' => false, 'message' => 'Alamat tidak ditemukan'], 404);

// ---------- tampilan ----------

$title = 'Pelanggan';
$subtitle = 'Data pelanggan dari kasir maupun dari form pesan online.';
$scripts = ['admin'];
$layout = 'admin';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<div data-page="customers" data-base="<?= url('/admin/pelanggan.php') ?>" class="space-y-5">
  <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
    <div class="relative flex-1">
      <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400"></i>
      <input id="q" type="search" class="input pl-10" placeholder="Cari nama atau nomor HP" aria-label="Cari pelanggan" maxlength="100">
    </div>
    <button type="button" id="btn-add" class="btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah pelanggan</button>
  </div>

  <div id="list" aria-live="polite"></div>
  <div id="pager" class="flex flex-col items-center justify-between gap-3 sm:flex-row"></div>
</div>

<template id="customer-form">
  <form class="space-y-4" novalidate>
    <div>
      <label class="label" for="f-name">Nama lengkap</label>
      <input class="input" id="f-name" name="name" required minlength="3" maxlength="100" autocomplete="off" placeholder="Nama pelanggan">
      <p data-error-for="name" class="mt-1 hidden text-xs text-red-500"></p>
    </div>
    <div>
      <label class="label" for="f-phone">No. HP / WhatsApp</label>
      <input class="input" id="f-phone" name="phone" type="tel" inputmode="tel" required minlength="8" maxlength="20" autocomplete="off" placeholder="081234567890">
      <p data-error-for="phone" class="mt-1 hidden text-xs text-red-500"></p>
    </div>
    <div>
      <label class="label" for="f-address">Alamat <span class="font-normal text-slate-400">(opsional)</span></label>
      <textarea class="input" id="f-address" name="address" rows="3" maxlength="255" placeholder="Alamat untuk antar-jemput"></textarea>
      <p data-error-for="address" class="mt-1 hidden text-xs text-red-500"></p>
    </div>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" data-cancel class="btn-ghost">Batal</button>
      <button type="submit" class="btn-primary">Simpan</button>
    </div>
  </form>
</template>

<?php require __DIR__ . '/../includes/footer.php'; ?>
