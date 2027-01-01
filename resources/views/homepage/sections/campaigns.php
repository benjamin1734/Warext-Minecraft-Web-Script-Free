<?php
$config = is_array($section['config'] ?? null) ? $section['config'] : [];
$data = is_array($section['data'] ?? null) ? $section['data'] : [];
$rows = is_array($data['campaigns'] ?? null) ? $data['campaigns'] : [];
$campaignImage = trim((string) ($config['showcase_image_url'] ?? ''));
if ($campaignImage === '') {
    $campaignImage = '/assets/illustrations/active-event-mining-v1.webp';
}
?>
<section class="home-section">
  <div class="container">
    <?= $this->render('homepage.section-heading', [
        'eyebrow' => 'Kampanya',
        'title' => (string) ($config['title'] ?? ''),
    ]) ?>
    <div class="home-campaign-grid">
      <?php foreach ($rows as $row):
          $discountType = (string) ($row['discount_type'] ?? '');
          $discountValue = max(0, (int) ($row['discount_value'] ?? 0));
          $discountLabel = match ($discountType) {
              'percent' => rtrim(rtrim(number_format($discountValue / 100, 2, ',', '.'), '0'), ',') . '% indirim',
              'fixed' => 'Sabit tutar indirimi',
              'price_override' => 'Özel fiyat',
              default => 'Kampanya fırsatı',
          };
      ?>
        <article class="home-campaign-card">
          <a class="home-campaign-card__visual" href="/magaza">
            <img class="home-campaign-card__image" src="<?= htmlspecialchars($campaignImage, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy" decoding="async">
            <span class="home-campaign-card__shade" aria-hidden="true"></span>
            <span class="home-campaign-card__content">
              <span class="home-campaign-card__badge"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t380eeafb735a', 'Aktif kampanya'), ENT_QUOTES, 'UTF-8') ?></span>
              <strong class="home-campaign-card__title"><?= htmlspecialchars((string) ($row['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
              <span class="home-campaign-card__discount"><?= htmlspecialchars($discountLabel, ENT_QUOTES, 'UTF-8') ?></span>
            </span>
          </a>
          <div class="home-campaign-card__footer">
            <a class="home-campaign-card__action" href="/magaza">Mağazayı gör <span aria-hidden="true">→</span></a>
          </div>
        </article>
      <?php endforeach; ?>
      <?php if ($rows === []): ?>
        <p class="ui-text-muted"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t9717f6723614', 'Şu anda aktif kampanya yok.'), ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>
    </div>
  </div>
</section>
