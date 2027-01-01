<?php
$groupLabels = [
    'appearance' => 'Site Kimliği & Marka',
    'registration' => 'Kayıt & Üyelik',
    'security' => 'Güvenlik & Oturum',
    'social' => 'Sosyal Medya & Discord',
    'minecraft' => 'Minecraft',
    'store' => 'Mağaza',
    'wallet' => 'Cüzdan & Transfer',
    'cloudflare' => 'Cloudflare / Proxy',
    'admin' => 'Yönetim & Loglar',
];
$groupDescriptions = [
    'appearance' => 'Site adı, kısa marka, slogan, logo, favicon ve sunucu kutusu ikonunu tüm temalardan bağımsız yönetin.',
    'registration' => 'Üye kaydı, e-posta doğrulama politikası ve kullanım şartı onaylarını yapılandırın.',
    'security' => 'Giriş deneme limitleri ve kalıcı oturum ("Beni hatırla") süresini belirleyin.',
    'social' => 'Discord davet bağlantısı, sunucu ID’si ve alt bilgi sosyal medya linklerini ekleyin.',
    'minecraft' => 'Sunucu durum etiketi ve genel Minecraft sunucu görünüm metnini ayarlayın.',
    'store' => 'Yeni mağaza siparişlerine uygulanacak vergi/KDV oranını yapılandırın.',
    'wallet' => 'Oyuncular arası cüzdan transferi, hesap yaşı ve günlük limit kurallarını belirleyin.',
    'cloudflare' => 'Ters proxy ve Cloudflare gerçek ziyaretçi IP başlıkları için güvenilen CIDR ağlarını tanımlayın.',
    'admin' => 'Yönetim paneli özet kayıt sayısı ve uygulama log görüntüleme limitini ayarlayın.',
];
$groupIcons = [
    'appearance' => 'sparkles',
    'registration' => 'users',
    'security' => 'lock',
    'social' => 'discord',
    'minecraft' => 'server',
    'store' => 'cart',
    'wallet' => 'wallet',
    'cloudflare' => 'shield',
    'admin' => 'file-text',
];
$keyLabels = [
    'enabled' => 'Etkin',
    'email_verification' => 'E-posta doğrulama',
    'terms_required' => 'Koşullar zorunlu',
    'login_max_attempts' => 'Maksimum giriş denemesi',
    'login_window_seconds' => 'Giriş pencere süresi (sn)',
    'remember_days' => 'Beni hatırla günü',
    'site_name' => 'Tam site adı',
    'brand_short' => 'Kısa marka adı',
    'tagline' => 'Site sloganı (alt bilgi & SEO)',
    'server_ip' => 'Sunucu IP adresi (%server_ip%)',
    'server_version' => 'Sunucu sürüm aralığı (%server_version%)',
    'logo_url' => 'Site logosu (%logo%)',
    'favicon_url' => 'Site simgesi / Favicon (%favicon%)',
    'server_icon_url' => 'Sunucu kutusu logosu',
    'hero_title' => 'Hero başlığı',
    'hero_text' => 'Hero metni',
    'status_label' => 'Sunucu durum etiketi',
    'dashboard_recent_limit' => 'Dashboard son kayıt limiti',
    'log_view_limit' => 'Log görüntüleme limiti',
    'discord_url' => 'Discord davet bağlantısı',
    'discord_guild_id' => 'Discord sunucu ID’si',
    'facebook_url' => 'Facebook bağlantısı',
    'twitter_url' => 'X / Twitter bağlantısı',
    'youtube_url' => 'YouTube bağlantısı',
    'instagram_url' => 'Instagram bağlantısı',
    'tiktok_url' => 'TikTok bağlantısı',
    'tax_rate_percent' => 'KDV oranı (%)',
    'transfer_enabled' => 'Oyuncular arası bakiye transferi',
    'transfer_min_age_hours' => 'Transfer için hesap yaşı (saat)',
    'transfer_daily_count' => 'Günlük transfer adedi (0 = sınırsız)',
    'transfer_daily_amount_minor' => 'Günlük transfer tutarı, kuruş (0 = sınırsız)',
    'gift_cards_enabled' => 'Hediye kartı kullanımı',
    'trusted_proxy_cidrs' => 'Güvenilen proxy IP ağları (CIDR)',
];
$orderedGroups = [];
foreach (array_keys($groupLabels) as $preferredGroup) {
    if (isset($settings[$preferredGroup]) && is_array($settings[$preferredGroup])) {
        $orderedGroups[$preferredGroup] = $settings[$preferredGroup];
    }
}
foreach ($settings as $g => $vals) {
    if (!isset($orderedGroups[$g]) && is_array($vals)) {
        $orderedGroups[$g] = $vals;
    }
}

