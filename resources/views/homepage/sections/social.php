<?php
$config = is_array($section['config'] ?? null) ? $section['config'] : [];
$links = [
    'Discord' => $config['discord_url'] ?? '',
    'YouTube' => $config['youtube_url'] ?? '',
    'Instagram' => $config['instagram_url'] ?? '',
    'TikTok' => $config['tiktok_url'] ?? '',
    'X' => $config['x_url'] ?? '',
];
$links = array_filter($links, static fn (mixed $url): bool => is_string($url) && trim($url) !== '');
if ($links === []) {
    return;
}
?>
<section class="home-section">
  <div class="container">
    <?= $this->render('homepage.section-heading', ['eyebrow' => 'Sosyal', 'title' => (string) ($config['title'] ?? '')]) ?>
    <div class="ui-cluster">
      <?php foreach ($links as $label => $url): ?>
        <?= $this->render('components.ui.button', ['label' => $label, 'href' => (string) $url, 'variant' => 'secondary']) ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>