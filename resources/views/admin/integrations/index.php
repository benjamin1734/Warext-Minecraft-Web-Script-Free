<?php
$deliveryLabels = ['pending' => 'Bekliyor', 'processing' => 'İşleniyor', 'delivered' => 'Teslim Edildi', 'retrying' => 'Tekrar Denenecek', 'failed' => 'Başarısız'];
$editType = is_string($editType ?? null) ? $editType : '';
$editRecord = is_array($editRecord ?? null) ? $editRecord : [];
$editingWebhook = $editType === 'webhook' && $editRecord !== [];
$editingTemplate = $editType === 'template' && $editRecord !== [];
$rawWebhookEvents = $editingWebhook ? json_decode((string) ($editRecord['events_json'] ?? '[]'), true) : ['*'];
$webhookEvents = is_array($rawWebhookEvents)
    ? implode(', ', array_values(array_filter($rawWebhookEvents, 'is_string'))) : '*';
$deliveryRows = [];
foreach ($deliveries as $delivery) {
    $st = (string) $delivery['status'];
    $deliveryRows[] = ['cells' => [
        'delivery' => ['primary' => '#' . (int) $delivery['id'] . ' · ' . (string) $delivery['channel'] . ' · ' . (string) $delivery['event_type'], 'secondary' => (string) $delivery['destination']],
        'attempt' => ['text' => (int) $delivery['attempt_count'] . ' / ' . (int) $delivery['max_attempts']],
        'status' => ['status' => $st, 'label' => $deliveryLabels[$st] ?? $st],
    ]];
}
$integrationPages = [
    'social-google' => 'Google ile giriş',
    'social-discord' => 'Discord ile giriş',
    'social-github' => 'GitHub ile giriş',
    'discord-bot' => 'Discord rol eşitleme',
    'smtp-mail' => 'SMTP E-posta Ayarları',
    'webhooks' => 'Olay bildirimleri & Webhook',
    'notifications' => 'Bildirim şablonları',
];
$section = is_string($_GET['section'] ?? null) ? trim((string) $_GET['section']) : '';
if ($editType === 'webhook') {
    $section = 'webhooks';
}
if ($editType === 'template') {
    $section = 'notifications';
}
$isIntegrationLanding = $section === '';
$sectionTitle = $integrationPages[$section] ?? '';
$selectedSocialProvider = match ($section) { 'social-google' => 'google', 'social-discord' => 'discord', 'social-github' => 'github', default => null };
?>
<style>
.admin-integration-directory{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:20px}.admin-integration-directory .admin-security-shortcut{margin:0;min-height:112px;display:grid;grid-template-columns:44px minmax(0,1fr) auto;align-items:center;gap:14px;padding:18px 20px;text-decoration:none;transition:transform .16s ease,border-color .16s ease,box-shadow .16s ease}.admin-integration-directory .admin-security-shortcut:hover{transform:translateY(-2px);border-color:var(--admin-accent,#3199dd)}.admin-integration-directory .admin-integration-shortcut__mark{width:42px;height:42px;display:grid;place-items:center;font-size:13px;font-weight:800}.admin-integration-directory .admin-security-shortcut strong{display:block;font-size:16px;margin-bottom:5px}.admin-integration-directory .admin-security-shortcut small{display:block;color:var(--admin-muted,#66788a);line-height:1.45}.admin-integration-directory .admin-workspace-disclosure__meta{white-space:nowrap;color:var(--admin-accent,#1685ce);font-weight:700}@media(max-width:800px){.admin-integration-directory{grid-template-columns:1fr}}
</style>
<section class="admin-section admin-integrations-v3">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">YÖNETİM · ENTEGRASYONLAR</div><h1><?= $isIntegrationLanding ? 'Entegrasyonlar' : htmlspecialchars($sectionTitle, ENT_QUOTES, 'UTF-8') ?></h1><p><?= $isIntegrationLanding ? 'Her entegrasyonu kendi sayfasında yapılandır.' : 'Bu entegrasyonun bağlantı ve çalışma ayarlarını buradan yönet.' ?></p></div>
    <?php if (!$isIntegrationLanding): ?><a class="btn" href="/admin/integrations">← Tüm entegrasyonlar</a><?php else: ?><span><?= count($webhooks) ?> webhook · <?= count($templates) ?> şablon</span><?php endif; ?>
  </header>
  <?php if (!empty($error)): ?><?= $this->render('components.ui.feedback', ['kind' => 'alert', 'variant' => 'danger', 'title' => 'Entegrasyon işlemi başarısız', 'message' => (string) $error]) ?><?php endif; ?>
  <?php if (!empty($success)): ?><?= $this->render('components.ui.feedback', ['kind' => 'alert', 'variant' => 'success', 'title' => 'Entegrasyon güncellendi', 'message' => (string) $success]) ?><?php endif; ?>

  <?php if ($isIntegrationLanding): ?>
    <div class="admin-integration-directory">
      <a class="admin-security-shortcut" href="/admin/integrations?section=social-google"><span class="admin-integration-shortcut__mark">G</span><span><strong>Google ile giriş</strong><small>Google OAuth istemci kimliği, callback ve gizli anahtar.</small></span><span class="admin-workspace-disclosure__meta">Ayarla →</span></a>
      <a class="admin-security-shortcut" href="/admin/integrations?section=social-discord"><span class="admin-integration-shortcut__mark">D</span><span><strong>Discord ile giriş</strong><small>Discord OAuth ile site hesabına giriş.</small></span><span class="admin-workspace-disclosure__meta">Ayarla →</span></a>
      <a class="admin-security-shortcut" href="/admin/integrations?section=social-github"><span class="admin-integration-shortcut__mark">GH</span><span><strong>GitHub ile giriş</strong><small>GitHub OAuth bağlantı ayarları.</small></span><span class="admin-workspace-disclosure__meta">Ayarla →</span></a>
      <a class="admin-security-shortcut" href="/admin/integrations?section=discord-bot"><span class="admin-integration-shortcut__mark">BOT</span><span><strong>Discord rol eşitleme</strong><small>Warext rollerini Discord sunucusundaki rollere bağla.</small></span><span class="admin-workspace-disclosure__meta">Ayarla →</span></a>
      <a class="admin-security-shortcut" href="/admin/integrations?section=smtp-mail"><span class="admin-integration-shortcut__mark">@</span><span><strong>SMTP E-posta</strong><small>Kayıt doğrulama ve parola sıfırlama mailleri için SMTP sunucusu ve test gönderimi.</small></span><span class="admin-workspace-disclosure__meta">Ayarla →</span></a>
      <a class="admin-security-shortcut" href="/admin/integrations?section=webhooks"><span class="admin-integration-shortcut__mark">↗</span><span><strong>Webhook teslimatı</strong><small>Olayları güvenli HTTPS uçlarına gönder ve teslimatları izle.</small></span><span class="admin-workspace-disclosure__meta">Ayarla →</span></a>
      <a class="admin-security-shortcut" href="/admin/integrations?section=notifications"><span class="admin-integration-shortcut__mark">✉</span><span><strong>Bildirim şablonları</strong><small>E-posta, Discord ve webhook mesaj şablonlarını düzenle.</small></span><span class="admin-workspace-disclosure__meta">Ayarla →</span></a>
      <a class="admin-security-shortcut" href="/admin/security"><span class="admin-integration-shortcut__mark">✓</span><span><strong>Bot koruması</strong><small>Cloudflare Turnstile ayarları Güvenlik bölümünde yönetilir.</small></span><span class="admin-workspace-disclosure__meta">Güvenliğe git →</span></a>
      <a class="admin-security-shortcut" href="/pro?feature=authme"><span class="admin-integration-shortcut__mark">AM</span><span><strong>Minecraft AuthMe · Pro</strong><small>AuthMe hesap bağlantısı Pro sürümünde sunulur.</small></span><span class="admin-workspace-disclosure__meta">Pro →</span></a>
      <a class="admin-security-shortcut" href="/pro?feature=luckperms"><span class="admin-integration-shortcut__mark">LP</span><span><strong>LuckPerms eşitlemesi · Pro</strong><small>Sunucu ağı ve rol eşitlemesi Pro sürümündedir.</small></span><span class="admin-workspace-disclosure__meta">Pro →</span></a>
    </div>
  <?php elseif ($sectionTitle === ''): ?>
    <?= $this->render('components.ui.feedback', ['kind' => 'alert', 'variant' => 'danger', 'title' => 'Entegrasyon bulunamadı', 'message' => 'İstenen ayar sayfası bulunamadı.']) ?>
  <?php else: ?>
    <div class="admin-integrations-v3__forms">
      <?php if ($selectedSocialProvider !== null): ?>
        <section class="admin-v3-panel">
          <p>Sağlayıcı panelinde aşağıdaki callback adresini OAuth yönlendirme URI’si olarak tanımla. İstemci sırrı APP_KEY ile şifrelenir.</p>
          <?php foreach (['google' => 'Google', 'discord' => 'Discord', 'github' => 'GitHub'] as $providerKey => $providerLabel): if ($providerKey !== $selectedSocialProvider) { continue; } $providerConfig = $socialLoginConfigurations[$providerKey] ?? ['client_id' => '', 'redirect_uri' => '', 'secret_configured' => false, 'enabled' => false]; ?>
            <form method="post" action="/admin/integrations/social-login/save?section=<?= rawurlencode($section) ?>" class="admin-detail-v3__form" data-admin-form>
              <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="provider" value="<?= htmlspecialchars($providerKey, ENT_QUOTES, 'UTF-8') ?>">
              <h3><?= htmlspecialchars($providerLabel, ENT_QUOTES, 'UTF-8') ?></h3>
              <?= $this->render('components.admin.form-field', ['name' => 'client_id', 'label' => 'OAuth istemci kimliği', 'value' => (string) $providerConfig['client_id'], 'maxlength' => 255, 'required' => true]) ?>
              <label class="admin-form-field"><span>OAuth istemci sırrı</span><input type="password" name="client_secret" autocomplete="new-password" maxlength="2048"><small><?= !empty($providerConfig['secret_configured']) ? 'Şifreli sır kayıtlı. Boş bırakırsan korunur.' : 'Henüz sır kaydedilmedi.' ?></small></label>
              <?= $this->render('components.admin.form-field', ['name' => 'redirect_uri', 'label' => 'Callback / yönlendirme adresi', 'value' => (string) $providerConfig['redirect_uri'], 'type' => 'url', 'maxlength' => 1000, 'required' => true]) ?>
              <?= $this->render('components.admin.form-field', ['name' => 'enabled', 'label' => 'Sağlayıcı durumu', 'value' => !empty($providerConfig['enabled']) ? '1' : '0', 'type' => 'select', 'options' => ['0' => 'Kapalı', '1' => 'Açık']]) ?>
              <button class="btn btn-primary" type="submit"><?= htmlspecialchars($providerLabel, ENT_QUOTES, 'UTF-8') ?> ayarlarını kaydet</button>
            </form>
          <?php endforeach; ?>
        </section>
      <?php endif; ?>

      <?php if ($section === 'discord-bot'): ?>
        <section class="admin-v3-panel">
          <header class="admin-v3-panel__head"><div><div class="eyebrow">DISCORD BOT API</div><h2>Rol eşlemeleri</h2></div></header>
          <p>Bot tokenı ve sunucu kimliğini kaydet; token veritabanında APP_KEY ile şifrelenir. Bot Discord sunucusunda ve eşlenmiş rollerin üstünde bulunmalıdır.</p>
          <form method="post" action="/admin/integrations/discord-bot/save?section=discord-bot" class="admin-detail-v3__form" data-admin-form>
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
            <?= $this->render('components.admin.form-field', ['name' => 'guild_id', 'label' => 'Discord sunucu kimliği', 'value' => (string) ($discordConfiguration['guild_id'] ?? ''), 'maxlength' => 20, 'inputmode' => 'numeric', 'required' => true]) ?>
            <label class="admin-form-field"><span>Discord bot tokenı</span><input type="password" name="bot_token" autocomplete="new-password"><small><?= !empty($discordConfiguration['bot_token_configured']) ? 'Kayıtlı token şifreli tutulur. Boş bırakılırsa mevcut token korunur.' : 'Token şifreli saklanır ve daha sonra gösterilmez.' ?></small></label>
            <button class="btn btn-primary" type="submit">Bot ayarlarını kaydet</button>
          </form>
          <div class="admin-integration-actions" style="margin-top:12px;">
            <form method="post" action="/admin/integrations/discord-bot/test?section=discord-bot"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>"><button class="btn" type="submit">Bağlantı ve izinleri test et</button></form>
            <?php if (is_array($discordConnectionResult ?? null)): ?><span><?= htmlspecialchars((string) $discordConnectionResult['bot_username'], ENT_QUOTES, 'UTF-8') ?> → <?= htmlspecialchars((string) $discordConnectionResult['guild_name'], ENT_QUOTES, 'UTF-8') ?> · <?= (int) $discordConnectionResult['role_count'] ?> rol · <?= !empty($discordConnectionResult['can_manage_roles']) ? 'Rol yönetimi izni var' : 'Rol yönetimi izni eksik' ?></span><?php endif; ?>
          </div>
          <?php if (is_array($discordConnectionResult ?? null) && ($discordConnectionResult['warnings'] ?? []) !== []): ?><ul class="admin-integration-warnings"><?php foreach ($discordConnectionResult['warnings'] as $warning): ?><li><?= htmlspecialchars((string) $warning, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul><?php endif; ?>
          <form method="post" action="/admin/integrations/discord-role-mappings/save?section=discord-bot" class="admin-detail-v3__form" data-admin-form style="margin-top:16px;">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
            <?php foreach ($discordRoles as $discordRole): $roleKey = (string) ($discordRole['role_key'] ?? ''); if ($roleKey === '') { continue; } ?>
              <label class="admin-form-field"><span><?= htmlspecialchars((string) ($discordRole['name'] ?? $roleKey), ENT_QUOTES, 'UTF-8') ?> <small>(<?= htmlspecialchars($roleKey, ENT_QUOTES, 'UTF-8') ?>)</small></span><input type="text" name="mappings[<?= htmlspecialchars($roleKey, ENT_QUOTES, 'UTF-8') ?>]" value="<?= htmlspecialchars(implode(', ', $discordMappingValues[$roleKey] ?? []), ENT_QUOTES, 'UTF-8') ?>" inputmode="numeric" placeholder="Discord rol ID’lerini virgülle ayır"><small>18–20 rakamlı rol kimlikleri.</small></label>
            <?php endforeach; ?>
            <button class="btn btn-primary" type="submit">Rol eşlemelerini kaydet</button>
          </form>
          <form method="post" action="/admin/integrations/discord-roles/sync?section=discord-bot" class="admin-detail-v3__form" style="margin-top:12px;"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="after_id" value="<?= is_array($discordSyncResult ?? null) ? (int) $discordSyncResult['next_after_id'] : 0 ?>"><button class="btn btn-primary" type="submit"><?= is_array($discordSyncResult ?? null) && !empty($discordSyncResult['has_more']) ? 'Sonraki 5 üyeyi eşitle' : 'İlk 5 üyeyi eşitle' ?></button></form>
          <?php if (is_array($discordSyncResult ?? null)): ?><div class="admin-integration-safe-hint">İşlenen: <?= (int) $discordSyncResult['processed'] ?> · Güncellenen: <?= (int) $discordSyncResult['updated'] ?> · Değişmeyen: <?= (int) $discordSyncResult['unchanged'] ?> · Sunucuda olmayan: <?= (int) $discordSyncResult['not_in_server'] ?></div><?php endif; ?>
        </section>
      <?php endif; ?>

      <?php if ($section === 'smtp-mail'): ?>
        <?php $smtpConfig = is_array($smtpConfiguration ?? null) ? $smtpConfiguration : ['enabled' => false, 'host' => '', 'port' => 587, 'encryption' => 'tls', 'username' => '', 'password_configured' => false, 'from_email' => '', 'from_name' => 'Warext', 'verify_peer' => true]; ?>
        <section class="admin-v3-panel">
          <header class="admin-v3-panel__head"><div><div class="eyebrow">E-POSTA GÖNDERİMİ</div><h2>SMTP Sunucu Ayarları</h2></div></header>
          <p>Kayıt doğrulama, parola sıfırlama ve bildirim e-postalarının sorunsuz iletilmesi için SMTP bilgilerini gir. Parola APP_KEY ile şifrelenerek saklanır.</p>
          <form method="post" action="/admin/integrations/smtp-mail/save?section=smtp-mail" class="admin-detail-v3__form" data-admin-form>
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
            <?= $this->render('components.admin.form-field', ['name' => 'enabled', 'label' => 'SMTP gönderimi', 'value' => !empty($smtpConfig['enabled']) ? '1' : '0', 'type' => 'select', 'options' => ['0' => 'Kapalı (PHP mail() yedek)', '1' => 'Açık (SMTP kullan)']]) ?>
            <div class="admin-integrations-v3__pair">
              <?= $this->render('components.admin.form-field', ['name' => 'host', 'label' => 'SMTP sunucu (Host)', 'value' => (string) ($smtpConfig['host'] ?? ''), 'maxlength' => 255, 'placeholder' => 'Örn. smtp.gmail.com veya mail.site.com']) ?>
              <?= $this->render('components.admin.form-field', ['name' => 'port', 'label' => 'Port', 'type' => 'number', 'value' => (string) ($smtpConfig['port'] ?? 587), 'min' => 1, 'max' => 65535]) ?>
            </div>
            <?= $this->render('components.admin.form-field', ['name' => 'encryption', 'label' => 'Şifreleme', 'value' => (string) ($smtpConfig['encryption'] ?? 'tls'), 'type' => 'select', 'options' => ['tls' => 'STARTTLS (Önerilen · 587)', 'ssl' => 'SSL / TLS (465)', 'none' => 'Şifresiz (25)']]) ?>
            <div class="admin-integrations-v3__pair">
              <?= $this->render('components.admin.form-field', ['name' => 'username', 'label' => 'SMTP kullanıcı adı', 'value' => (string) ($smtpConfig['username'] ?? ''), 'maxlength' => 255, 'placeholder' => 'noreply@site.com']) ?>
              <label class="admin-form-field"><span>SMTP parolası</span><input type="password" name="password" autocomplete="new-password" maxlength="2048"><small><?= !empty($smtpConfig['password_configured']) ? 'Şifreli parola kayıtlı. Değiştirmek istemiyorsan boş bırak.' : 'Henüz parola kaydedilmedi.' ?></small></label>
            </div>
            <div class="admin-integrations-v3__pair">
              <?= $this->render('components.admin.form-field', ['name' => 'from_email', 'label' => 'Gönderen e-posta', 'type' => 'email', 'value' => (string) ($smtpConfig['from_email'] ?? ''), 'maxlength' => 255, 'placeholder' => 'noreply@site.com']) ?>
              <?= $this->render('components.admin.form-field', ['name' => 'from_name', 'label' => 'Gönderen adı', 'value' => (string) ($smtpConfig['from_name'] ?? 'Warext'), 'maxlength' => 120]) ?>
            </div>
            <?= $this->render('components.admin.form-field', ['name' => 'verify_peer', 'label' => 'SSL sertifika doğrulaması', 'value' => ($smtpConfig['verify_peer'] ?? true) ? '1' : '0', 'type' => 'select', 'options' => ['1' => 'Doğrula (Önerilen)', '0' => 'Self-signed / Gevşek']]) ?>
            <button class="btn btn-primary" type="submit">SMTP ayarlarını kaydet</button>
          </form>
          <hr style="border:0;border-top:1px solid var(--admin-line,#2a3c4e);margin:20px 0;">
          <header class="admin-v3-panel__head"><div><div class="eyebrow">BAĞLANTI TESTİ</div><h3>Test e-postası gönder</h3></div></header>
          <form method="post" action="/admin/integrations/smtp-mail/test?section=smtp-mail" class="admin-detail-v3__form" data-admin-form>
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
            <?= $this->render('components.admin.form-field', ['name' => 'test_recipient', 'label' => 'Test alıcı e-postası', 'type' => 'email', 'maxlength' => 255, 'placeholder' => 'ornek@eposta.com', 'required' => true]) ?>
            <button class="btn" type="submit">Test e-postası gönder</button>
          </form>
        </section>
      <?php endif; ?>

      <?php if ($section === 'webhooks'): ?>
        <section class="admin-v3-panel" id="integration-webhook-editor">
          <header class="admin-v3-panel__head"><div><div class="eyebrow">WEBHOOK</div><h2><?= $editingWebhook ? 'Webhook Düzenle' : 'Webhook Oluştur' ?></h2></div></header>
          <form method="post" action="/admin/integrations/webhooks/save?section=webhooks" class="admin-detail-v3__form" data-admin-form>
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($editingWebhook): ?><input type="hidden" name="id" value="<?= (int) $editRecord['id'] ?>"><a class="admin-editor-reset" href="/admin/integrations?section=webhooks">Yeni webhook oluştur</a><?php endif; ?>
            <?= $this->render('components.admin.form-field', ['name' => 'name', 'label' => 'Ad', 'value' => $editingWebhook ? (string) ($editRecord['name'] ?? '') : '', 'maxlength' => 160, 'required' => true]) ?>
            <?= $this->render('components.admin.form-field', ['name' => 'kind', 'label' => 'Tür', 'value' => $editingWebhook ? (string) ($editRecord['kind'] ?? 'webhook') : 'webhook', 'type' => 'select', 'options' => ['webhook' => 'Generic Webhook', 'discord' => 'Discord Webhook'], 'required' => true]) ?>
            <?= $this->render('components.admin.form-field', ['name' => 'url', 'label' => 'URL', 'type' => 'url', 'maxlength' => 1000, 'required' => !$editingWebhook, 'help' => $editingWebhook ? 'Boş bırakılırsa şifreli mevcut URL korunur.' : 'Tam HTTPS webhook adresini gir.']) ?>
            <?= $this->render('components.admin.form-field', ['name' => 'events', 'label' => 'Olaylar', 'value' => $editingWebhook ? $webhookEvents : '*', 'maxlength' => 1000, 'help' => 'Virgül veya boşlukla ayır; * tüm olaylar.']) ?>
            <label class="admin-form-field"><span>HMAC Secret</span><input type="password" name="secret" autocomplete="new-password"><small>Generic webhook için en az 16 byte; boşsa mevcut secret korunur.</small></label>
            <div class="admin-integrations-v3__pair"><?= $this->render('components.admin.form-field', ['name' => 'timeout_seconds', 'label' => 'Timeout', 'type' => 'number', 'value' => $editingWebhook ? (string) ($editRecord['timeout_seconds'] ?? 10) : '10', 'min' => 1, 'max' => 30]) ?><?= $this->render('components.admin.form-field', ['name' => 'max_attempts', 'label' => 'Maksimum deneme', 'type' => 'number', 'value' => $editingWebhook ? (string) ($editRecord['max_attempts'] ?? 5) : '5', 'min' => 1, 'max' => 10]) ?></div>
            <label class="admin-toggle-row"><span><strong>Aktif</strong><small>Olay eşleştiğinde teslimat oluşturulur.</small></span><input type="checkbox" name="is_active" value="1"<?= $editingWebhook && (int) ($editRecord['is_active'] ?? 0) === 1 ? ' checked' : '' ?>></label>
            <button class="btn btn-primary" type="submit">Webhook Kaydet</button>
          </form>
        </section>
      <?php endif; ?>

      <?php if ($section === 'notifications'): ?>
        <section class="admin-v3-panel" id="integration-template-editor">
          <header class="admin-v3-panel__head"><div><div class="eyebrow">ŞABLON</div><h2><?= $editingTemplate ? 'Şablonu Düzenle' : 'Bildirim Şablonu' ?></h2></div></header>
          <form method="post" action="/admin/integrations/templates/save?section=notifications" class="admin-detail-v3__form" data-admin-form>
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($editingTemplate): ?><input type="hidden" name="id" value="<?= (int) $editRecord['id'] ?>"><a class="admin-editor-reset" href="/admin/integrations?section=notifications">Yeni şablon oluştur</a><?php endif; ?>
            <?= $this->render('components.admin.form-field', ['name' => 'event_type', 'label' => 'Olay türü', 'value' => $editingTemplate ? (string) ($editRecord['event_type'] ?? '*') : '*', 'maxlength' => 96, 'required' => true]) ?>
            <?= $this->render('components.admin.form-field', ['name' => 'channel', 'label' => 'Kanal', 'value' => $editingTemplate ? (string) ($editRecord['channel'] ?? 'email') : 'email', 'type' => 'select', 'options' => ['email' => 'E-posta', 'discord' => 'Discord', 'webhook' => 'Webhook'], 'required' => true]) ?>
            <?= $this->render('components.admin.form-field', ['name' => 'subject', 'label' => 'Konu', 'value' => $editingTemplate ? (string) ($editRecord['subject'] ?? '') : '', 'maxlength' => 190]) ?>
            <?= $this->render('components.admin.form-field', ['name' => 'body_text', 'label' => 'Mesaj metni', 'type' => 'textarea', 'rows' => 6, 'maxlength' => 10000, 'value' => $editingTemplate ? (string) ($editRecord['body_text'] ?? '') : '{message}', 'required' => true]) ?>
            <label class="admin-toggle-row"><span><strong>Aktif</strong><small>Bu şablon teslimat üretiminde kullanılabilir.</small></span><input type="checkbox" name="is_active" value="1"<?= !$editingTemplate || (int) ($editRecord['is_active'] ?? 0) === 1 ? ' checked' : '' ?>></label>
            <button class="btn btn-primary" type="submit">Şablonu Kaydet</button>
          </form>
        </section>
      <?php endif; ?>
    </div>

    <?php if ($section === 'webhooks'): ?>
      <div class="admin-integrations-v3__records">
        <section class="admin-v3-panel"><header class="admin-v3-panel__head"><h2>Webhooklar</h2><span><?= count($webhooks) ?></span></header><div class="admin-mini-records"><?php foreach ($webhooks as $webhook): ?><article><div><strong>#<?= (int) $webhook['id'] ?> · <?= htmlspecialchars((string) $webhook['name'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars((string) $webhook['kind'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $webhook['url_display'], ENT_QUOTES, 'UTF-8') ?></small></div><div class="admin-integration-record__actions"><?= $this->render('components.admin.status-badge', ['value' => (int) $webhook['is_active'] === 1 ? 'active' : 'disabled', 'label' => (int) $webhook['is_active'] === 1 ? 'Aktif' : 'Kapalı']) ?><a class="btn" href="/admin/integrations?edit_type=webhook&amp;edit_id=<?= (int) $webhook['id'] ?>">Düzenle</a></div></article><?php endforeach; ?><?php if ($webhooks === []): ?><?= $this->render('components.ui.feedback', ['kind' => 'empty', 'title' => 'Webhook yok', 'message' => 'İlk webhook kaydını yukarıdan oluşturabilirsin.']) ?><?php endif; ?></div></section>
      </div>
      <section class="admin-crud-panel">
        <header class="admin-v3-panel__head"><div><div class="eyebrow">KUYRUK</div><h2>Teslimat Kuyruğu</h2></div><form method="post" action="/admin/integrations/deliveries/process?section=webhooks"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>"><button class="btn" type="submit">Bekleyenleri İşle</button></form></header>
        <?= $this->render('components.admin.data-table', ['columns' => [['key' => 'delivery', 'label' => 'Teslimat'], ['key' => 'attempt', 'label' => 'Deneme'], ['key' => 'status', 'label' => 'Durum']], 'rows' => $deliveryRows, 'emptyTitle' => 'Teslimat kuyruğu boş', 'emptyMessage' => 'Outbound bildirim üretildiğinde burada görünecek.']) ?>
      </section>
    <?php elseif ($section === 'notifications'): ?>
      <div class="admin-integrations-v3__records">
        <section class="admin-v3-panel"><header class="admin-v3-panel__head"><h2>Şablonlar</h2><span><?= count($templates) ?></span></header><div class="admin-mini-records"><?php foreach ($templates as $template): ?><article><div><strong>#<?= (int) $template['id'] ?> · <?= htmlspecialchars((string) $template['event_type'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars((string) $template['channel'], ENT_QUOTES, 'UTF-8') ?></small></div><div class="admin-integration-record__actions"><?= $this->render('components.admin.status-badge', ['value' => (int) $template['is_active'] === 1 ? 'active' : 'disabled', 'label' => (int) $template['is_active'] === 1 ? 'Aktif' : 'Kapalı']) ?><a class="btn" href="/admin/integrations?edit_type=template&amp;edit_id=<?= (int) $template['id'] ?>">Düzenle</a></div></article><?php endforeach; ?><?php if ($templates === []): ?><?= $this->render('components.ui.feedback', ['kind' => 'empty', 'title' => 'Şablon yok', 'message' => 'Bildirim şablonu oluşturulmadı.']) ?><?php endif; ?></div></section>
      </div>
    <?php endif; ?>
  <?php endif; ?>
  <script>
  (()=>{const key='warext.integration.return-section';const path='/admin/integrations';const current=<?= json_encode($section, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;if(!current&&location.pathname===path){const pending=sessionStorage.getItem(key);if(pending){sessionStorage.removeItem(key);location.replace(path+'?section='+encodeURIComponent(pending));return;}}if(current)sessionStorage.removeItem(key);document.querySelectorAll('.admin-integrations-v3__forms form[method="post"],.admin-crud-panel form[method="post"]').forEach(form=>form.addEventListener('submit',()=>{if(current)sessionStorage.setItem(key,current);}));})();
  </script>
</section>
