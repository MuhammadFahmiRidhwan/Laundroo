<?php
// Penutup halaman sesuai $layout: tutup <main>, footer, dan pemanggilan script.
// Untuk admin, $scripts = ['admin'] dst. memuat assets/dist/<nama>.js.
$layout = $layout ?? 'publik';
?>
<?php if ($layout === 'admin'): ?>
  </main>
    </div>
  </div>
  <script type="module" src="<?= url('/assets/dist/main.js') ?>"></script>
  <?php foreach (($scripts ?? []) as $s): ?>
    <script type="module" src="<?= url('/assets/dist/' . $s . '.js') ?>"></script>
  <?php endforeach; ?>
<?php elseif ($layout === 'publik'): ?>
  </main>
  <footer class="up up-dark mt-8 border-t-[3px] border-utility-yellow bg-navy text-offwhite">
    <div class="up-wrap grid gap-8 py-14 md:grid-cols-12">
      <div class="md:col-span-5">
        <p class="up-title text-5xl">Laundro</p>
        <p class="mt-3 max-w-[44ch] text-sm leading-relaxed">Perawatan pakaian yang tertata rapi: setiap pesanan tercatat dengan kode invoice, tarif jelas di awal, dan progres mudah dipantau.</p>
      </div>
      <div class="min-w-0 break-words md:col-span-4">
        <p class="font-bold text-utility-yellow">Outlet &amp; Jam</p>
        <p class="mt-4 text-sm leading-relaxed"><?= e(config('contact')['address']) ?></p>
        <p class="mt-2 font-mono text-xs"><?= e(config('contact')['hours']) ?></p>
      </div>
      <div class="min-w-0 break-words md:col-span-3">
        <p class="font-bold text-utility-yellow">Kontak</p>
        <ul class="mt-4 space-y-2.5 text-sm">
          <li><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', config('contact')['phone'])) ?>" class="hover:text-utility-yellow"><?= e(config('contact')['phone']) ?></a></li>
          <li><a href="mailto:<?= e(config('contact')['email']) ?>" class="hover:text-utility-yellow"><?= e(config('contact')['email']) ?></a></li>
          <li><a href="https://wa.me/<?= e(config('contact')['whatsapp']) ?>" target="_blank" rel="noopener" class="hover:text-utility-yellow">Chat WhatsApp</a></li>
        </ul>
      </div>
    </div>
    <div class="border-t border-offwhite/25">
      <p class="up-wrap pt-5 pb-5 text-xs">© <?= date('Y') ?> Laundro. Seluruh hak cipta dilindungi.</p>
    </div>
  </footer>
  <script type="module" src="<?= url('/assets/dist/main.js') ?>"></script>
<?php elseif ($layout === 'auth'): ?>
      </div>
    </div>
  </main>
  <script type="module" src="<?= url('/assets/dist/main.js') ?>"></script>
<?php elseif ($layout === 'landing'): ?>
  </main>
  <footer id="kontak" class="up up-dark bg-navy text-offwhite">
    <div class="up-wrap grid gap-8 py-14 md:grid-cols-12">
      <div class="md:col-span-5">
        <p class="up-title text-5xl">Laundro</p>
        <p class="mt-3 max-w-[44ch] text-sm leading-relaxed">Perawatan pakaian yang tertata rapi: setiap pesanan tercatat dengan kode invoice, tarif jelas di awal, dan progres mudah dipantau.</p>
      </div>
      <div class="min-w-0 break-words md:col-span-4">
        <p class="font-bold text-utility-yellow">Outlet &amp; Jam</p>
        <p class="mt-4 text-sm leading-relaxed"><?= e(config('contact')['address']) ?></p>
        <p class="mt-2 font-mono text-xs"><?= e(config('contact')['hours']) ?></p>
      </div>
      <div class="min-w-0 break-words md:col-span-3">
        <p class="font-bold text-utility-yellow">Kontak</p>
        <ul class="mt-4 space-y-2.5 text-sm">
          <li><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', config('contact')['phone'])) ?>" class="hover:text-utility-yellow"><?= e(config('contact')['phone']) ?></a></li>
          <li><a href="mailto:<?= e(config('contact')['email']) ?>" class="hover:text-utility-yellow"><?= e(config('contact')['email']) ?></a></li>
          <li><a href="https://wa.me/<?= e(config('contact')['whatsapp']) ?>" target="_blank" rel="noopener" class="hover:text-utility-yellow">Chat WhatsApp</a></li>
        </ul>
      </div>
    </div>
    <div class="border-t border-offwhite/25">
      <p class="up-wrap pt-5 pb-36 text-xs sm:pb-6">© <?= date('Y') ?> Laundro. Seluruh hak cipta dilindungi.</p>
    </div>
  </footer>
  <script type="module" src="<?= url('/assets/dist/landing.js') ?>"></script>
<?php endif; ?>
</body>

</html>
