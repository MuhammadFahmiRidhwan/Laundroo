<?php
// Landing page publik (GET /).

require __DIR__ . '/includes/functions.php';

// ---------- tampilan ----------

$title = 'Laundry rapi, status terpantau';
$services = layanan_aktif();
$contact = config('contact');
$layout = 'landing';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';

$stages = [
  [
    'num' => '01',
    'icon' => 'shirt',
    'title' => 'Penerimaan',
    'sub' => 'Ditimbang, dicatat, dan dipilah',
    'text' => 'Setiap pakaian ditimbang, dicatat menurut jenis dan warna, lalu memperoleh kode invoice unik yang berlaku hingga pengambilan.',
  ],
  [
    'num' => '02',
    'icon' => 'waves',
    'title' => 'Pencucian',
    'sub' => 'Dicuci sesuai karakter kain',
    'text' => 'Cucian diproses sesuai layanan yang Anda pilih. Pada halaman Lacak Pesanan, status otomatis berubah menjadi Sedang dicuci.',
  ],
  [
    'num' => '03',
    'icon' => 'wind',
    'title' => 'Pengeringan',
    'sub' => 'Suhu terkontrol agar tetap lembut',
    'text' => 'Pengeringan diatur menyesuaikan ketebalan dan serat kain. Untuk layanan cuci setrika, pakaian berlanjut ke meja setrika.',
  ],
  [
    'num' => '04',
    'icon' => 'package-check',
    'title' => 'Pelipatan',
    'sub' => 'Dilipat rapi dan siap diambil',
    'text' => 'Pakaian dilipat presisi dan dikemas bersih. Status berganti menjadi Siap diambil, lalu Selesai begitu Anda mengambilnya.',
  ],
];

$groups = [
  'kg' => ['Per kilogram', 'KILOGRAM', 'scale'],
  'pcs' => ['Satuan', 'PER ITEM', 'shirt'],
];

$principles = [
  ['01', 'Satu kode invoice per pesanan', 'Dipakai sebagai bukti terima saat pengambilan sekaligus kunci untuk melacak progres cucian secara online.'],
  ['02', 'Tarif dihitung otomatis', 'Nominal akhir mengikuti tarif aktif dan berat atau jumlah item yang tercatat ketika pakaian diterima.'],
  ['03', 'Riwayat tahap tersimpan rapi', 'Setiap perpindahan status dicatat lengkap dengan waktu sehingga kasir dan pelanggan melihat data yang sama.'],
];

$features = [
  ['01', 'smartphone', 'Status terpantau online', 'Enam tahap pengerjaan dari Diterima hingga Selesai ditampilkan runtut di halaman Lacak Pesanan.'],
  ['02', 'receipt', 'Harga jelas sejak awal', 'Seluruh tarif layanan terbuka di halaman utama. Total dihitung otomatis berdasarkan timbangan aktual.'],
  ['03', 'clock', 'Estimasi waktu tertulis', 'Setiap layanan memiliki durasi pengerjaan baku dan perkiraan selesai tertera pada invoice.'],
  ['04', 'badge-check', 'Pembayaran tercatat', 'Mendukung tunai, transfer, dan QRIS. Status Belum dibayar maupun Lunas selalu terlihat jelas.'],
  ['05', 'sparkles', 'Standar kerja konsisten', 'Alur terima, cuci, kering, setrika, dan lipat dijalankan seragam untuk setiap pesanan harian maupun satuan.'],
  ['06', 'shield-check', 'Akses pelacakan aman', 'Rincian pesanan hanya terbuka dengan kombinasi kode invoice dan 4 digit terakhir nomor HP Anda.'],
];

