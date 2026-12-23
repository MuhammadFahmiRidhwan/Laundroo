<?php
// Layanan (admin): tampil, tambah, ubah, nonaktifkan, aktifkan. Halaman ini juga endpoint AJAX-nya: layanan.php/data, layanan.php/5/update, dst.

require __DIR__ . '/../includes/functions.php';
wajib_admin();   // halaman ini hanya untuk admin yang sudah login

// ---------- fungsi khusus halaman ini ----------

/** Untuk admin. $status: aktif | nonaktif | semua */
function layanan_cari(string $q = '', string $status = 'aktif'): array
{
    $where = [];
    $params = [];
    if ($status === 'aktif') $where[] = 'is_active = 1';
    if ($status === 'nonaktif') $where[] = 'is_active = 0';
    if ($q !== '') {
        $where[] = '(name LIKE ? OR description LIKE ?)';
        $like = '%' . addcslashes($q, '%_\\') . '%';
        array_push($params, $like, $like);
    }
    $sql = 'SELECT * FROM services' . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY is_active DESC, unit ASC, price ASC';
    return db_all($sql, $params);
}

function layanan_cari_id(int $id): ?array
{
    return db_one('SELECT * FROM services WHERE id = ?', [$id]);
}

function layanan_nama_dipakai(string $name, int $exceptId = 0): bool
{
    return (bool) db_one('SELECT id FROM services WHERE LOWER(name) = LOWER(?) AND id <> ?', [$name, $exceptId]);
}

function layanan_tambah(array $d): int
{
    db_execute(
        'INSERT INTO services (name, description, price, unit, estimated_hours, is_active) VALUES (?, ?, ?, ?, ?, 1)',
        [$d['name'], $d['description'], (float) $d['price'], $d['unit'], (int) $d['estimated_hours']]
    );
    return db_insert_id();
}

function layanan_ubah(int $id, array $d): void
{
    db_execute(
        'UPDATE services SET name = ?, description = ?, price = ?, unit = ?, estimated_hours = ? WHERE id = ?',
        [$d['name'], $d['description'], (float) $d['price'], $d['unit'], (int) $d['estimated_hours'], $id]
    );
}

/** Hapus = soft delete (is_active = 0). Riwayat transaksi tetap utuh. */
function layanan_set_aktif(int $id, bool $aktif): void
{
    db_execute('UPDATE services SET is_active = ? WHERE id = ?', [$aktif ? 1 : 0, $id]);
}

/** Validasi + bersihkan input layanan. Mengembalikan [errors, data bersih] */
function layanan_validasi(array $d, int $exceptId = 0): array
{
    $errors = validate($d, [
        'name' => 'required|min:3|max:100',
        'description' => 'max:255',
        'price' => 'required|numeric',
        'estimated_hours' => 'required|numeric',
    ], ['name' => 'Nama layanan', 'description' => 'Deskripsi', 'price' => 'Harga', 'estimated_hours' => 'Estimasi']);

    $name = teks($d['name'] ?? '');
    $price = (float) ($d['price'] ?? 0);
    $hours = teks($d['estimated_hours'] ?? '');
    $unit = teks($d['unit'] ?? '');

    if (!in_array($unit, ['kg', 'pcs'], true)) $errors['unit'] = 'Satuan tidak valid';
    if (!isset($errors['price']) && ($price <= 0 || $price > 99999999)) $errors['price'] = 'Harga harus antara Rp 1 dan Rp 99.999.999';
    if (!isset($errors['estimated_hours']) && (!ctype_digit($hours) || (int) $hours < 1 || (int) $hours > 720)) {
        $errors['estimated_hours'] = 'Estimasi harus bilangan bulat 1 sampai 720 jam';
    }
    if (!isset($errors['name']) && layanan_nama_dipakai($name, $exceptId)) $errors['name'] = 'Nama layanan sudah dipakai';

    $desc = teks($d['description'] ?? '');
    return [$errors, [
        'name' => $name,
        'description' => $desc === '' ? null : $desc,
        'price' => round($price, 2),
        'unit' => $unit,
        'estimated_hours' => (int) $hours,
    ]];
}

/** Bentuk satu layanan untuk JSON (dipakai admin/services.js) */
function layanan_format(array $s): array
{
    return [
        'id' => (int) $s['id'],
        'name' => $s['name'],
        'description' => $s['description'],
        'price' => (float) $s['price'],
        'price_label' => rupiah($s['price']),
        'unit' => $s['unit'],
        'estimated_hours' => (int) $s['estimated_hours'],
        'duration_label' => durasi((int) $s['estimated_hours']),
        'is_active' => (bool) $s['is_active'],
    ];
}


function aksi_layanan_tambah(array $d): array
{
    [$errors, $clean] = layanan_validasi($d);
    if ($errors) return hasil_gagal('Periksa kembali isian Anda', 422, ['errors' => $errors]);
    layanan_tambah($clean);
    return hasil_ok('Layanan berhasil ditambahkan', [], 201);
}

function aksi_layanan_ubah(int $id, array $d): array
{
    $s = layanan_cari_id($id);
    if (!$s) return hasil_gagal('Layanan tidak ditemukan', 404);
    [$errors, $clean] = layanan_validasi($d, (int) $s['id']);
    if ($errors) return hasil_gagal('Periksa kembali isian Anda', 422, ['errors' => $errors]);
    layanan_ubah((int) $s['id'], $clean);
    return hasil_ok('Layanan berhasil diperbarui');
}

