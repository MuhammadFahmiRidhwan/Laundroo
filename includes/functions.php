<?php
// Fungsi bersama yang dipakai banyak halaman. Fungsi yang hanya dipakai satu halaman ada di file halaman itu sendiri.
// Cara pakai: baris pertama setiap halaman -> require __DIR__ . '/../includes/functions.php';
// File ini juga memuat config + koneksi database, lalu memulai session (lihat bagian paling bawah).

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/database.php';

/* =============== Helper umum: URL, format, CSRF, validasi, JSON, keamanan =============== */

const BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];


function url(string $path = ''): string { return config('base_url') . $path; }

/** Amankan teks sebelum ditampilkan di HTML */
function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

/** Ambil input sebagai teks yang sudah di-trim. Array/objek (kiriman aneh dari klien) dianggap kosong, bukan "Array". */
function teks($v): string { return is_scalar($v) ? trim((string) $v) : ''; }


function rupiah($n): string { return 'Rp ' . number_format((float) $n, 0, ',', '.'); }

/** 2026-12-09 -> "9 Des 2026" (opsional + jam) */
function tanggal(?string $d, bool $time = false): string
{
    if (!$d) return '-';
    $t = strtotime($d);
    $out = date('j', $t) . ' ' . substr(BULAN[(int) date('n', $t)], 0, 3) . ' ' . date('Y', $t);
    return $time ? $out . ' ' . date('H:i', $t) : $out;
}

/** "Rabu, 9 Desember 2026" */
function hari_ini(): string
{
    return HARI[(int) date('w')] . ', ' . date('j') . ' ' . BULAN[(int) date('n')] . ' ' . date('Y');
}

/** Salam sesuai jam server (zona waktu dari config) */
function salam(): string
{
    $h = (int) date('G');
    return $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 18 ? 'Selamat sore' : 'Selamat malam'));
}

/** 24 -> "± 1 hari", 6 -> "± 6 jam" */
function durasi(int $jam): string
{
    return $jam < 24 ? "± $jam jam" : '± ' . (int) ceil($jam / 24) . ' hari';
}

function invoice_code(): string
{
    return 'LDR-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
}


function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

/** Hentikan request bila token CSRF tidak cocok (token dikirim lewat header X-CSRF-Token atau field "csrf") */
function csrf_verify(): void
{
    $t = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $t)) {
        kirim_json(['ok' => false, 'message' => 'Sesi tidak valid, muat ulang halaman'], 419);
    }
}


/** Validasi sederhana. $rules: ['email' => 'required|email|max:120'] -> array error per field */
function validate(array $data, array $rules, array $labels = []): array
{
    $errors = [];
    foreach ($rules as $field => $rule) {
        $v = teks($data[$field] ?? '');
        foreach (explode('|', $rule) as $r) {
            [$name, $arg] = array_pad(explode(':', $r, 2), 2, null);
            $msg = match (true) {
                $name === 'required' && $v === '' => 'wajib diisi',
                $v !== '' && $name === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL) => 'format email tidak valid',
                $v !== '' && $name === 'min' && mb_strlen($v) < (int) $arg => "minimal $arg karakter",
                $v !== '' && $name === 'max' && mb_strlen($v) > (int) $arg => "maksimal $arg karakter",
                $v !== '' && $name === 'numeric' && !is_numeric($v) => 'harus berupa angka',
                default => null,
            };
            if ($msg) { $errors[$field] = ($labels[$field] ?? ucfirst($field)) . ' ' . $msg; break; }
        }
    }
    return $errors;
}

/** Valid "YYYY-MM-DD"? */
function tanggal_valid(string $v): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m)) return false;
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

// Function bisnis tidak melempar exception untuk kesalahan aturan; mereka mengembalikan array:
//   hasil_ok('pesan', ['redirect' => '/x'])  -> ['ok' => true,  'message' => 'pesan', 'status' => 200, 'redirect' => '/x']
//   hasil_gagal('pesan', 422, [...])         -> ['ok' => false, 'message' => 'pesan', 'status' => 422, ...]
// 'status' = kode HTTP; saat dikirim ke browser ia dilepas dari JSON (format JSON tetap seperti dulu).