$faqs = [
  ['Berapa lama cucian saya selesai?', 'Durasi mengikuti layanan yang dipilih. Estimasi tertera pada daftar tarif, dan perkiraan tanggal selesai dicantumkan di invoice Anda.'],
  ['Bagaimana cara memantau status cucian?', 'Buka halaman Lacak Pesanan, lalu masukkan kode invoice dan 4 digit terakhir nomor HP. Setiap perubahan tahap tercatat beserta waktunya tanpa perlu membuat akun.'],
  ['Metode pembayaran apa yang tersedia?', 'Tunai, transfer bank, dan QRIS. Pembayaran dicatat oleh kasir saat transaksi dilakukan dan statusnya langsung diperbarui di halaman pelacakan.'],
  ['Apakah tersedia layanan antar jemput?', 'Saat ini belum tersedia. Pakaian diantar dan diambil langsung di outlet Laundro selama jam operasional.'],
  ['Kapan total biaya dihitung?', 'Total dihitung setelah pakaian diterima dan ditimbang di outlet. Rincian layanan, berat atau jumlah item, serta total akhir akan muncul pada invoice.'],
];
?>

<!-- HERO: Utility Pop, asymmetric split. mesin cuci sebagai ikon -->
<?php
$hargaKg = array_column(array_filter($services, fn($s) => $s['unit'] === 'kg'), 'price');
?>
<section id="beranda" class="up-hero bg-offwhite pt-16 font-body text-navy">
  <div class="grid lg:min-h-[36rem] lg:grid-cols-[9fr_11fr] lg:h-[calc(100svh-9rem)] lg:max-h-[46rem]">
    <div class="flex flex-col justify-center px-4 py-12 sm:px-6 lg:py-10 lg:pl-[max(1.5rem,calc((100vw-72rem)/2+1.5rem))] lg:pr-10">
      <h1 class="font-heading text-[3.5rem] font-bold uppercase leading-[0.92] sm:text-[4.5rem]">
        <span class="hero-line"><span data-line-up>Cucian beres.</span></span> <span class="hero-line"><span data-line-up class="text-balance">Statusnya bisa dicek.</span></span>
      </h1>
      <p data-hero class="mt-6 max-w-[46ch] text-base leading-relaxed sm:text-lg">
        Pesanan dicatat sejak pakaian ditimbang sampai siap diambil. Tarif terbuka di awal, estimasi selesai tertulis di invoice, tanpa perlu daftar akun.
      </p>
      <div data-hero class="mt-8 flex flex-col gap-3 sm:flex-row">
        <a href="<?= url('/order.php') ?>" class="btn-pesan">Pesan laundry <i data-lucide="arrow-right" class="btn-arrow size-4"></i></a>
        <a href="<?= url('/track.php') ?>" class="btn-lacak">Lacak pesanan</a>
      </div>
    </div>
    <div data-hero class="flex items-center justify-center overflow-hidden bg-navy px-6 py-10">
      <div id="hero-machine" class="flex w-full justify-center lg:h-full lg:items-center">
        <svg viewBox="0 0 400 470" class="float-slow mx-auto w-full max-w-[19rem] sm:max-w-[22rem] lg:max-h-full lg:max-w-[26rem]" role="img" aria-label="Ilustrasi mesin cuci dengan drum berputar dan gelembung air">
            <defs>
              <clipPath id="clipDrum"><circle cx="200" cy="270" r="92"/></clipPath>
            </defs>
            <ellipse cx="200" cy="452" rx="126" ry="9" fill="#000000" opacity=".45"/>
            <!-- Bodi utama -->
            <rect x="60" y="30" width="280" height="410" rx="18" fill="#f5f6f2" stroke="#c5cbc4" stroke-width="3"/>
            <path d="M60 112h280" stroke="#c5cbc4" stroke-width="2.5"/>
            <!-- Kenop putar -->
            <circle cx="106" cy="71" r="19" fill="#ffffff" stroke="#c5cbc4" stroke-width="2.5"/>
            <path d="M106 58v13" stroke="#2d4f73" stroke-width="4" stroke-linecap="round"/>
            <!-- Panel display -->
            <rect x="148" y="53" width="114" height="36" rx="6" fill="#112338"/>
            <rect x="160" y="67" width="60" height="7" rx="3" fill="#e0a31a"/>
            <circle cx="290" cy="71" r="7" fill="#2d4f73"/>
            <circle cx="314" cy="71" r="7" fill="#c5cbc4"/>
            <!-- Bingkai kaca drum -->
            <circle cx="200" cy="270" r="118" fill="#e0a31a" stroke="#c5cbc4" stroke-width="6"/>
            <circle cx="200" cy="270" r="102" fill="#112338"/>
            <circle cx="200" cy="270" r="94" fill="#f5f6f2" opacity=".18"/>
            <!-- Isi drum -->
            <g clip-path="url(#clipDrum)">
              <rect x="100" y="286" width="200" height="92" fill="#2d4f73" opacity=".52"/>
              <g class="drum-spin">
                <rect x="150" y="226" width="64" height="38" rx="8" fill="#b8372a"/>
                <circle cx="238" cy="296" r="26" fill="#e0a31a"/>
                <rect x="158" y="288" width="76" height="28" rx="8" fill="#2d4f73" transform="rotate(-18 196 302)"/>
                <rect x="214" y="238" width="32" height="22" rx="6" fill="#ffffff"/>
              </g>
            </g>
            <!-- Kilap kaca halus -->
            <path d="M130 215a84 84 0 0 1 58-52" stroke="#f5f6f2" stroke-width="6" stroke-linecap="round" fill="none" opacity=".45"/>
            <!-- Gelembung -->
            <g fill="#ffffff" fill-opacity=".85" stroke="#2d4f73" stroke-opacity=".42" stroke-width="1.5">
              <circle class="bubble" cx="44" cy="300" r="10"/>
              <circle class="bubble" cx="28" cy="252" r="6" style="animation-delay:-1.6s"/>
              <circle class="bubble" cx="362" cy="320" r="12" style="animation-delay:-3s"/>
              <circle class="bubble" cx="378" cy="264" r="7" style="animation-delay:-.8s"/>
              <circle class="bubble" cx="72" cy="402" r="8" style="animation-delay:-2.3s"/>
              <circle class="bubble" cx="342" cy="410" r="9" style="animation-delay:-4s"/>
            </g>
          </svg>
      </div>
    </div>
  </div>
  <div class="bg-utility-yellow">
    <ul class="mx-auto grid max-w-6xl gap-x-8 gap-y-2 px-4 py-5 font-mono text-xs font-medium sm:grid-cols-2 sm:px-6 lg:flex lg:justify-between">
      <?php if ($hargaKg): ?><li>Mulai <?= e(rupiah(min($hargaKg))) ?> per kg</li><?php endif; ?>
      <li>6 tahap pengerjaan tercatat</li>
      <li><?= e($contact['hours']) ?></li>
      <li><?= e($contact['address']) ?></li>
    </ul>
  </div>