function aksi_layanan_nonaktif(int $id): array
{
    $s = layanan_cari_id($id);
    if (!$s) return hasil_gagal('Layanan tidak ditemukan', 404);
    layanan_set_aktif((int) $s['id'], false);
    return hasil_ok('Layanan dihapus dari daftar aktif');
}

function aksi_layanan_aktifkan(int $id): array
{
    $s = layanan_cari_id($id);
    if (!$s) return hasil_gagal('Layanan tidak ditemukan', 404);
    layanan_set_aktif((int) $s['id'], true);
    return hasil_ok('Layanan diaktifkan kembali');
}

// ---------- proses ----------

$aksi = aksi_url();   // "" | "data" | "5/update" | "5/delete" | "5/restore"
$method = $_SERVER['REQUEST_METHOD'];

if ($aksi === 'data' && $method === 'GET') {   // daftar layanan (cari + filter status)
    $q = teks($_GET['q'] ?? '');
    $status = in_array($_GET['status'] ?? '', ['aktif', 'nonaktif', 'semua'], true) ? $_GET['status'] : 'aktif';
    kirim_json([
        'ok' => true,
        'data' => array_map('layanan_format', layanan_cari($q, $status)),
        'counts' => layanan_hitung(),
    ]);
}
if ($aksi === '' && $method === 'POST') {   // tambah
    csrf_verify();
    kirim_hasil(aksi_layanan_tambah(ambil_input()));
}
if ($method === 'POST' && preg_match('#^(\d+)/(update|delete|restore)$#', $aksi, $m)) {
    csrf_verify();
    $id = (int) $m[1];
    kirim_hasil(match ($m[2]) {
        'update' => aksi_layanan_ubah($id, ambil_input()),
        'delete' => aksi_layanan_nonaktif($id),
        'restore' => aksi_layanan_aktifkan($id),
    });
}
if ($aksi !== '') kirim_json(['ok' => false, 'message' => 'Alamat tidak ditemukan'], 404);

// ---------- tampilan ----------

$title = 'Layanan';
$subtitle = 'Atur jenis layanan, harga, dan estimasi pengerjaan.';
$scripts = ['admin'];
$counts = layanan_hitung();
$layout = 'admin';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<div data-page="services" data-base="<?= url('/admin/layanan.php') ?>" class="space-y-5">
  <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
    <div class="relative flex-1">
      <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400"></i>
      <input id="q" type="search" class="input pl-10" placeholder="Cari nama atau deskripsi layanan" aria-label="Cari layanan" maxlength="100">
    </div>
    <div id="status-tabs" role="tablist" aria-label="Filter status" class="flex rounded-xl border border-slate-200 bg-white p-1 text-sm font-semibold">
      <button type="button" role="tab" data-status="aktif" class="flex-1 rounded-lg px-4 py-1.5 lg:flex-none">Aktif <span data-count="aktif" class="ml-1 text-xs opacity-70"><?= (int) $counts['aktif'] ?></span></button>
      <button type="button" role="tab" data-status="nonaktif" class="flex-1 rounded-lg px-4 py-1.5 lg:flex-none">Nonaktif <span data-count="nonaktif" class="ml-1 text-xs opacity-70"><?= (int) $counts['nonaktif'] ?></span></button>
      <button type="button" role="tab" data-status="semua" class="flex-1 rounded-lg px-4 py-1.5 lg:flex-none">Semua</button>
    </div>
    <button type="button" id="btn-add" class="btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah layanan</button>
  </div>

  <div id="list" aria-live="polite"></div>
</div>

<template id="service-form">
  <form class="space-y-4" novalidate>
    <div>
      <label class="label" for="f-name">Nama layanan</label>
      <input class="input" id="f-name" name="name" required minlength="3" maxlength="100" placeholder="Contoh: Cuci Setrika">
      <p data-error-for="name" class="mt-1 hidden text-xs text-red-500"></p>
    </div>
    <div>
      <label class="label" for="f-description">Deskripsi <span class="font-normal text-slate-400">(opsional)</span></label>
      <input class="input" id="f-description" name="description" maxlength="255" placeholder="Cuci, kering, dan setrika rapi">
      <p data-error-for="description" class="mt-1 hidden text-xs text-red-500"></p>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label class="label" for="f-price">Harga (Rp)</label>
        <input class="input" id="f-price" name="price" type="number" inputmode="numeric" required min="1" max="99999999" step="any" placeholder="8000">
        <p data-error-for="price" class="mt-1 hidden text-xs text-red-500"></p>
      </div>
      <div>
        <label class="label" for="f-unit">Satuan</label>
        <select class="input" id="f-unit" name="unit" required>
          <option value="kg">Per kilogram (kg)</option>
          <option value="pcs">Per potong (pcs)</option>
        </select>
        <p data-error-for="unit" class="mt-1 hidden text-xs text-red-500"></p>
      </div>
    </div>
    <div>
      <label class="label" for="f-hours">Estimasi pengerjaan (jam)</label>
      <input class="input" id="f-hours" name="estimated_hours" type="number" inputmode="numeric" required min="1" max="720" step="1" placeholder="48">
      <p class="mt-1 text-xs text-slate-500">Dipakai untuk menghitung estimasi selesai di transaksi. 24 jam = 1 hari.</p>
      <p data-error-for="estimated_hours" class="mt-1 hidden text-xs text-red-500"></p>
    </div>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" data-cancel class="btn-ghost">Batal</button>
      <button type="submit" class="btn-primary">Simpan</button>
    </div>
  </form>
</template>

<?php require __DIR__ . '/../includes/footer.php'; ?>
