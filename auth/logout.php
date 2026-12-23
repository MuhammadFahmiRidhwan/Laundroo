<?php
// Keluar: POST dari tombol "Keluar" di sidebar admin (dikirim lewat AJAX).

require __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . url('/auth/login.php')); exit; }
csrf_verify();
logout_admin();
kirim_json(['ok' => true, 'message' => 'Anda telah keluar', 'redirect' => url('/auth/login.php')]);