</section>

<!-- TENTANG: judul besar + daftar bergaris tegas -->
<section id="tentang" class="up bg-offwhite up-sec">
  <div class="up-wrap">
    <div class="up-grid"><h2 data-heading class="up-title up-h2 lg:col-span-9">Laundry yang tidak membuat Anda menebak-nebak.</h2></div>
    <div class="up-grid up-body">
      <div class="lg:col-span-4">
        <p class="max-w-[54ch] leading-relaxed">Laundro menjalankan operasional dengan sistem digital terpadu. Data pelanggan, layanan, tarif, pembayaran, dan perkembangan setiap pesanan tersimpan dalam satu catatan. Tidak ada nota hilang dan tidak ada perbedaan status antara kasir dan pelanggan.</p>
        <blockquote class="mt-8 bg-utility-yellow p-6 font-bold leading-relaxed">Dari cucian harian, pakaian setrika, hingga bedcover berukuran besar, seluruhnya mengikuti alur kerja yang tertib dan terukur.</blockquote>
      </div>
      <dl class="border-t-4 border-navy lg:col-span-8">
        <?php foreach ($principles as [, $dt, $dd]): ?>
          <div data-principle class="grid gap-3 border-b border-navy py-7 md:grid-cols-2 md:gap-8">
            <dt class="up-title text-3xl"><?= e($dt) ?></dt>
            <dd class="max-w-[52ch] leading-relaxed"><?= e($dd) ?></dd>
          </div>
        <?php endforeach; ?>
      </dl>
    </div>
  </div>
</section>

