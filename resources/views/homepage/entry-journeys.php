<?php
declare(strict_types=1);

// Routes are existing application modules. No synthetic server/player metrics are displayed.
$journeys = [
    ['href' => '/magaza', 'icon' => 'package', 'eyebrow' => 'MAĞAZA', 'title' => 'Ürünleri Keşfet', 'description' => 'Paketler ve sunucu içerikleri'],
    ['href' => '/sunucu', 'icon' => 'server', 'eyebrow' => 'SUNUCULAR', 'title' => 'Sunucuları Keşfet', 'description' => 'Topluluğun açık sunucularını incele'],
    ['href' => '/uyeler', 'icon' => 'users', 'eyebrow' => 'TOPLULUK', 'title' => 'Üyeleri Keşfet', 'description' => 'Topluluğa katılan oyuncuları bul'],
    ['href' => '/haberler', 'icon' => 'file-text', 'eyebrow' => 'HABERLER', 'title' => 'Son Haberler', 'description' => 'Sunucu ve topluluk gelişmelerini takip et'],
];
?>
<section class="home-entry" aria-label="Hızlı erişim">
  <div class="container">
    <div class="home-entry__label"><span class="home-entry__line" aria-hidden="true"></span><strong>SUNUCUDA YOLCULUĞUN</strong><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.tabb991e4f0ef', 'Bir sonraki adımını seç'), ENT_QUOTES, 'UTF-8') ?></span></div>
    <nav class="home-entry__grid" aria-label="Popüler bölümler">
      <?php foreach ($journeys as $journey): ?>
        <a class="home-entry__item" href="<?= htmlspecialchars($journey['href'], ENT_QUOTES, 'UTF-8') ?>">
          <span class="home-entry__icon" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => $journey['icon']]) ?></span>
          <span class="home-entry__copy">
            <small><?= htmlspecialchars($journey['eyebrow'], ENT_QUOTES, 'UTF-8') ?></small>
            <strong><?= htmlspecialchars($journey['title'], ENT_QUOTES, 'UTF-8') ?></strong>
            <span><?= htmlspecialchars($journey['description'], ENT_QUOTES, 'UTF-8') ?></span>
          </span>
          <span class="home-entry__arrow" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>
</section>
