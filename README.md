# Laundroo

**Laundroo** adalah aplikasi sistem informasi manajemen laundry berbasis web yang membantu pengelolaan operasional laundry, mulai dari pemesanan, pengelolaan transaksi, hingga pelacakan status cucian.

![PHP](https://img.shields.io/badge/PHP-Native-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat&logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/TailwindCSS-v4-06B6D4?style=flat&logo=tailwind-css&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?style=flat&logo=javascript&logoColor=black)
![Vite](https://img.shields.io/badge/Vite-Build_Tool-646CFF?style=flat&logo=vite&logoColor=white)
![GSAP](https://img.shields.io/badge/GSAP-Animation-88CE02?style=flat&logo=greensock&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-Data_Visualization-FF6384?style=flat&logo=chartdotjs&logoColor=white)
![Gemini API](https://img.shields.io/badge/Gemini_API-AI_Integration-4285F4?style=flat&logo=google&logoColor=white)

Pelanggan dapat melakukan pemesanan dan memantau status cucian tanpa perlu membuat akun. Sementara itu, admin dapat mengelola layanan, pelanggan, transaksi, dan laporan melalui dashboard.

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

Laundroo menggunakan pendekatan desain **Utility Pop**, dengan perpaduan karakter editorial dan industrial.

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

## License

All Rights Reserved. See [LICENSE](LICENSE) for details.