<!-- DAFTAR HARGA: papan tarif (data dari DB) -->
<section id="harga" class="up bg-utility-yellow up-sec">
  <div class="up-wrap up-grid">
    <div class="up-side lg:col-span-4">
      <h2 data-heading class="up-title up-h2">Daftar layanan dan harga</h2>
      <div>
        <p class="mt-6 max-w-[48ch] leading-relaxed">Total akhir dihitung berdasarkan berat atau jumlah item saat pakaian diterima. Estimasi selesai tertera di samping tiap layanan dan tercantum di invoice.</p>
        <div class="mt-5 flex flex-wrap items-center gap-4">
          <a href="<?= url('/order.php') ?>" class="btn-pesan">Pesan sekarang <i data-lucide="arrow-right" class="btn-arrow size-4"></i></a>
          <?php if ($services): ?><span class="text-sm font-bold"><?= count($services) ?> layanan aktif</span><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="space-y-12 lg:col-span-8">
      <?php if (!$services): ?>
        <div class="py-8 text-center">
          <p class="up-title text-3xl">Daftar layanan belum tersedia</p>
          <p class="mt-2">Silakan hubungi kami lewat WhatsApp untuk menanyakan layanan dan tarif.</p>
        </div>
      <?php endif; ?>

      <?php foreach ($groups as $unit => [$label]):
        $rows = array_filter($services, fn($s) => $s['unit'] === $unit);
        if (!$rows) continue;
      ?>
        <div>
          <h3 class="up-title border-b-4 border-navy pb-3 text-3xl"><?= e($label) ?></h3>
          <ul>
            <?php foreach ($rows as $s): ?>
              <li data-row class="grid gap-x-8 gap-y-2 border-b border-navy/30 py-5 sm:grid-cols-[1fr_6rem_13rem] sm:items-center">
                <div class="min-w-0">
                  <p class="text-lg font-bold"><?= e($s['name']) ?></p>
                  <?php if ($s['description']): ?><p class="mt-0.5 text-sm"><?= e($s['description']) ?></p><?php endif; ?>
                </div>
                <p class="text-sm font-medium"><?= e(durasi((int) $s['estimated_hours'])) ?></p>
                <p class="up-title whitespace-nowrap text-3xl tabular-nums sm:text-right"><?= e(rupiah($s['price'])) ?><span class="font-body text-sm font-medium normal-case"> / <?= e($s['unit']) ?></span></p>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- PROSES: Stone base + Scroll storytelling harmonis (diatur landing.js) -->
