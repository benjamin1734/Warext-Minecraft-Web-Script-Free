<?php
use Warext\MinecraftWeb\View\Media\Artwork;
$useDefaultCompositionZones = ($useDefaultCompositionZones ?? false) === true;

// Nameless renders the configurable global carousel as its sole hero.
if (($theme['key'] ?? '') === 'nameless-revamp') {
    return;
}

$config = is_array($section['config'] ?? null) ? $section['config'] : [];
$data = is_array($section['data'] ?? null) ? $section['data'] : [];
$variant = (string) ($section['variant'] ?? 'split');
$themeKey = (string) ($theme['key'] ?? '');
$bg = Artwork::hero($themeKey, (string) ($config['background_image'] ?? ''));
$server = is_array($data['server'] ?? null) ? $data['server'] : null;
$approvedDefaultHero = $themeKey === 'default' && ($useDefaultCompositionZones ?? false) === true;
$hasServerAddress = $server !== null && trim((string) ($server['address'] ?? '')) !== '';
$showServerWidget = ($config['server_widget'] ?? false) === true
    && $hasServerAddress;
if ($approvedDefaultHero) {
    $showServerWidget = true;
    $healthState = (string) ($server['health_status'] ?? 'unknown');
    $healthState = in_array($healthState, ['online', 'offline'], true) ? $healthState : 'unknown';
    $serverStatus = [
        'name' => (string) ($server['name'] ?? 'Minecraft'),
        'state' => $healthState,
        'label' => !$hasServerAddress
            ? 'Sunucu ayarlanmadı'
            : ($healthState === 'online' ? 'Çevrimiçi' : ($healthState === 'offline' ? 'Çevrimdışı' : 'Durum bilinmiyor')),
        'online_players' => $hasServerAddress && $healthState === 'online' && is_numeric($server['online_players'] ?? null)
            ? max(0, (int) $server['online_players'])
            : null,
        'max_players' => $hasServerAddress && $healthState === 'online' && is_numeric($server['max_players'] ?? null)
            ? max(0, (int) $server['max_players'])
            : null,
        'latency_ms' => $hasServerAddress && is_numeric($server['last_latency_ms'] ?? null)
            ? max(0, (int) $server['last_latency_ms'])
            : null,
        'checked_at' => (string) ($server['last_checked_at'] ?? ''),
    ];
}
$cta1Label = is_string($config['cta1_label'] ?? null) ? trim((string) $config['cta1_label']) : '';
$cta1Url = is_string($config['cta1_url'] ?? null) ? trim((string) $config['cta1_url']) : '';
$defaultServerCta = $approvedDefaultHero
    && in_array(mb_strtolower($cta1Label, 'UTF-8'), ['mağazayı keşfet', 'magazayi kesfet', 'sunucuya katıl', 'sunucuya katil'], true)
    && in_array($cta1Url, ['/magaza', '/sunucu'], true);
$joinAction = ($approvedDefaultHero && $hasServerAddress && $defaultServerCta)
    || (in_array(mb_strtolower($cta1Label, 'UTF-8'), ['sunucuya katıl', 'sunucuya katil'], true)
    && $cta1Url === '/magaza'
    && $hasServerAddress);