function hasil_ok(string $message = '', array $extra = [], int $status = 200): array
{
    return ['ok' => true, 'message' => $message, 'status' => $status] + $extra;
}

function hasil_gagal(string $message, int $status = 422, array $extra = []): array
{
    return ['ok' => false, 'message' => $message, 'status' => $status] + $extra;
}

/** Kirim array JSON lalu berhenti */
function kirim_json(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Kirim hasil_ok()/hasil_gagal() sebagai JSON */
function kirim_hasil(array $hasil): void
{
    $code = $hasil['status'] ?? 200;
    unset($hasil['status']);
    kirim_json($hasil, $code);
}

/**
 * Bagian URL setelah nama file PHP (PATH_INFO). Dipakai halaman admin yang sekaligus menjadi endpoint AJAX:
 * "/admin/layanan.php/5/update" -> "5/update", "/admin/layanan.php" -> "".
 */
function aksi_url(): string { return trim($_SERVER['PATH_INFO'] ?? '', '/'); }

/** Ambil body JSON (fetch) atau $_POST */
function ambil_input(): array
{
    $j = json_decode(file_get_contents('php://input'), true);
    return is_array($j) ? $j : $_POST;
}


/** Header keamanan dasar untuk semua respons (tidak mengubah tampilan) */
function kirim_header_keamanan(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

/**
 * Catat satu permintaan di $riwayat (array waktu). Mengembalikan sisa detik tunggu bila sudah mencapai $batas
 * dalam $jendela detik terakhir, atau 0 bila masih boleh. $catat = false: hanya memeriksa, tidak mencatat.
 */
function laju_hitung(array &$riwayat, int $batas, int $jendela, bool $catat = true): int
{
    $now = time();
    $riwayat = array_values(array_filter($riwayat, fn($t) => $now - $t < $jendela));
    if (count($riwayat) >= $batas) return max(1, $jendela - ($now - $riwayat[0]));
    if ($catat) $riwayat[] = $now;
    return 0;
}

/**
 * Pembatas laju per alamat IP, disimpan di file sementara (tidak bisa dihindari dengan menghapus cookie).
 * $nama membedakan jenis pembatas (contoh: 'chat', 'login'). Mengembalikan detik tunggu, 0 = boleh.
 */
function laju_ip(string $nama, int $batas, int $jendela, bool $catat = true): int
{
    $file = sys_get_temp_dir() . '/laundro_' . $nama . '_' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown') . '.json';
    $fh = @fopen($file, 'c+');
    if (!$fh) return 0;   // gagal membuka file: jangan blokir pengguna
    flock($fh, LOCK_EX);
    $riwayat = json_decode((string) stream_get_contents($fh), true);
    $riwayat = is_array($riwayat) ? $riwayat : [];
    $tunggu = laju_hitung($riwayat, $batas, $jendela, $catat);
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($riwayat));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $tunggu;
}

/** Hapus catatan pembatas laju untuk IP ini (dipakai setelah login berhasil) */
function laju_ip_reset(string $nama): void
{
    @unlink(sys_get_temp_dir() . '/laundro_' . $nama . '_' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown') . '.json');
}


/**
 * Dipasang lewat set_exception_handler() di semua halaman (includes/functions.php). Error yang tidak tertangkap dicatat di log PHP;
 * pengguna hanya melihat pesan umum (JSON untuk fetch/POST, teks biasa untuk halaman). Detail tampil hanya bila debug = true.
 */
function tangani_error(Throwable $e): void
{
    error_log('Error tidak tertangani: ' . $e->getMessage() . ' di ' . $e->getFile() . ':' . $e->getLine());
    while (ob_get_level() > 0) ob_end_clean();   // buang tampilan setengah jadi

    $pesan = config('debug') ? $e->getMessage() : 'Terjadi kesalahan pada server. Coba lagi nanti.';
    $json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'
        || ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    if ($json) kirim_json(['ok' => false, 'message' => $pesan], 500);

    http_response_code(500);
    echo $pesan;
    exit;
}

/* =============== Status & pembayaran transaksi =============== */

const STATUS_FLOW = ['diterima', 'dicuci', 'dikeringkan', 'disetrika', 'siap_diambil', 'selesai'];

const STATUS_LABELS = [
    'diterima'     => 'Diterima',
    'dicuci'       => 'Dicuci',
    'dikeringkan'  => 'Dikeringkan',
    'disetrika'    => 'Disetrika',
    'siap_diambil' => 'Siap diambil',
    'selesai'      => 'Selesai',
];

const STATUS_BADGES = [
    'diterima'     => 'bg-slate-100 text-slate-600',
    'dicuci'       => 'bg-sky-50 text-sky-600',
    'dikeringkan'  => 'bg-cyan-50 text-cyan-600',
    'disetrika'    => 'bg-indigo-50 text-indigo-600',
    'siap_diambil' => 'bg-amber-50 text-amber-600',
    'selesai'      => 'bg-emerald-50 text-emerald-600',
];

const PAYMENT_LABELS = ['belum_dibayar' => 'Belum dibayar', 'lunas' => 'Lunas'];

const PAYMENT_BADGES = ['belum_dibayar' => 'bg-red-50 text-red-600', 'lunas' => 'bg-emerald-50 text-emerald-600'];

const PAYMENT_METHODS = ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS'];

const TRANSACTION_SOURCES = ['admin' => 'Kasir', 'online' => 'Online'];

function status_valid($s): bool { return is_string($s) && in_array($s, STATUS_FLOW, true); }

function status_label(string $s): string { return STATUS_LABELS[$s] ?? $s; }

function status_badge(string $s): string { return STATUS_BADGES[$s] ?? STATUS_BADGES['diterima']; }

/** Status berikutnya, atau null bila sudah di ujung alur */
function status_next(string $s): ?string
{
    $i = array_search($s, STATUS_FLOW, true);
    return ($i === false || $i >= count(STATUS_FLOW) - 1) ? null : STATUS_FLOW[$i + 1];
}

/** Persentase kemajuan 0-100 untuk progress bar */
function status_progress(string $s): int
{
    $i = array_search($s, STATUS_FLOW, true);
    return $i === false ? 0 : (int) round($i / (count(STATUS_FLOW) - 1) * 100);
}

function payment_label(string $s): string { return PAYMENT_LABELS[$s] ?? $s; }

function payment_badge(string $s): string { return PAYMENT_BADGES[$s] ?? PAYMENT_BADGES['belum_dibayar']; }

/* =============== Login, logout, dan hak akses admin =============== */

function mulai_session(): void
{
    ini_set('session.use_strict_mode', '1');   // tolak ID session yang tidak dikenal server (cegah session fixation)
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'path'     => '/',
    ]);
    session_start();
}

