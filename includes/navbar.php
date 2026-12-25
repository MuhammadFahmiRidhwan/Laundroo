<?php
// Navigasi sesuai $layout: sidebar + header admin, navbar publik, navbar landing, atau pembungkus kartu login.
// Pembuka <main> ikut di sini; penutupnya ada di includes/footer.php.
$layout = $layout ?? 'publik';
?>
<?php if ($layout === 'admin'): ?>
<?php $user = user_login(); ?>
  <div class="flex min-h-screen">
    <?php
// Menu samping admin. Menu aktif jika nama file halaman diawali nama menu (transaksi_baru.php ikut menyalakan "Transaksi").
$menu = [
  ['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'href' => '/admin/dashboard.php', 'file' => 'dashboard', 'exact' => true],
  ['label' => 'Layanan', 'icon' => 'tags', 'href' => '/admin/layanan.php', 'file' => 'layanan'],
  ['label' => 'Pelanggan', 'icon' => 'users', 'href' => '/admin/pelanggan.php', 'file' => 'pelanggan'],
  ['label' => 'Transaksi', 'icon' => 'receipt', 'href' => '/admin/transaksi.php', 'file' => 'transaksi'],
  ['label' => 'Laporan', 'icon' => 'bar-chart-3', 'href' => '/admin/laporan.php', 'file' => 'laporan'],
];
$halamanIni = basename($_SERVER['SCRIPT_NAME'], '.php');
?>
<aside id="sidebar"
  class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-slate-200/70 bg-white transition-transform duration-300 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
  <div class="flex items-center justify-between px-5 py-5">
  <a href="<?= url('/') ?>"
    class="flex items-center gap-2 font-display text-xl font-extrabold tracking-tight text-brand-600">
    <i data-lucide="droplets" class="size-6"></i> Laundro
  </a>
    <button type="button" data-sidebar-toggle aria-label="Tutup menu" class="icon-btn lg:hidden"><i data-lucide="x"
        class="size-5"></i></button>
  </div>
  <p class="px-6 pb-2 pt-3 text-xs font-semibold text-slate-400">Pengelolaan</p>
  <nav class="flex-1 space-y-1 px-3" aria-label="Menu utama">
    <?php foreach ($menu as $m):
      $href = url($m['href']);
      $active = !empty($m['exact']) ? $halamanIni === $m['file'] : str_starts_with($halamanIni, $m['file']); ?>
      <a href="<?= $href ?>" <?= $active ? 'aria-current="page"' : '' ?>
        class="relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition <?= $active ? 'bg-brand-50 text-brand-600' : 'text-slate-600 hover:bg-slate-100 hover:text-ink' ?>">
        <?php if ($active): ?><span
            class="absolute -left-3 top-2 bottom-2 w-1 rounded-r-full bg-brand-500"></span><?php endif; ?>
        <i data-lucide="<?= e($m['icon']) ?>" class="size-5"></i> <?= e($m['label']) ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="space-y-1 border-t border-slate-200/70 p-3">
    <a href="<?= url('/') ?>"
      class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-ink">
      <i data-lucide="external-link" class="size-5"></i> Lihat situs
    </a>
    <form method="post" action="<?= url('/auth/logout.php') ?>" data-ajax data-confirm="Keluar dari akun ini?">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <button type="submit"
        class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-red-50 hover:text-red-600">
        <i data-lucide="log-out" class="size-5"></i> Keluar
      </button>
    </form>
  </div>
</aside>
    <div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-night/55 backdrop-blur-sm lg:hidden"></div>
    <div class="flex min-w-0 flex-1 flex-col">
      <header
        class="sticky top-0 z-20 flex items-center gap-3 border-b border-slate-200/70 bg-white/80 px-4 py-3 backdrop-blur sm:px-8">
        <button type="button" data-sidebar-toggle aria-label="Buka menu" class="icon-btn lg:hidden"><i
            data-lucide="menu" class="size-5"></i></button>
        <div class="min-w-0 leading-tight">
          <nav class="adm-crumb" aria-label="Breadcrumb">
            <a href="<?= url('/admin/dashboard.php') ?>">Admin</a>
            <?php if (str_starts_with(basename($_SERVER['SCRIPT_NAME']), 'transaksi_')): ?>
              <span aria-hidden="true">/</span> <a href="<?= url('/admin/transaksi.php') ?>">Transaksi</a>
            <?php endif; ?>
            <span aria-hidden="true">/</span> <span aria-current="page"><?= e($title ?? '') ?></span>
          </nav>
          <h1 class="truncate font-display text-xl font-bold"><?= e($title ?? '') ?></h1>
          <?php if (!empty($subtitle)): ?>
            <p class="hidden truncate text-sm text-slate-500 sm:block"><?= e($subtitle) ?></p><?php endif; ?>
        </div>
        <div class="ml-auto flex items-center gap-3">
          <div class="hidden text-right leading-tight sm:block">
            <p class="text-sm font-semibold"><?= e($user['name']) ?></p>
            <p class="text-xs text-slate-500">Admin</p>
          </div>
          <div
            class="grid size-10 place-items-center rounded-full bg-linear-to-br from-brand-400 to-accent font-bold text-snow">
            <?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></div>
        </div>
      </header>
      <main class="mx-auto w-full max-w-6xl flex-1 p-4 sm:p-8">
<?php elseif ($layout === 'publik'): ?>
  <?php
  $halamanPublik = basename($_SERVER['SCRIPT_NAME']);
  $publikLinks = [
    'Beranda' => url('/'),
    'Tarif' => url('/#harga'),
    'Proses' => url('/#proses'),
    'FAQ' => url('/#faq'),
    'Kontak' => '#kontak',
  ];
  ?>
  <header id="nav" class="fixed inset-x-0 top-0 z-50">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
      <a href="<?= url('/') ?>"
        class="nav-logo flex items-center gap-2.5 font-display text-lg font-extrabold tracking-tight">
        <span class="nav-brand-mark grid size-7 place-items-center rounded-sm transition-colors">
          <i data-lucide="droplets" class="size-4"></i>
        </span>
        Laundro
      </a>
      <nav class="hidden items-center gap-1 text-sm font-medium lg:flex" aria-label="Navigasi utama">
        <?php foreach ($publikLinks as $label => $href): ?><a href="<?= e($href) ?>"
            class="nav-link rounded-md px-3 py-2 transition"><?= e($label) ?></a><?php endforeach; ?>
      </nav>
      <div class="hidden items-center gap-2 lg:flex">
        <a href="<?= url('/track.php') ?>" <?= $halamanPublik === 'track.php' ? 'aria-current="page"' : '' ?> class="btn-lacak btn-sm">Lacak pesanan</a>
        <a href="<?= url('/order.php') ?>" <?= $halamanPublik === 'order.php' ? 'aria-current="page"' : '' ?> class="btn-pesan btn-sm">
          Pesan sekarang <i data-lucide="arrow-right" class="btn-arrow size-3.5"></i>
        </a>
      </div>
      <div class="flex items-center gap-1 lg:hidden">
        <button id="nav-toggle" type="button" aria-label="Buka menu" aria-expanded="false" class="nav-icon inline-grid size-9 place-items-center rounded-md transition"><i
            data-lucide="menu" class="size-5"></i></button>
      </div>
      <span id="scroll-progress" aria-hidden="true"
        class="absolute inset-x-0 top-0 h-[3px] origin-left scale-x-0"></span>
    </div>
    <div id="nav-menu" class="hidden border-t border-rule bg-paper px-4 pb-5 pt-3 lg:hidden">
      <div class="divide-y divide-rule-soft">
        <?php foreach ($publikLinks as $label => $href): ?><a href="<?= e($href) ?>"
            class="block px-1 py-3 text-sm font-semibold text-charcoal transition hover:text-mineral"><?= e($label) ?></a><?php endforeach; ?>
      </div>
      <div class="mt-4 grid grid-cols-2 gap-2">
        <a href="<?= url('/track.php') ?>" <?= $halamanPublik === 'track.php' ? 'aria-current="page"' : '' ?> class="btn-lacak btn-sm">Lacak pesanan</a>
        <a href="<?= url('/order.php') ?>" <?= $halamanPublik === 'order.php' ? 'aria-current="page"' : '' ?> class="btn-pesan btn-sm">Pesan sekarang</a>
      </div>
    </div>
  </header>
  <main class="w-full flex-1 pt-16">
<?php elseif ($layout === 'auth'): ?>
  <main class="relative grid min-h-screen place-items-center overflow-hidden bg-stone px-4 py-10">
    <div class="at-rule-grid-light pointer-events-none absolute inset-0 opacity-60"></div>
    <div class="relative w-full max-w-md">
      <a href="<?= url('/') ?>"
        class="mb-6 flex items-center justify-center gap-2.5 font-display text-xl font-extrabold tracking-tight text-spruce">
        <span class="grid size-8 place-items-center rounded-sm bg-spruce text-linen">
          <i data-lucide="droplets" class="size-4"></i>
        </span>
        Laundro
      </a>
      <div class="rounded-lg border border-rule bg-paper p-8 shadow-sm">
<?php elseif ($layout === 'landing'): ?>
  <?php
  $user = user_login();
  $links = ['Tentang' => '#tentang', 'Tarif' => '#harga', 'Proses' => '#proses', 'Keunggulan' => '#keunggulan', 'FAQ' => '#faq', 'Kontak' => '#kontak'];
  ?>
  <header id="nav" class="fixed inset-x-0 top-0 z-50">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
      <a href="<?= url('/') ?>"
        class="nav-logo flex items-center gap-2.5 font-display text-lg font-extrabold tracking-tight">
        <span class="nav-brand-mark grid size-7 place-items-center rounded-sm transition-colors">
          <i data-lucide="droplets" class="size-4"></i>
        </span>
        Laundro
      </a>
      <nav class="hidden items-center gap-1 text-sm font-medium lg:flex" aria-label="Navigasi utama">
        <?php foreach ($links as $label => $href): ?><a href="<?= $href ?>"
            class="nav-link rounded-md px-3 py-2 transition"><?= e($label) ?></a><?php endforeach; ?>
      </nav>
      <div class="hidden items-center gap-2 lg:flex">
        <?php if ($user): ?>
          <a href="<?= url('/admin/dashboard.php') ?>" class="btn-pesan btn-sm">
            Dashboard <i data-lucide="arrow-right" class="btn-arrow size-3.5"></i>
          </a>
        <?php else: ?>
          <a href="<?= url('/track.php') ?>" class="btn-lacak btn-sm">Lacak pesanan</a>
          <a href="<?= url('/order.php') ?>" class="btn-pesan btn-sm">
            Pesan sekarang <i data-lucide="arrow-right" class="btn-arrow size-3.5"></i>
          </a>
        <?php endif; ?>
      </div>
      <div class="flex items-center gap-1 lg:hidden">
        <button id="nav-toggle" type="button" aria-label="Buka menu" aria-expanded="false" class="nav-icon inline-grid size-9 place-items-center rounded-md transition"><i
            data-lucide="menu" class="size-5"></i></button>
      </div>
      <span id="scroll-progress" aria-hidden="true"
        class="absolute inset-x-0 top-0 h-[3px] origin-left scale-x-0"></span>
    </div>
    <div id="nav-menu" class="hidden border-t border-rule bg-paper px-4 pb-5 pt-3 lg:hidden">
      <div class="divide-y divide-rule-soft">
        <?php foreach ($links as $label => $href): ?><a href="<?= $href ?>"
            class="block px-1 py-3 text-sm font-semibold text-charcoal transition hover:text-mineral"><?= e($label) ?></a><?php endforeach; ?>
      </div>
      <div class="mt-4 grid grid-cols-2 gap-2">
        <?php if ($user): ?>
          <a href="<?= url('/admin/dashboard.php') ?>" class="btn-pesan btn-sm col-span-2">Buka dashboard</a>
        <?php else: ?>
          <a href="<?= url('/track.php') ?>" class="btn-lacak btn-sm">Lacak pesanan</a>
          <a href="<?= url('/order.php') ?>" class="btn-pesan btn-sm">Pesan sekarang</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main>
<?php endif; ?>