$cta1DisplayLabel = $cta1Label;
$cta1DisplayUrl = $cta1Url;
if ($defaultServerCta) {
    $cta1DisplayLabel = $hasServerAddress ? 'Sunucuya Katıl' : 'Sunucu Bilgilerini Gör';
    $cta1DisplayUrl = '/sunucu';
} elseif (in_array(mb_strtolower($cta1Label, 'UTF-8'), ['sunucuya katıl', 'sunucuya katil'], true)
    && $cta1Url === '/magaza'
    && !$hasServerAddress) {
    $cta1DisplayLabel = 'Mağazayı Keşfet';
}
$title = (string) ($config['title'] ?? '');
$highlightDefaultHeadline = $themeKey === 'default' && $title === 'Yeni dünyalara bağlan.';
$heroMetrics = [];
if ($approvedDefaultHero && $hasServerAddress) {
    if (is_numeric($serverStatus['online_players'] ?? null)) {
        $heroMetrics[] = [
            'value' => number_format((int) $serverStatus['online_players'], 0, ',', '.'),
            'label' => 'Aktif Oyuncu',
            'icon' => 'users',
        ];
    }
    if (is_numeric($serverStatus['max_players'] ?? null) && (int) $serverStatus['max_players'] > 0) {
        $heroMetrics[] = [
            'value' => number_format((int) $serverStatus['max_players'], 0, ',', '.'),
            'label' => 'Oyuncu Kapasitesi',
            'icon' => 'package',
        ];
    }
    $healthLabel = match ($healthState) {
        'online' => 'Çevrimiçi',
        'offline' => 'Çevrimdışı',
        default => 'Ölçüm Bekleniyor',
    };
    $heroMetrics[] = [
        'value' => $healthLabel,
        'label' => 'Sunucu Durumu',
        'icon' => 'shield',
    ];
    if (count($heroMetrics) < 3 && is_numeric($serverStatus['latency_ms'] ?? null)) {
        $heroMetrics[] = [
            'value' => number_format((int) $serverStatus['latency_ms'], 0, ',', '.') . ' ms',
            'label' => 'Gecikme',
            'icon' => 'server',
        ];
    }
}
?>
<section class="home-section home-hero home-hero--<?= htmlspecialchars($variant, ENT_QUOTES, 'UTF-8') ?><?= !$showServerWidget ? ' home-hero--no-server' : '' ?>"
         <?= $useDefaultCompositionZones ? 'data-design="approved-home-v3"' : '' ?>
         data-overlay="<?= htmlspecialchars((string) ($config['overlay'] ?? 'soft'), ENT_QUOTES, 'UTF-8') ?>"
         data-align="<?= htmlspecialchars((string) ($config['alignment'] ?? 'left'), ENT_QUOTES, 'UTF-8') ?>"
         data-focal="<?= htmlspecialchars((string) ($config['focal_point'] ?? 'center'), ENT_QUOTES, 'UTF-8') ?>"
         style="--home-hero-min:<?= (int) ($config['min_height'] ?? 520) ?>px">
  <?php if ($bg !== ''): ?>
    <img class="home-hero__background" src="<?= htmlspecialchars($bg, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="eager" fetchpriority="high" decoding="sync">
  <?php endif; ?>
  <div class="container home-hero__grid">
    <div class="home-hero__copy">
      <div class="eyebrow"><?= htmlspecialchars((string) ($config['eyebrow'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
      <h1><?php if ($highlightDefaultHeadline): ?><span class="home-hero__headline-firstline">Yeni dünyalara</span><strong>bağlan</strong><?php else: ?><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?><?php endif; ?></h1>
      <p><?= htmlspecialchars((string) ($config['subtitle'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
      <div class="ui-cluster">
        <?php if ($defaultServerCta || (!empty($config['cta1_label']) && !empty($config['cta1_url']))): ?>
          <?php if ($joinAction): ?>
            <button class="ui-button ui-button--primary" type="button" data-copy-ip="<?= htmlspecialchars((string) $server['address'], ENT_QUOTES, 'UTF-8') ?>" data-copy-label="Sunucuya Katıl" aria-label="Sunucuya Katıl — IP adresini kopyala">
              <svg class="ui-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"></path></svg>
              <span><?= htmlspecialchars($cta1DisplayLabel, ENT_QUOTES, 'UTF-8') ?></span>
              <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?>
            </button>
          <?php else: ?>
            <?= $this->render('components.ui.button', ['label' => $cta1DisplayLabel, 'href' => $cta1DisplayUrl, 'variant' => 'primary', 'icon' => 'arrow-right']) ?>
          <?php endif; ?>
        <?php endif; ?>
        <?php if ($useDefaultCompositionZones && $hasServerAddress): ?>
          <?= $this->render('components.ui.copy-ip-button', ['ip' => (string) $server['address'], 'label' => 'IP Adresini Kopyala']) ?>
        <?php elseif ($approvedDefaultHero): ?>
          <div class="home-hero__ip-placeholder" role="status">
            <?= $this->render('components.ui.icon', ['name' => 'copy']) ?>
            <span><small>Sunucu IP Adresi</small><strong>Henüz ayarlanmadı</strong></span>
          </div>
        <?php elseif (!empty($config['cta2_label']) && !empty($config['cta2_url'])): ?>
          <?= $this->render('components.ui.button', ['label' => (string) $config['cta2_label'], 'href' => (string) $config['cta2_url'], 'variant' => 'secondary']) ?>
        <?php endif; ?>
      </div>
      <?php if ($heroMetrics !== []): ?>
        <div class="home-hero__metrics" aria-label="Topluluk özeti">
          <?php foreach ($heroMetrics as $metric): ?>
            <div class="home-hero__metric">
              <span class="home-hero__metric-icon" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => $metric['icon']]) ?></span>
              <span class="home-hero__metric-copy">
                <strong><?= htmlspecialchars($metric['value'], ENT_QUOTES, 'UTF-8') ?></strong>
                <span><?= htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8') ?></span>
              </span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <?php if ($showServerWidget): ?>
      <div class="home-hero__aside">
        <?= $this->render('components.server-status', get_defined_vars()) ?>
        <?php if (!empty($server['address']) && !$useDefaultCompositionZones): ?>
          <div class="home-hero__ip"><?= $this->render('components.ui.copy-ip-button', ['ip' => (string) $server['address'], 'label' => 'IP Adresini Kopyala']) ?></div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