function cari_admin_by_email(string $email): ?array
{
    return db_one('SELECT * FROM admins WHERE email = ?', [$email]);
}

/** Simpan admin ke session setelah login berhasil */
function login_admin(array $admin): void
{
    session_regenerate_id(true);   // cegah session fixation
    $_SESSION['user'] = ['id' => (int) $admin['id'], 'name' => $admin['name'], 'role' => 'admin'];
}

function logout_admin(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function user_login(): ?array { return $_SESSION['user'] ?? null; }

function sudah_login(): bool { return isset($_SESSION['user']); }

/** Pastikan yang mengakses adalah admin yang sudah login (role 'admin'). Gagal: JSON 401 untuk fetch/AJAX, redirect ke login.php untuk halaman biasa. */
function wajib_admin(): void
{
    if (sudah_login() && (user_login()['role'] ?? '') === 'admin') return;

    $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    if ($wantsJson) kirim_json(['ok' => false, 'message' => 'Silakan login'], 401);

    header('Location: ' . url('/auth/login.php'));
    exit;
}

const LOGIN_MAKS_GAGAL = 10;       // percobaan salah per alamat IP...

const LOGIN_JENDELA_DETIK = 600;   // ...dalam rentang waktu ini

/** Proses login: validasi, batas percobaan, cek password, simpan session. Mengembalikan hasil_ok()/hasil_gagal(). */
function proses_login(array $d): array
{
    $errors = validate($d, ['email' => 'required|email|max:120', 'password' => 'required'],
        ['email' => 'Email', 'password' => 'Kata sandi']);
    if ($errors) {
        return hasil_gagal('Periksa kembali isian Anda', 422, ['errors' => $errors]);
    }

    $tunggu = laju_ip('login', LOGIN_MAKS_GAGAL, LOGIN_JENDELA_DETIK, false);   // hanya periksa; kegagalan dicatat di bawah
    if ($tunggu > 0) {
        return hasil_gagal('Terlalu banyak percobaan masuk. Coba lagi dalam ' . (int) ceil($tunggu / 60) . ' menit.', 429);
    }

    $admin = cari_admin_by_email(teks($d['email']));
    if (!$admin || !password_verify((string) $d['password'], $admin['password'])) {
        laju_ip('login', PHP_INT_MAX, LOGIN_JENDELA_DETIK);   // catat satu percobaan gagal
        return hasil_gagal('Email atau kata sandi salah', 401);
    }

    laju_ip_reset('login');
    login_admin($admin);
    return hasil_ok('Selamat datang, ' . $admin['name'], ['redirect' => url('/admin/dashboard.php')]);
}

/* =============== Data yang dipakai banyak halaman: layanan, pelanggan, transaksi =============== */

/** "0812-3456 789" / "+62 812..." -> "628123456789" (untuk membandingkan nomor yang sama) */
function normalisasi_hp(string $p): string
{
    $d = preg_replace('/\D/', '', $p);
    return str_starts_with($d, '0') ? '62' . substr($d, 1) : $d;
}

/** Cari pelanggan dengan nomor HP yang sama (format penulisan berbeda tetap cocok) */
function pelanggan_cari_hp(string $phone): ?array
{
    $norm = normalisasi_hp($phone);
    if (strlen($norm) < 8) return null;
    $tail = substr($norm, -8);
    $rows = db_all(
        "SELECT * FROM customers WHERE REPLACE(REPLACE(REPLACE(phone, '-', ''), ' ', ''), '+', '') LIKE ? ORDER BY id",
        ['%' . $tail]
    );
    foreach ($rows as $r) {
        if (normalisasi_hp($r['phone']) === $norm) return $r;
    }
    return null;
}

/** Tambah pelanggan baru (dari admin atau dari form pesan publik) */
function pelanggan_tambah(string $name, string $phone, ?string $address): int
{
    db_execute('INSERT INTO customers (name, phone, address) VALUES (?, ?, ?)', [$name, $phone, $address]);
    return db_insert_id();
}

/** Validasi + bersihkan input nama/HP/alamat. Mengembalikan [errors, data] */
function pelanggan_validasi(array $d): array
{
    $errors = validate($d, [
        'name' => 'required|min:3|max:100',
        'phone' => 'required|min:8|max:20',
        'address' => 'max:255',
    ], ['name' => 'Nama', 'phone' => 'No. HP', 'address' => 'Alamat']);

    $phone = teks($d['phone'] ?? '');
    if (!isset($errors['phone']) && !preg_match('/^[0-9+\-\s]+$/', $phone)) $errors['phone'] = 'No. HP hanya boleh berisi angka';

    $addr = teks($d['address'] ?? '');
    return [$errors, ['name' => teks($d['name'] ?? ''), 'phone' => $phone, 'address' => $addr === '' ? null : $addr]];
}

function pelanggan_cari_id(int $id): ?array
{
    return db_one(
        'SELECT c.*, (SELECT COUNT(*) FROM transactions t WHERE t.customer_id = c.id) AS transaction_count
         FROM customers c WHERE c.id = ?',
        [$id]
    );
}

/** Untuk landing & halaman pelanggan: hanya layanan aktif */
function layanan_aktif(): array
{
    return db_all('SELECT * FROM services WHERE is_active = 1 ORDER BY unit ASC, price ASC');
}

function layanan_hitung(): array
{
    $r = db_one('SELECT SUM(is_active = 1) AS aktif, SUM(is_active = 0) AS nonaktif FROM services');
    return ['aktif' => (int) ($r['aktif'] ?? 0), 'nonaktif' => (int) ($r['nonaktif'] ?? 0)];
}

const TRANSAKSI_MAKS_BARIS = 30;

/** URL halaman detail transaksi */
function transaksi_url(int $id): string { return url('/admin/transaksi_detail.php?id=' . $id); }


/** Hitungan untuk chip filter: per status + belum dibayar */
function transaksi_ringkasan(): array
{
    $by = array_fill_keys(STATUS_FLOW, 0);
    foreach (db_all('SELECT current_status, COUNT(*) AS n FROM transactions GROUP BY current_status') as $r) {
        $by[$r['current_status']] = (int) $r['n'];
    }
    $unpaid = (int) db_one("SELECT COUNT(*) AS n FROM payments p JOIN transactions t ON t.id = p.transaction_id WHERE p.status = 'belum_dibayar' AND t.is_confirmed = 1")['n'];
    return ['by_status' => $by, 'total' => array_sum($by), 'unpaid' => $unpaid];
}

function transaksi_cari_id(int $id): ?array
{
    return db_one(
        'SELECT t.*, c.name AS customer_name, c.phone AS customer_phone, c.address AS customer_address,
                cb.name AS created_by_name,
                p.status AS payment_status, p.method AS payment_method, p.amount AS payment_amount, p.paid_at, rb.name AS recorded_by_name
         FROM transactions t
         JOIN customers c ON c.id = t.customer_id
         LEFT JOIN admins cb ON cb.id = t.created_by
         LEFT JOIN payments p ON p.transaction_id = t.id
         LEFT JOIN admins rb ON rb.id = p.recorded_by
         WHERE t.id = ?',
        [$id]
    );
}

function transaksi_detail(int $id): array
{
    return db_all(
        'SELECT d.*, s.name AS service_name, s.unit AS service_unit
         FROM transaction_details d JOIN services s ON s.id = d.service_id
         WHERE d.transaction_id = ? ORDER BY d.id',
        [$id]
    );
}

function transaksi_riwayat(int $id): array
{
    return db_all(
        'SELECT h.*, u.name AS changed_by_name
         FROM status_history h LEFT JOIN admins u ON u.id = h.changed_by
         WHERE h.transaction_id = ? ORDER BY h.changed_at ASC, h.id ASC',
        [$id]
    );
}

/** Hasil validasi berisi banyak error field -> respons 422 (pesan = error pertama) */
function gagal_validasi(array $errors): array
{
    return hasil_gagal(reset($errors) ?: 'Periksa kembali isian Anda', 422, ['errors' => $errors]);
}

/** Satu pesan error untuk satu field -> respons 422 */
function gagal_field(string $field, string $pesan): array
{
    return gagal_validasi([$field => $pesan]);
}

/** Insert header transaksi; kode invoice acak bisa bentrok, coba ulang beberapa kali. Return [id, invoice_code] */
function transaksi_simpan_header(int $customerId, ?int $userId, string $now, ?string $done, float $total, ?string $notes, string $source = 'admin', int $confirmed = 1): array
{
    for ($try = 0; $try < 5; $try++) {
        $invoice = invoice_code();
        try {
            db_execute(
                "INSERT INTO transactions (invoice_code, customer_id, created_by, source, is_confirmed, entry_date, estimated_done, total_amount, current_status, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'diterima', ?)",
                [$invoice, $customerId, $userId, $source, $confirmed, $now, $done, $total, $notes]
            );
            return [db_insert_id(), $invoice];
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() !== 1062 || $try === 4) throw $e;   // bukan duplikat kode invoice
        }
    }
    throw new RuntimeException('Gagal membuat kode invoice');
}

function transaksi_catat_riwayat(int $id, string $status, ?string $note, ?int $userId, string $waktu): void
{
    db_execute(
        'INSERT INTO status_history (transaction_id, status, note, changed_by, changed_at) VALUES (?, ?, ?, ?, ?)',
        [$id, $status, $note, $userId, $waktu]
    );
}


/* =============== Dijalankan setiap halaman dimuat =============== */

set_exception_handler('tangani_error');   // error tak tertangkap -> dicatat di log + pesan umum ke pengguna
kirim_header_keamanan();
mulai_session();