$enabledModules = 0;
foreach ($modules as $module) {
    if ((int) ($module['enabled'] ?? 0) === 1) {
        $enabledModules++;
    }
}
$moduleLabels = [
    'auth' => 'Hesaplar ve yetkiler',
    'minecraft' => 'Minecraft sunucu sistemi',
    'store' => 'Mağaza ve siparişler',
    'player_marketplace' => 'Oyuncu pazarı',
    'wallet' => 'Cüzdan ve hediye kartları',
    'gamification' => 'Oyunlar ve ödüller',
    'content' => 'Haberler ve sayfalar',
    'forum' => 'Forum ve öneriler',
    'support' => 'Destek sistemi',
    'applications_vote' => 'Başvurular ve oy',
    'notifications' => 'Bildirimler',
    'api' => 'Dış API',
    'payments' => 'Ödeme yöntemleri',
    'inventory' => 'Oyuncu envanteri',
    'integrations' => 'Harici entegrasyonlar',
    'messages' => 'Özel mesajlar',
];
$adminPermissions = is_array($adminPermissions ?? null) ? $adminPermissions : [];
$validTabs = array_merge(array_keys($orderedGroups), ['modules']);
$requestedTab = is_string($_GET['tab'] ?? null) ? trim((string) $_GET['tab']) : '';
$activeTab = in_array($requestedTab, $validTabs, true) ? $requestedTab : (isset($orderedGroups['appearance']) ? 'appearance' : (string) ($validTabs[0] ?? 'modules'));
?>
<section class="admin-section admin-settings-v3">
  <header class="admin-crud-page__head">
    <div>
      <div class="eyebrow">SİSTEM YAPILANDIRMASI</div>
      <h1>Sistem ve Modül Ayarları</h1>
      <p>Kategorilere ayrılmış güvenli ayar alanları. Her kategori kendi içinde bağımsız kaydedilir; secret ve .env değerleri bu formda yer almaz.</p>
    </div>
    <span><?= $enabledModules ?>/<?= count($modules) ?> modül aktif</span>
  </header>

  <section class="admin-settings-tools" aria-label="Ayar bul ve yönetim alanlarına git">
    <label for="admin-settings-search">Ayar ara</label>
    <input id="admin-settings-search" type="search" placeholder="Örn. logo, e-posta, Discord, vergi, proxy" autocomplete="off" data-admin-settings-search>
    <p data-admin-settings-results aria-live="polite">Soldaki listeden kategori seçebilir veya tüm ayarlarda arama yapabilirsiniz.</p>
    <nav aria-label="Yönetim alanlarına hızlı bağlantılar">
      <?php foreach ([
          ['Güvenlik ve Turnstile', '/admin/security', 'shield', ['security.turnstile.manage'], 'turnstile captcha cloudflare bot güvenlik güvenlik doğrulama'],
          ['Kullanıcı yönetimi', '/admin/users', 'users', ['users.view'], 'kullanıcı kullanıcılar oyuncu üye hesap user users player account'],
          ['Entegrasyonlar', '/admin/integrations', 'external-link', ['integrations.view'], 'entegrasyon bağlantı discord oauth authme webhook'],
          ['Ana sayfa düzeni', '/admin/homepage', 'folder', ['homepage.manage'], 'ana sayfa düzen içerik hero'],
          ['Tema ve görünüm', '/admin/themes', 'sparkles', ['themes.view'], 'tema görünüm renk tasarım theme'],
          ['Haber ve duyurular', '/admin/content', 'file-text', ['content.view'], 'haber duyuru makale içerik'],
      ] as [$label, $href, $icon, $requiredPermissions, $searchTerms]):
          if (!array_filter($requiredPermissions, fn(string $permission): bool => ($adminPermissions[$permission] ?? false) === true)) {
              continue;
          }
      ?>
        <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" data-admin-settings-shortcut data-search-terms="<?= htmlspecialchars($searchTerms, ENT_QUOTES, 'UTF-8') ?>"><?= $this->render('components.ui.icon', ['name' => $icon]) ?><span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span></a>
      <?php endforeach; ?>
    </nav>
  </section>

  <?php if (!empty($message)): ?><?= $this->render('components.ui.feedback', ['kind' => 'alert', 'variant' => 'success', 'title' => 'Ayarlar kaydedildi', 'message' => (string) $message]) ?><?php endif; ?>
  <?php if (!empty($error)): ?><?= $this->render('components.ui.feedback', ['kind' => 'alert', 'variant' => 'danger', 'title' => 'Ayarlar kaydedilemedi', 'message' => (string) $error]) ?><?php endif; ?>

  <div class="admin-settings-workspace" data-settings-tabs data-active-tab="<?= htmlspecialchars($activeTab, ENT_QUOTES, 'UTF-8') ?>">
    <aside class="admin-settings-nav admin-crud-card" aria-label="Ayar kategorileri">
      <div class="admin-settings-nav__head">
        <div class="eyebrow">KATEGORİLER</div>
        <strong>Ayar Grupları</strong>
      </div>
      <div class="admin-settings-nav__list" role="tablist" aria-orientation="vertical">
        <?php foreach ($orderedGroups as $group => $values): ?>
          <button
            type="button"
            role="tab"
            class="admin-settings-nav__item<?= $group === $activeTab ? ' is-active' : '' ?>"
            data-settings-tab="<?= htmlspecialchars((string) $group, ENT_QUOTES, 'UTF-8') ?>"
            aria-selected="<?= $group === $activeTab ? 'true' : 'false' ?>"
            aria-controls="admin-settings-group-<?= htmlspecialchars((string) $group, ENT_QUOTES, 'UTF-8') ?>"
          >
            <span class="admin-settings-nav__icon" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => $groupIcons[(string) $group] ?? 'info']) ?></span>
            <span class="admin-settings-nav__label"><?= htmlspecialchars($groupLabels[(string) $group] ?? (string) $group, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="admin-settings-nav__count"><?= count($values) ?></span>
          </button>
        <?php endforeach; ?>
        <button
          type="button"
          role="tab"
          class="admin-settings-nav__item<?= $activeTab === 'modules' ? ' is-active' : '' ?>"
          data-settings-tab="modules"
          aria-selected="<?= $activeTab === 'modules' ? 'true' : 'false' ?>"
          aria-controls="admin-settings-group-modules"
        >
          <span class="admin-settings-nav__icon" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => 'layers']) ?></span>
          <span class="admin-settings-nav__label">Modül Denetimi</span>
          <span class="admin-settings-nav__count"><?= count($modules) ?></span>
        </button>
      </div>
      <div class="admin-settings-v3__security-note admin-settings-nav__note">
        <span aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => 'shield']) ?></span>
        <div>
          <strong>Secretlar ayrıştırılmıştır</strong>
          <small>Ödeme ve webhook secretları <a href="/admin/payments">Ödemeler</a> ile <a href="/admin/integrations">Entegrasyonlar</a> alanındadır.</small>
        </div>
      </div>
    </aside>

    <div class="admin-settings-panels">
      <?php foreach ($orderedGroups as $group => $values):
          $isAppearance = $group === 'appearance';
          $mediaKeys = [
              'logo_url' => 'Site üst menüsü, alt bilgi ve yönetim panelinde kullanılacak tek logo. Sürükle-bırak ile yükleyebilirsin.',
              'favicon_url' => 'Tarayıcı sekmesi ikonu ve webmanifest simgesi (%favicon%).',
              'server_icon_url' => 'Karşılama/sunucu durum kartında görünen simge.',
          ];
          $buildField = static function (string $group, string $key, mixed $value) use ($keyLabels): array {
              $field = [
                  'name' => $group . '__' . $key,
                  'label' => $keyLabels[$key] ?? $key,
                  'value' => (string) $value,
              ];
              if ($group === 'appearance' && $key === 'server_ip') {
                  $field['type'] = 'text';
                  $field['placeholder'] = 'play.sunucun.com';
                  $field['help'] = 'Slider alanındaki "Hemen Oyna" kopyalama düğmesinde ve %server_ip% yer tutucusunda gösterilir.';
              } elseif ($group === 'appearance' && $key === 'server_version') {
                  $field['type'] = 'text';
                  $field['placeholder'] = '1.16.5 - 1.21.4';
                  $field['help'] = '"Hemen Oyna" bölümünün yanında sunucu sürüm aralığı olarak görünür (%server_version%).';
              } elseif ($group === 'store' && $key === 'tax_rate_percent') {
                  $field['type'] = 'number';
                  $field['min'] = 0;
                  $field['max'] = 100;
                  $field['help'] = 'Yeni mağaza siparişlerinde indirim sonrası tutara uygulanır. Varsayılan tasarım oranı %20’dir; sunucunun vergi uygulamasına göre düzenle.';
              } elseif ($group === 'social' && $key === 'discord_guild_id') {
                  $field['type'] = 'text';
                  $field['placeholder'] = 'Örnek: 123456789012345678';
                  $field['help'] = 'Discord sunucu kimliğidir (17–20 rakam). Geliştirici Modu’nu açıp sunucuya sağ tıklayarak Kimliği Kopyala seçeneğini kullan.';
              } elseif ($group === 'social') {
                  $field['type'] = 'url';
                  $field['placeholder'] = 'https://discord.gg/...';
                  $field['help'] = $key === 'discord_url'
                      ? 'Discord davet bağlantısı. Ana sayfadaki Discord’a Katıl bağlantısı burada belirlenir.'
                      : 'Footer sosyal bağlantılarında görünür. Yalnızca geçerli HTTPS adresleri kaydedilir; boş bırakılan bağlantılar gösterilmez.';
              } elseif ($group === 'cloudflare') {
                  $field['type'] = 'textarea';
                  $field['help'] = 'Yalnızca Cloudflare veya ters proxy sunucunuzun gerçek IP aralıklarını girin (CIDR; satır, virgül veya boşlukla ayırın). Bu aralıklardan gelen isteklerde CF-Connecting-IP okunur. Boş bırakılırsa proxy başlıkları dikkate alınmaz.';
              } elseif ($group === 'registration' && $key === 'email_verification') {
                  $field['type'] = 'select';
                  $field['options'] = [
                      'disabled' => 'Kapalı',
                      'optional' => 'İsteğe Bağlı',
                      'required' => 'Zorunlu',
                  ];
                  if (!array_key_exists((string) $value, $field['options'])) {
                      $field['value'] = 'optional';
                  }
                  $field['help'] = 'Yeni kayıtlarda e-posta doğrulamasının kapalı, isteğe bağlı veya zorunlu olup olmadığını belirler.';
              } elseif (
                  ($group === 'registration' && in_array($key, ['enabled', 'terms_required'], true))
                  || ($group === 'wallet' && in_array($key, ['transfer_enabled', 'gift_cards_enabled'], true))
              ) {
                  $field['type'] = 'select';
                  $field['options'] = ['1' => 'Açık', '0' => 'Kapalı'];
                  $field['help'] = 'Kaydedildiğinde özellik sunucu tarafında da açılır veya kapatılır.';
              } elseif ($group === 'wallet' && $key === 'transfer_min_age_hours') {
                  $field['type'] = 'number';
                  $field['min'] = 0;
                  $field['max'] = 8760;
                  $field['help'] = 'Yeni hesaplar transfer yapamaz. 0 değeri hesap yaşı şartını kaldırır. Varsayılan 72 saat.';
              } elseif ($group === 'wallet' && $key === 'transfer_daily_count') {
                  $field['type'] = 'number';
                  $field['min'] = 0;
                  $field['max'] = 1000;
                  $field['help'] = 'Gönderen hesap başına UTC gününde izin verilen transfer adedi. 0 sınırsızdır.';
              } elseif ($group === 'wallet' && $key === 'transfer_daily_amount_minor') {
                  $field['type'] = 'number';
                  $field['min'] = 0;
                  $field['max'] = 1000000000;
                  $field['help'] = 'Gönderen hesap başına günlük üst sınır kuruş cinsindendir; 1.000.000 = 10.000,00 ₺. 0 sınırsızdır.';
              } elseif (in_array($group, ['security', 'admin'], true)) {
                  $field['type'] = 'number';
                  $field['min'] = 1;
                  $field['max'] = 86400;
              }
              return $field;
          };
      ?>
        <section
          id="admin-settings-group-<?= htmlspecialchars((string) $group, ENT_QUOTES, 'UTF-8') ?>"
          class="admin-settings-panel admin-crud-card"
          role="tabpanel"
          data-settings-panel="<?= htmlspecialchars((string) $group, ENT_QUOTES, 'UTF-8') ?>"
          data-admin-settings-group
          <?= $group === $activeTab ? '' : ' hidden' ?>
        >
          <div class="admin-settings-panel__head">
            <div>
              <div class="eyebrow">AYAR KATEGORİSİ</div>
              <h2><?= htmlspecialchars($groupLabels[(string) $group] ?? (string) $group, ENT_QUOTES, 'UTF-8') ?></h2>
              <?php if (isset($groupDescriptions[(string) $group])): ?>
                <p><?= htmlspecialchars($groupDescriptions[(string) $group], ENT_QUOTES, 'UTF-8') ?></p>
              <?php endif; ?>
            </div>
            <span class="badge-label"><?= count($values) ?> ayar</span>
          </div>

          <form class="admin-settings-panel__form" method="post" action="/admin/settings?tab=<?= rawurlencode((string) $group) ?>" data-admin-form>
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">

            <?php if ($isAppearance): ?>
              <p class="notice" style="margin:0 0 14px;">Bu ayarlar <strong>tüm temalardan bağımsız</strong> olarak sistem genelinde geçerlidir. Tema görünümlerinde ve özel sayfalarda <code>%logo%</code>, <code>%favicon%</code>, <code>%site_name%</code>, <code>%brand_short%</code>, <code>%tagline%</code>, <code>%server_ip%</code>, <code>%server_version%</code> ve <code>%server_name%</code> yer tutucularını kullanabilirsin.</p>
              <div class="admin-settings-v3__fields">
                <?php foreach ($values as $key => $value): if (isset($mediaKeys[(string) $key])) continue; ?>
                  <?= $this->render('components.admin.form-field', $buildField((string) $group, (string) $key, $value)) ?>
                <?php endforeach; ?>
              </div>
              <div class="admin-settings-media-section">
                <div class="eyebrow">GÖRSELLER & İKONLAR</div>
                <div class="admin-settings-media-grid">
                  <?php foreach ($values as $key => $value): if (!isset($mediaKeys[(string) $key])) continue; ?>
                    <?= $this->render('components.admin.media-field', [
                        'name' => (string) $group . '__' . (string) $key,
                        'label' => $keyLabels[(string) $key] ?? (string) $key,
                        'value' => (string) $value,
                        'help' => $mediaKeys[(string) $key],
                    ]) ?>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php else: ?>
              <div class="admin-settings-v3__fields<?= $group === 'cloudflare' ? ' admin-settings-v3__fields--single' : '' ?>">
                <?php foreach ($values as $key => $value): ?>
                  <?= $this->render('components.admin.form-field', $buildField((string) $group, (string) $key, $value)) ?>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <div class="admin-settings-panel__footer">
              <button class="btn btn-primary" type="submit">Kategoriyi Kaydet</button>
            </div>
          </form>
        </section>
      <?php endforeach; ?>

      <section
        id="admin-settings-group-modules"
        class="admin-settings-panel admin-crud-card"
        role="tabpanel"
        data-settings-panel="modules"
        <?= $activeTab === 'modules' ? '' : ' hidden' ?>
      >
        <div class="admin-settings-panel__head">
          <div>
            <div class="eyebrow">MODÜLLER</div>
            <h2>Modül Denetimi</h2>
            <p>Kapattığın modülün ilgili sayfa ve işlemleri doğrudan URL veya API çağrısıyla da kullanılamaz. İstediğin zaman buradan yeniden etkinleştirebilirsin.</p>
          </div>
          <span class="badge-label"><?= count($modules) ?> modül</span>
        </div>
        <?php if ($modules === []): ?>
          <?= $this->render('components.ui.feedback', ['kind' => 'empty', 'title' => 'Modül kaydı yok', 'message' => 'Modül tablosunda kayıt bulunamadı.']) ?>
        <?php else: ?>
          <div class="admin-module-list">
            <?php foreach ($modules as $module):
                $active = (int) $module['enabled'] === 1;
                $moduleKey = (string) $module['module_key'];
            ?>
              <article>
                <div>
                  <strong><?= htmlspecialchars($moduleLabels[$moduleKey] ?? (string) $module['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                  <small><?= htmlspecialchars($moduleKey, ENT_QUOTES, 'UTF-8') ?> · v<?= htmlspecialchars((string) $module['version'], ENT_QUOTES, 'UTF-8') ?></small>
                </div>
                <?= $this->render('components.admin.status-badge', ['value' => $active ? 'active' : 'disabled', 'label' => $active ? 'Aktif' : 'Kapalı']) ?>
                <form method="post" action="/admin/settings/module?tab=modules">
                  <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="module_key" value="<?= htmlspecialchars($moduleKey, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="enabled" value="<?= $active ? '0' : '1' ?>">
                  <?= $this->render('components.admin.confirm-submit', ['label' => $active ? 'Devre Dışı Bırak' : 'Etkinleştir', 'message' => 'Modül durumu değiştirilecek. İlgili sayfalar ve işlemler bu durumdan etkilenecek. Devam edilsin mi?']) ?>
                </form>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>
</section>