<section id="proses" class="up bg-offwhite">
  <div class="up-wrap up-grid items-end pt-16 lg:pt-24">
    <h2 data-heading class="up-title up-h2 lg:col-span-8">Dari tumpukan cucian sampai terlipat rapi.</h2>
    <p class="max-w-xs leading-relaxed lg:col-span-4">Empat tahap terstandar untuk setiap pesanan. Gulir untuk mengikuti alur pengerjaannya.</p>
  </div>

  <!-- Desktop: di-pin oleh GSAP ScrollTrigger -->
  <div id="story" class="story-pin items-center">
    <div class="up-wrap up-grid w-full items-center">
      <div class="lg:col-span-5">
        <div class="mb-6 flex items-center justify-between border-b border-navy pb-3 text-sm font-bold">
          <span id="story-index">Tahap 01 / 04</span>
          <span>Alur Standar</span>
        </div>
        <div class="mb-8 h-2 w-full overflow-hidden bg-navy/15">
          <div id="story-bar" class="h-full origin-left scale-x-0 bg-navy"></div>
        </div>
        <div class="relative min-h-[14.5rem]">
          <?php foreach ($stages as $i => $st): ?>
            <article data-panel class="absolute inset-0">
              <h3 class="up-title text-5xl"><?= e($st['title']) ?></h3>
              <p class="mt-3 text-lg font-bold text-brick"><?= e($st['sub']) ?></p>
              <p class="mt-4 max-w-[44ch] leading-relaxed"><?= e($st['text']) ?></p>
            </article>
          <?php endforeach; ?>
        </div>
        <div class="mt-6 flex gap-2" aria-hidden="true">
          <?php foreach ($stages as $i => $st): ?>
            <span data-story-dot class="h-1 flex-1 transition-colors <?= $i === 0 ? 'bg-navy' : 'bg-navy/20' ?>"></span>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="lg:col-span-7">
          <svg id="scene" viewBox="0 -30 560 470" class="mx-auto w-full max-w-xl" role="img" aria-label="Ilustrasi empat tahap laundry: pakaian diterima, dicuci, dikeringkan, dilipat">
          <defs><clipPath id="sClip"><circle cx="340" cy="260" r="60"/></clipPath></defs>
          <rect id="scene-bg" y="-30" width="560" height="470" fill="#112338" stroke="#112338" stroke-width="2"/>
          <circle id="scene-glow" cx="340" cy="260" r="158" fill="#234463" opacity=".68"/>

          <g id="s-heat" fill="none" stroke="#e0a31a" stroke-width="7" stroke-linecap="round">
            <path class="sh" transform="translate(285 64)" d="M0 0q-9-11 0-22t0-22t0-22"/>
            <path class="sh" transform="translate(340 64)" d="M0 0q-9-11 0-22t0-22t0-22"/>
            <path class="sh" transform="translate(395 64)" d="M0 0q-9-11 0-22t0-22t0-22"/>
          </g>

          <g id="s-machine">
            <rect x="230" y="70" width="220" height="340" rx="14" fill="#f5f6f2" stroke="#c5cbc4" stroke-width="3"/>
            <path d="M230 126h220" stroke="#c5cbc4" stroke-width="2.5"/>
            <circle cx="268" cy="98" r="12" fill="#f5f6f2" stroke="#c5cbc4" stroke-width="2.5"/>
            <rect x="300" y="86" width="100" height="24" rx="5" fill="#112338"/>
            <rect x="308" y="95" width="48" height="6" rx="2" fill="#e0a31a"/>
            <circle cx="340" cy="260" r="82" fill="#e0a31a" stroke="#c5cbc4" stroke-width="5"/>
            <circle cx="340" cy="260" r="68" fill="#112338" opacity=".92"/>
            <g clip-path="url(#sClip)">
              <rect id="s-water" x="270" y="250" width="140" height="80" fill="#2d4f73" opacity=".62"/>
              <g id="s-drum">
                <rect x="300" y="236" width="46" height="30" rx="7" fill="#b8372a"/>
                <circle cx="366" cy="278" r="17" fill="#e0a31a"/>
                <rect x="308" y="278" width="52" height="22" rx="7" fill="#2d4f73" transform="rotate(-20 334 289)"/>
              </g>
            </g>
          </g>

          <g id="s-bubbles" fill="#f5f6f2" stroke="#2d4f73" stroke-opacity=".5" stroke-width="1.8">
            <circle class="sb" cx="318" cy="240" r="8"/>
            <circle class="sb" cx="360" cy="228" r="6"/>
            <circle class="sb" cx="345" cy="270" r="10"/>
            <circle class="sb" cx="215" cy="200" r="9"/>
            <circle class="sb" cx="468" cy="230" r="7"/>
            <circle class="sb" cx="470" cy="330" r="11"/>
          </g>

          <g id="s-basket">
            <path d="M36 318h140l-14 84H50z" fill="#f5f6f2" stroke="#e0a31a" stroke-width="3" stroke-linejoin="round"/>
            <path d="M44 350h124M48 376h116" stroke="#c5cbc4" stroke-width="3"/>
          </g>
          <rect id="c1" x="52" y="290" width="44" height="28" rx="6" fill="#b8372a"/>
          <circle id="c2" cx="112" cy="298" r="16" fill="#f5f6f2" stroke="#c5cbc4" stroke-width="1.5"/>
          <rect id="c3" x="122" y="292" width="46" height="24" rx="6" fill="#2d4f73"/>

          <g id="s-stack">
            <rect x="200" y="350" width="150" height="36" rx="6" fill="#e0a31a"/>
            <rect x="212" y="316" width="126" height="36" rx="6" fill="#2d4f73"/>
            <rect x="226" y="282" width="98" height="36" rx="6" fill="#b8372a"/>
            <path d="M214 368h122M226 334h98M240 300h70" stroke="#f5f6f2" stroke-width="2.5" opacity=".55" stroke-linecap="round"/>
          </g>
          <g id="s-sparkles" fill="#e0a31a">
            <path class="ss" transform="translate(180 290)" d="M0-12 3-3 12 0 3 3 0 12-3 3-12 0-3-3Z"/>
            <path class="ss" transform="translate(372 320)" d="M0-10 2.5-2.5 10 0 2.5 2.5 0 10-2.5 2.5-10 0-2.5-2.5Z"/>
            <path class="ss" transform="translate(290 250)" d="M0-8 2-2 8 0 2 2 0 8-2 2-8 0-2-2Z"/>
          </g>
        </svg>
      </div>
    </div>
  </div>

  <!-- Mobile / reduced motion: daftar vertikal bersih -->
  <div class="story-list relative mx-auto max-w-6xl px-4 pb-16 pt-4 sm:px-6">
    <div class="story-vtrack pointer-events-none absolute bottom-16 left-1.5 top-7 w-0.5 bg-navy/15 sm:left-2.5" aria-hidden="true">
      <span data-story-vbar class="block h-full w-full origin-top scale-y-0 bg-brick"></span>
    </div>
    <ol class="divide-y divide-navy/30">
      <?php foreach ($stages as $st): ?>
        <li data-story-item class="grid gap-3 py-7 sm:grid-cols-[4rem_1fr]">
          <div class="flex items-center gap-3 sm:flex-col sm:items-start">
            <span class="up-title text-3xl text-brick"><?= e($st['num']) ?></span>
            <i data-lucide="<?= e($st['icon']) ?>" class="size-5"></i>
          </div>
          <div>
            <h3 class="up-title text-3xl"><?= e($st['title']) ?></h3>
            <p class="mt-1 font-bold"><?= e($st['sub']) ?></p>
            <p class="mt-2 leading-relaxed"><?= e($st['text']) ?></p>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<!-- KEUNGGULAN: daftar dua kolom di atas navy -->
