# Laundro

**Laundro** adalah aplikasi sistem informasi manajemen laundry berbasis web yang membantu pengelolaan operasional laundry, mulai dari pemesanan, pengelolaan transaksi, hingga pelacakan status cucian.

Pelanggan dapat melakukan pemesanan dan memantau status cucian tanpa perlu membuat akun. Sementara itu, admin dapat mengelola layanan, pelanggan, transaksi, dan laporan melalui dashboard.

## Teknologi

- **Backend:** PHP Native, MySQLi
- **Database:** MySQL / MariaDB
- **Frontend:** HTML, Tailwind CSS v4, Vanilla JavaScript
- **Build Tool:** Vite
- **Animation:** GSAP, Motion
- **Charts:** Chart.js
- **Icons:** Lucide
- **AI Integration:** Google Gemini API

## Fitur

### Pelanggan
- Pemesanan laundry tanpa registrasi akun.
- Kode invoice untuk setiap pesanan.
- Pelacakan status cucian menggunakan kode invoice dan verifikasi nomor HP.
- Informasi status pengerjaan, berat cucian, dan total biaya.
- Chatbot AI untuk membantu menjawab pertanyaan seputar layanan laundry.

### Admin
- Dashboard ringkasan operasional.
- Pengelolaan layanan dan tarif.
- Pengelolaan data pelanggan.
- Pengelolaan transaksi dan status pengerjaan.
- Pencatatan dan konfirmasi pembayaran.
- Laporan transaksi.

### Keamanan
- Autentikasi dan manajemen sesi admin.
- Prepared statements untuk query database.
- Proteksi CSRF.
- Validasi input di sisi server.
- Pembatasan percobaan pada proses tertentu.
- Pengamanan konfigurasi dan kredensial aplikasi.

## Tampilan

Laundro menggunakan pendekatan desain **Utility Pop**, dengan perpaduan karakter editorial dan industrial.

Palet warna utama:
- Navy `#112338`
- Off-white `#F5F6F2`
- Yellow `#E0A31A`
- Brick Red `#B8372A`

## Persyaratan

- PHP 8.1 atau lebih baru.
- MySQL atau MariaDB.
- Apache dengan `mod_rewrite`.
- Composer tidak diperlukan.
- Node.js dan npm hanya diperlukan jika ingin mengubah atau membangun ulang aset frontend.

## Instalasi

1. Clone repository:

   ```bash
   git clone https://github.com/MuhammadFahmiRidhwan/Laundroo.git
   ```

2. Pindahkan folder proyek ke direktori `htdocs` XAMPP.

3. Jalankan Apache dan MySQL melalui XAMPP.

4. Buat database dan import file `migrations/database.sql` melalui phpMyAdmin.

5. Salin `config/secret.example.php` menjadi `config/secret.php`, kemudian sesuaikan konfigurasi database dan API key Gemini jika menggunakan chatbot.

6. Sesuaikan `base_url` pada konfigurasi aplikasi dengan lokasi instalasi.

7. Buat akun admin menggunakan script `seed_admin.php` melalui PHP CLI sesuai petunjuk konfigurasi proyek.

8. Buka aplikasi melalui browser:

   ```text
   http://localhost/laundroo/
   ```

## Build Frontend

Aset hasil build tersedia di `assets/dist/`. Node.js tidak diperlukan untuk menjalankan aplikasi jika tidak melakukan perubahan frontend.

Jika ingin mengubah CSS atau JavaScript:

```bash
npm install
npm run build
```

## Catatan

- Pesanan online dilanjutkan dengan penyerahan cucian langsung ke outlet.
- Berat akhir dan total biaya ditentukan setelah proses penimbangan oleh admin.
- Pembayaran dicatat oleh admin dan tidak menggunakan payment gateway.
- Chatbot membutuhkan Gemini API key agar dapat digunakan.

## Lisensi

Proyek ini dikembangkan sebagai proyek aplikasi sistem informasi manajemen laundry.