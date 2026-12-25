<?php
// Bagian <head> + pembuka <body> semua halaman.
// Variabel dari halaman: $title, $layout = 'admin' | 'publik' | 'auth' | 'landing' (bawaan: 'publik')
$layout = $layout ?? 'publik';
$judul = $layout === 'landing' ? 'Laundro · ' . ($title ?? '') : ($title ?? 'Laundro') . ' · Laundro';
$kelasBody = [
  'admin' => 'adm bg-mist font-sans text-ink antialiased',
  'publik' => 'uc up-paper-cream min-h-screen flex flex-col bg-offwhite font-body text-navy antialiased',
  'auth' => 'adm min-h-screen bg-stone font-sans text-charcoal antialiased',
  'landing' => 'bg-linen font-sans text-charcoal antialiased',
][$layout];
?>
<!doctype html>
<html lang="id">

<head>
  <title><?= e($judul) ?></title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php if ($layout === 'landing'): ?>
  <meta name="description"
    content="Laundro: layanan laundry dengan harga transparan dan status pesanan yang bisa dipantau online, tanpa perlu daftar akun.">
  <?php else: ?>
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,500;1,9..144,600&family=IBM+Plex+Mono:wght@400;500;600&family=Instrument+Sans:wght@400;500;600;700&display=swap"
    rel="stylesheet">
  <?php if (true): // semua layout memakai font Utility Pop ?>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,700&display=swap"
    rel="stylesheet">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= url('/assets/dist/app.css') ?>">
</head>

<body class="<?= $kelasBody ?>">
  <?php if ($layout !== 'landing'): ?>
  <div id="toast-root" class="fixed right-4 top-4 z-[100] flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2"></div>
  <?php endif; ?>
