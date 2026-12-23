<?php
// Halaman login admin. GET = form, POST = proses login (dikirim lewat AJAX oleh assets/dist/main.js).

require __DIR__ . '/../includes/functions.php';

// ---------- proses ----------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    kirim_hasil(proses_login(ambil_input()));
}
if (sudah_login()) { header('Location: ' . url('/admin/dashboard.php')); exit; }

// ---------- tampilan ----------

$title = 'Masuk';
$layout = 'auth';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<h2 class="text-2xl font-extrabold">Selamat datang kembali</h2>
<p class="mt-1 text-sm text-slate-500">Khusus admin untuk mengelola laundry.</p>
<form class="mt-6 space-y-4" method="post" action="<?= url('/auth/login.php') ?>" data-ajax>
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <div>
    <label class="label" for="email">Email</label>
    <input class="input" id="email" name="email" type="email" required maxlength="120" autocomplete="email"
      placeholder="nama@email.com">
    <p data-error-for="email" class="mt-1 hidden text-xs text-red-500"></p>
  </div>
  <div>
    <label class="label" for="password">Kata sandi</label>
    <input class="input" id="password" name="password" type="password" required autocomplete="current-password"
      placeholder="••••••••">
    <p data-error-for="password" class="mt-1 hidden text-xs text-red-500"></p>
  </div>
  <button type="submit" class="btn-primary w-full">Masuk</button>
</form>
<p class="mt-6 text-center text-sm text-slate-500">Pelanggan? <a href="<?= url('/track.php') ?>" class="font-semibold text-brand-600 hover:underline">Lacak pesanan</a> tanpa login.</p>

<?php require __DIR__ . '/../includes/footer.php'; ?>
