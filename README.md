# Laundro: Sistem Informasi Manajemen Laundry

Aplikasi laundry berbasis **PHP Native + MySQLi (procedural, prepared statement)**, tanpa MVC dan tanpa class.
Pelanggan bisa memesan dan melacak cucian tanpa akun, sementara admin mengelola layanan, pelanggan, transaksi, dan laporan.

## Teknologi

- PHP 8.1+ (native, prosedural), MySQLi
- MySQL / MariaDB
- Tailwind CSS v4 + Vanilla JS, dibangun dengan Vite (hasil build sudah disertakan di `assets/dist/`)
- GSAP dan Motion (animasi), Lucide (ikon), Chart.js (grafik dashboard)
- Chatbot memakai Gemini API (opsional)

## Identitas desain (Utility Pop)

Dipakai di landing page, halaman pemesanan, pelacakan, login, dan admin.

| Elemen | Nilai |
| --- | --- |
| Navy | `#112338` |
| Off-white | `#F5F6F2` |
| Yellow | `#E0A31A` |
| Brick Red | `#B8372A` |
| Heading / body / metadata | Barlow Condensed / DM Sans / IBM Plex Mono |

## Struktur folder

```
laundro/
├── admin/                 satu file = satu halaman admin (proses PHP + HTML)
│   ├── dashboard.php
│   ├── layanan.php        tampil, tambah, ubah, nonaktifkan layanan
│   ├── pelanggan.php      tampil, tambah, ubah, hapus pelanggan
│   ├── transaksi.php      daftar transaksi + aksi (simpan, status, bayar, konfirmasi)
│   ├── transaksi_baru.php form transaksi baru
│   ├── transaksi_detail.php?id=5
│   └── laporan.php
├── assets/
│   ├── css/               sumber CSS (app.css)
│   ├── js/                sumber JavaScript
│   └── dist/              hasil build Vite (dipakai langsung oleh halaman)
├── auth/                  login.php, logout.php
├── config/                config.php, database.php, secret.php, secret.example.php, .htaccess
├── includes/              functions.php, header.php, navbar.php, footer.php, .htaccess
├── migrations/            database.sql (skema database)
├── chatbot.php            endpoint chatbot Gemini (POST)
├── index.php              landing page
├── order.php              pesan laundry tanpa akun
├── track.php              lacak pesanan (kode invoice + 4 digit HP)
├── seed_admin.php         membuat akun admin (jalankan dari terminal)
├── package.json, package-lock.json, vite.config.js
└── .htaccess, .gitignore, README.md
```

Pola setiap halaman: `require includes/functions.php` (memuat config, database, dan session) → `wajib_admin()` untuk halaman admin
→ fungsi khusus halaman → proses form/AJAX → `header.php` + `navbar.php` → HTML → `footer.php`.
`includes/functions.php` hanya berisi fungsi yang dipakai banyak halaman; fungsi yang hanya dipakai satu halaman ada di file halaman itu.

Halaman admin yang punya fitur AJAX (layanan, pelanggan, transaksi) juga menjadi endpoint-nya. JavaScript memanggil
`layanan.php/data`, `layanan.php/5/update`, `transaksi.php/5/status`, dan seterusnya; bagian setelah nama file dibaca oleh `aksi_url()`.

## Instalasi (XAMPP)

Persyaratan: XAMPP (Apache dengan `mod_rewrite`, PHP 8.1+, MySQL/MariaDB). Node.js hanya diperlukan jika mengubah CSS/JS.

1. Ekstrak folder proyek ke `C:\xampp\htdocs\laundroo` (nama folder bebas, asal sama dengan `base_url`, lihat langkah 4).
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka `http://localhost/phpmyadmin`, lalu import `migrations/database.sql` (database `laundro` dan tabelnya dibuat otomatis).
4. Periksa `config/config.php`: `base_url` harus sama dengan nama folder di htdocs (default `/laundroo`) dan isi data kontak usaha.
5. Salin `config/secret.example.php` menjadi `config/secret.php`, lalu isi:
   - `db`: host, user, password, dan nama database (default XAMPP: `localhost`, `root`, kosong, `laundro`)
   - `gemini_api_key`: API key Gemini untuk chatbot (boleh juga lewat environment variable `GEMINI_API_KEY`)
   `config/secret.php` sudah ada di `.gitignore`; jangan di-commit atau dibagikan.
6. Buat akun admin lewat Command Prompt:
   ```bat
   cd C:\xampp\htdocs\laundroo
   C:\xampp\php\php.exe seed_admin.php
   ```
   Akun awal: `admin@laundro.test` / `admin123`. Ganti password setelah login pertama.
7. Buka `http://localhost/laundroo/`.
   Halaman admin ada di `http://localhost/laundroo/auth/login.php`. Tautannya sengaja tidak ditampilkan di halaman publik.

## Frontend (opsional)

Hasil build sudah ada di `assets/dist/`, jadi aplikasi berjalan tanpa Node.js. Jika mengubah `assets/css/` atau `assets/js/`:

```bash
npm install
npm run build
```

## Fitur

- **Admin** (login di `auth/login.php`): dashboard, layanan, pelanggan, transaksi (status pengerjaan dan pembayaran), laporan.
- **Pelanggan tanpa akun**: `order.php` untuk memesan (hasilnya kode invoice) dan `track.php` untuk melacak status
  (kode invoice + 4 digit terakhir no. HP, percobaan salah dibatasi per sesi).
- **Chatbot** "Laura" di landing page: tombol mengambang, panel di desktop dan layar penuh di HP (`chatbot.php`, Gemini).
- Animasi menghormati pengaturan `prefers-reduced-motion`.
- Status transaksi: Diterima → Dicuci → Dikeringkan → Disetrika → Siap diambil → Selesai.
- Pembayaran: Tunai, Transfer, QRIS (dicatat manual, tanpa payment gateway).
- Pesanan online: admin menimbang cucian, mengisi berat/jumlah di detail transaksi, lalu total dan estimasi muncul.

## Keamanan

- Semua query memakai prepared statement MySQLi (`db_all()`, `db_one()`, `db_execute()` di `config/database.php`).
- Output di-escape dengan `e()` (`htmlspecialchars`); semua POST/AJAX memakai token CSRF.
- Halaman dan endpoint admin dijaga `wajib_admin()` (session + role); permintaan AJAX tanpa login dijawab 401.
- Login admin dibatasi 10 percobaan salah per IP dalam 10 menit; chatbot dibatasi per sesi dan per IP.
- Folder `config/` dan `includes/` diblokir dari akses browser lewat `.htaccess`. Harga transaksi selalu dihitung ulang di server.
- Error tak tertangkap dicatat di log PHP dan hanya menampilkan pesan umum. Setel `'debug' => true` di `config/config.php` hanya saat pengembangan.