<section id="keunggulan" class="up up-dark bg-navy text-offwhite up-sec">
  <div class="up-wrap">
    <div class="up-grid items-end">
      <h2 data-heading class="up-title up-h2 lg:col-span-8">Yang membedakan Laundro dari laundry biasa.</h2>
      <p class="max-w-[36ch] leading-relaxed lg:col-span-4">Fokus pada keterbukaan proses, ketepatan catatan, dan rasa tenang sejak pakaian diserahkan.</p>
    </div>
    <div class="up-body grid gap-x-8 sm:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($features as [, $icon, $featTitle, $featText]): ?>
        <div data-feature class="relative py-8">
          <span data-line class="absolute inset-x-0 top-0 h-0.5 origin-left bg-utility-yellow"></span>
          <i data-lucide="<?= e($icon) ?>" class="size-7 text-utility-yellow"></i>
          <h3 class="up-title mt-5 text-3xl"><?= e($featTitle) ?></h3>
          <p class="mt-3 leading-relaxed text-offwhite/85"><?= e($featText) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- FAQ -->
<section id="faq" class="bg-offwhite up-sec">
  <div class="up up-wrap up-grid">
    <div class="up-side lg:col-span-4">
      <h2 data-heading class="up-title up-h2">Pertanyaan yang sering ditanyakan</h2>
      <p class="mt-5 max-w-[40ch] leading-relaxed">Belum menemukan jawaban yang dicari? Tanyakan pada Laura lewat tombol di pojok layar atau hubungi admin lewat WhatsApp.</p>
      <a href="https://wa.me/<?= e($contact['whatsapp']) ?>" target="_blank" rel="noopener" class="up-btn mt-7 hover:bg-navy hover:text-offwhite">Chat WhatsApp</a>
    </div>
    <div class="border-t-4 border-navy lg:col-span-8">
      <?php foreach ($faqs as [$q, $a]): ?>
        <details class="group border-b border-navy">
          <summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-6 text-lg font-bold hover:text-brick [&::-webkit-details-marker]:hidden">
            <span><?= e($q) ?></span>
            <span aria-hidden="true" class="up-title text-4xl transition-transform group-open:rotate-45">+</span>
          </summary>
          <p class="max-w-[58ch] pb-6 leading-relaxed"><?= e($a) ?></p>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Tombol kembali ke atas (muncul setelah di-scroll, diatur landing.js) -->
<a id="to-top" href="#beranda" aria-label="Kembali ke atas" class="to-top invisible opacity-0">
  <i data-lucide="arrow-up" class="size-5"></i>
</a>

<div id="laura-teaser" class="laura-teaser" hidden>
  <button type="button" data-teaser-close aria-label="Tutup sapaan" class="laura-teaser-close">
    <i data-lucide="x" class="size-4"></i>
  </button>
  <p>Halo Kak! Bingung soal tarif atau lama pengerjaan? Tanya aku aja.</p>
  <div>
    <button type="button" data-teaser-ask="Daftar harga">Daftar harga</button>
    <button type="button" data-teaser-ask="Berapa lama selesai?">Lama selesai?</button>
  </div>
</div>

<button type="button" id="laura-open" aria-haspopup="dialog" aria-controls="laura" class="laura-fab">
  <span class="laura-fab-icon"><i data-lucide="bot" class="size-6"></i></span>
  <span class="text-left leading-tight">
    <strong class="block">Tanya Laura</strong>
    <small class="hidden sm:block">Asisten AI, siap bantu</small>
  </span>
</button>

<dialog id="laura" class="laura up" aria-labelledby="laura-title">
  <div class="flex items-center justify-between gap-4 bg-navy px-5 py-4 text-offwhite">
    <div>
      <h2 id="laura-title" class="up-title text-2xl">Laura · Asisten Laundro</h2>
      <p class="text-xs text-offwhite/80">Online · siap membantu </p>
    </div>
    <button type="button" id="laura-close" aria-label="Tutup chat" class="up-dark grid size-10 shrink-0 cursor-pointer place-items-center hover:text-utility-yellow">
      <i data-lucide="x" class="size-6"></i>
    </button>
  </div>

  <div id="chat-messages" aria-live="polite" class="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto p-5">
<div class="flex max-w-[92%] items-start gap-2.5 self-start">
        <span class="laura-avatar">L</span>
      <div class="laura-bot">Halo Kak! Aku Laura, asisten virtual Laundro. Mau tanya soal layanan, harga, estimasi waktu, atau cara lacak pesanan?</div>
    </div>
  </div>

  <div id="chat-chips" class="grid grid-cols-2 border-t border-navy">
    <?php foreach (['Daftar harga', 'Berapa lama selesai?', 'Cara lacak pesanan', 'Jam buka'] as $chip): ?>
      <button type="button" data-chip="<?= e($chip) ?>" class="cursor-pointer border-b border-navy/30 px-4 py-2.5 text-left text-sm font-bold odd:border-r hover:bg-utility-yellow"><?= e($chip) ?></button>
    <?php endforeach; ?>
  </div>

  <form id="chat-form" data-endpoint="<?= e(url('/chatbot.php')) ?>" class="flex gap-2 p-4">
    <input id="chat-input" type="text" maxlength="500" placeholder="Tulis pertanyaan Anda..." autocomplete="off" aria-label="Pertanyaan untuk Laura"
      required class="min-w-0 flex-1 border-2 border-navy bg-offwhite px-3 py-2 text-base">
    <button id="chat-send" type="submit" aria-label="Kirim pertanyaan" class="up-btn border-utility-yellow bg-utility-yellow text-navy hover:bg-offwhite">
      <i data-lucide="send" class="size-4"></i>
    </button>
  </form>

  <p class="px-4 pb-3 text-center text-xs">Jawaban AI dapat keliru. Untuk konfirmasi pasti, hubungi admin Laundro.</p>
</dialog>

<?php require __DIR__ . '/includes/footer.php'; ?>
