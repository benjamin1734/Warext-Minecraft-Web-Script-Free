<?php
$deliveryLabels=['pending'=>'Bekliyor','processing'=>'İşleniyor','delivered'=>'Teslim Edildi','retrying'=>'Tekrar Denenecek','failed'=>'Başarısız'];
$editType=is_string($editType??null)?$editType:'';
$editRecord=is_array($editRecord??null)?$editRecord:[];
$editingWebhook=$editType==='webhook'&&$editRecord!==[];
$editingTemplate=$editType==='template'&&$editRecord!==[];
$rawWebhookEvents=$editingWebhook?json_decode((string)($editRecord['events_json']??'[]'),true):['*'];
$webhookEvents=is_array($rawWebhookEvents)
  ?implode(', ',array_values(array_filter($rawWebhookEvents,'is_string'))):'*';
$deliveryRows=[];
foreach($deliveries as $delivery){
 $st=(string)$delivery['status'];
 $deliveryRows[]=['cells'=>[
   'delivery'=>['primary'=>'#'.(int)$delivery['id'].' · '.(string)$delivery['channel'].' · '.(string)$delivery['event_type'],'secondary'=>(string)$delivery['destination']],
   'attempt'=>['text'=>(int)$delivery['attempt_count'].' / '.(int)$delivery['max_attempts']],
   'status'=>['status'=>$st,'label'=>$deliveryLabels[$st]??$st],
 ]];
}
?>
<section class="admin-section admin-integrations-v3">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">OUTBOUND TESLİMAT</div><h1>Bildirim ve Entegrasyonlar</h1><p>E-posta, Discord ve webhook bildirimlerini yönet. Başarısız teslimatlar yeniden denenir; webhook sırları şifreli saklanır.</p></div>
    <span><?= count($webhooks) ?> webhook · <?= count($templates) ?> şablon</span>
  </header>
  <?php if(!empty($error)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Entegrasyon işlemi başarısız','message'=>(string)$error]) ?><?php endif; ?>
  <?php if(!empty($success)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Entegrasyon güncellendi','message'=>(string)$success]) ?><?php endif; ?>

  <div class="admin-integrations-v3__forms">
    <details id="social-login-settings" class="admin-workspace-disclosure admin-integration-editor">
      <summary class="admin-workspace-disclosure__summary"><span><strong>Sosyal giriş sağlayıcıları</strong><small>Google, Discord ve GitHub OAuth bağlantılarını yapılandır</small></span><span class="admin-workspace-disclosure__meta">Ayarları Aç</span></summary>
      <div class="admin-workspace-disclosure__body"><section class="admin-v3-panel">
        <p>Sağlayıcı panelinde aşağıdaki callback adresini OAuth yönlendirme URI’si olarak tanımla. İstemci sırrı APP_KEY ile şifrelenir; kaydedildikten sonra gösterilmez. Sırrı değiştirmeden bırakmak mevcut değeri korur.</p>
        <?php foreach(['google'=>'Google','discord'=>'Discord','github'=>'GitHub'] as $providerKey=>$providerLabel): $providerConfig=$socialLoginConfigurations[$providerKey]??['client_id'=>'','redirect_uri'=>'','secret_configured'=>false,'enabled'=>false]; ?>
          <form method="post" action="/admin/integrations/social-login/save" class="admin-detail-v3__form" data-admin-form>
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
            <input type="hidden" name="provider" value="<?= htmlspecialchars($providerKey,ENT_QUOTES,'UTF-8') ?>">
            <h3><?= htmlspecialchars($providerLabel,ENT_QUOTES,'UTF-8') ?></h3>
            <?= $this->render('components.admin.form-field',['name'=>'client_id','label'=>'OAuth istemci kimliği','value'=>(string)$providerConfig['client_id'],'maxlength'=>255,'required'=>true]) ?>
            <label class="admin-form-field"><span>OAuth istemci sırrı</span><input type="password" name="client_secret" autocomplete="new-password" maxlength="2048"><small><?= !empty($providerConfig['secret_configured'])?'Şifreli sır kayıtlı. Boş bırakırsan korunur.':'Henüz sır kaydedilmedi.' ?></small></label>
            <?= $this->render('components.admin.form-field',['name'=>'redirect_uri','label'=>'Callback / yönlendirme adresi','value'=>(string)$providerConfig['redirect_uri'],'type'=>'url','maxlength'=>1000,'required'=>true]) ?>
            <?= $this->render('components.admin.form-field',['name'=>'enabled','label'=>'Sağlayıcı durumu','value'=>!empty($providerConfig['enabled'])?'1':'0','type'=>'select','options'=>['0'=>'Kapalı','1'=>'Açık']]) ?>
            <button class="btn btn-primary" type="submit"><?= htmlspecialchars($providerLabel,ENT_QUOTES,'UTF-8') ?> ayarlarını kaydet</button>
          </form>
        <?php endforeach; ?>
      </section></div>
    </details>
    <a class="admin-security-shortcut" href="/admin/security"><span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'shield']) ?></span><span><strong>Bot koruması ayarları Güvenlik bölümünde</strong><small>Cloudflare Turnstile ayarlarını aç ve giriş/kayıt korumasını yönet.</small></span><span aria-hidden="true">→</span></a>
    <?php if (!defined('WAREXT_FREE_EDITION')): ?>
    <?php else: ?>
    <a class="admin-security-shortcut" href="/pro?feature=authme"><span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'external-link']) ?></span><span><strong>Minecraft AuthMe · Warext Pro</strong><small>AuthMe hesap bağlantısı ücretsiz sürümde bulunmaz.</small></span><span aria-hidden="true">→</span></a>
    <a class="admin-security-shortcut" href="/pro?feature=luckperms"><span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'external-link']) ?></span><span><strong>LuckPerms eşitlemesi · Warext Pro</strong><small>Rol eşlemesi ve otomatik eşitleme Pro sürümündedir.</small></span><span aria-hidden="true">→</span></a>
    <?php endif; ?>
    <details id="discord-role-sync" class="admin-workspace-disclosure admin-integration-editor">
      <summary class="admin-workspace-disclosure__summary"><span><strong>Discord rol eşitleme</strong><small>Warext rollerini Discord sunucu rollerine bağla</small></span><span class="admin-workspace-disclosure__meta">Ayarları Aç</span></summary>
      <div class="admin-workspace-disclosure__body"><section class="admin-v3-panel">
        <header class="admin-v3-panel__head"><div><div class="eyebrow">DISCORD BOT API</div><h2>Rol eşlemeleri</h2></div></header>
        <p>Bot tokenı ve sunucu kimliğini kaydet; token veritabanında APP_KEY ile şifrelenir. Botun Discord sunucusunda ve eşlenmiş rollerin üstünde bulunmalı, Rolleri Yönet iznine sahip olmalı.</p>
        <form method="post" action="/admin/integrations/discord-bot/save" class="admin-detail-v3__form" data-admin-form>
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
          <?= $this->render('components.admin.form-field',['name'=>'guild_id','label'=>'Discord sunucu kimliği','value'=>(string)($discordConfiguration['guild_id']??''),'maxlength'=>20,'inputmode'=>'numeric','required'=>true]) ?>
          <label class="admin-form-field"><span>Discord bot tokenı</span><input type="password" name="bot_token" autocomplete="new-password"><small><?= !empty($discordConfiguration['bot_token_configured'])?'Kayıtlı token şifreli tutulur. Boş bırakılırsa mevcut token korunur.':'Token şifreli saklanır ve daha sonra gösterilmez.' ?></small></label>
          <button class="btn btn-primary" type="submit">Bot ayarlarını kaydet</button>
        </form>
        <div class="admin-integration-actions">
          <form method="post" action="/admin/integrations/discord-bot/test"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><button class="btn" type="submit">Bağlantı ve izinleri test et</button></form>
          <?php if(is_array($discordConnectionResult??null)): ?><span><?= htmlspecialchars((string)$discordConnectionResult['bot_username'],ENT_QUOTES,'UTF-8') ?> → <?= htmlspecialchars((string)$discordConnectionResult['guild_name'],ENT_QUOTES,'UTF-8') ?> · <?= (int)$discordConnectionResult['role_count'] ?> rol · <?= !empty($discordConnectionResult['can_manage_roles'])?'Rol yönetimi izni var':'Rol yönetimi izni eksik' ?></span><?php endif; ?>
        </div>
        <?php if(is_array($discordConnectionResult??null)&&($discordConnectionResult['warnings']??[])!==[]): ?><ul class="admin-integration-warnings"><?php foreach($discordConnectionResult['warnings'] as $warning): ?><li><?= htmlspecialchars((string)$warning,ENT_QUOTES,'UTF-8') ?></li><?php endforeach; ?></ul><?php endif; ?>
        <form method="post" action="/admin/integrations/discord-role-mappings/save" class="admin-detail-v3__form" data-admin-form>
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
          <?php foreach($discordRoles as $discordRole): $roleKey=(string)($discordRole['role_key']??''); if($roleKey==='') continue; ?>
            <label class="admin-form-field"><span><?= htmlspecialchars((string)($discordRole['name']??$roleKey),ENT_QUOTES,'UTF-8') ?> <small>(<?= htmlspecialchars($roleKey,ENT_QUOTES,'UTF-8') ?>)</small></span><input type="text" name="mappings[<?= htmlspecialchars($roleKey,ENT_QUOTES,'UTF-8') ?>]" value="<?= htmlspecialchars(implode(', ', $discordMappingValues[$roleKey]??[]),ENT_QUOTES,'UTF-8') ?>" inputmode="numeric" placeholder="Discord rol ID’lerini virgülle ayır"><small>18–20 rakamlı rol kimlikleri. Boş bırakmak bu Warext rolünün eşlemesini kaldırır.</small></label>
          <?php endforeach; ?>
          <button class="btn btn-primary" type="submit">Rol eşlemelerini kaydet</button>
        </form>
        <form method="post" action="/admin/integrations/discord-roles/sync" class="admin-detail-v3__form"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="after_id" value="<?= is_array($discordSyncResult??null)?(int)$discordSyncResult['next_after_id']:0 ?>"><button class="btn btn-primary" type="submit"><?= is_array($discordSyncResult??null)&&!empty($discordSyncResult['has_more'])?'Sonraki 5 üyeyi eşitle':'İlk 5 üyeyi eşitle' ?></button></form>
        <?php if(is_array($discordSyncResult??null)): ?><div class="admin-integration-safe-hint">İşlenen: <?= (int)$discordSyncResult['processed'] ?> · Güncellenen: <?= (int)$discordSyncResult['updated'] ?> · Değişmeyen: <?= (int)$discordSyncResult['unchanged'] ?> · Sunucuda olmayan: <?= (int)$discordSyncResult['not_in_server'] ?> · Son kullanıcı ID: <?= (int)$discordSyncResult['next_after_id'] ?> · <?= !empty($discordSyncResult['has_more'])?'Devamı var':'Tamamlandı' ?></div><?php endif; ?>
        <div class="admin-integration-safe-hint"><strong>Harici bot API’si:</strong> <code>/api/v1/discord/linked-users?after_id=0&amp;limit=100</code><br>İstersen yalnızca <code>discord:sync</code> yetkili token oluştur. Token sahibi ayrıca Entegrasyonları yönetme iznine sahip olmalıdır; yanıt bağlı kullanıcıları ve hedef rol listesini sayfalı verir.</div>
        <h3>Bot erişim tokenı</h3>
        <form method="post" action="/admin/integrations/discord-tokens/create" class="admin-detail-v3__form" data-admin-form>
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
          <?= $this->render('components.admin.form-field',['name'=>'name','label'=>'Token adı','value'=>'Discord Bot','maxlength'=>80,'required'=>true]) ?>
          <button class="btn" type="submit">365 günlük bot tokenı oluştur</button>
        </form>
        <?php if(is_array($issuedDiscordToken??null)): ?><div class="admin-integration-safe-hint"><strong>Yeni token — şimdi güvenli yere kopyala:</strong><br><code><?= htmlspecialchars((string)($issuedDiscordToken['token']??''),ENT_QUOTES,'UTF-8') ?></code><br>Bu tam token tekrar gösterilemez. İptal edersen yeni token oluşturman gerekir.</div><?php endif; ?>
        <?php if($discordApiTokens!==[]): ?><div class="admin-mini-records"><?php foreach($discordApiTokens as $apiToken): ?><article><div><strong><?= htmlspecialchars((string)$apiToken['name'],ENT_QUOTES,'UTF-8') ?></strong><small><code><?= htmlspecialchars((string)$apiToken['token_hint'],ENT_QUOTES,'UTF-8') ?></code> · <?= !empty($apiToken['revoked_at'])?'İptal edildi':(!empty($apiToken['expires_at'])?'Bitiş: '.htmlspecialchars((string)$apiToken['expires_at'],ENT_QUOTES,'UTF-8'):'Süresiz') ?></small></div><?php if(empty($apiToken['revoked_at'])): ?><form method="post" action="/admin/integrations/discord-tokens/revoke"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="id" value="<?= (int)$apiToken['id'] ?>"><button class="btn" type="submit">İptal et</button></form><?php endif; ?></article><?php endforeach; ?></div><?php endif; ?>
      </section></div>
    </details>
    <details id="integration-webhook-editor" class="admin-workspace-disclosure admin-integration-editor"<?= $editingWebhook||!empty($error)?' open':'' ?>>
      <summary class="admin-workspace-disclosure__summary"><span><strong><?= $editingWebhook?'Webhook Düzenle':'Webhook Oluştur' ?></strong><small>Adres, olay filtreleri ve yeniden deneme ayarları</small></span><span class="admin-workspace-disclosure__meta">Ayarları Aç</span></summary>
      <div class="admin-workspace-disclosure__body"><section class="admin-v3-panel">
      <header class="admin-v3-panel__head"><div><div class="eyebrow">WEBHOOK</div><h2>Webhook Kaydet</h2></div></header>
      <form method="post" action="/admin/integrations/webhooks/save" class="admin-detail-v3__form" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <?php if($editingWebhook): ?><input type="hidden" name="id" value="<?= (int)$editRecord['id'] ?>"><a class="admin-editor-reset" href="/admin/integrations#integration-webhook-editor">Yeni webhook oluştur</a><?php endif; ?>
        <?= $this->render('components.admin.form-field',['name'=>'name','label'=>'Ad','value'=>$editingWebhook?(string)($editRecord['name']??''):'','maxlength'=>160,'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'kind','label'=>'Tür','value'=>$editingWebhook?(string)($editRecord['kind']??'webhook'):'webhook','type'=>'select','options'=>['webhook'=>'Generic Webhook','discord'=>'Discord Webhook'],'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'url','label'=>'URL','type'=>'url','maxlength'=>1000,'required'=>!$editingWebhook,'help'=>$editingWebhook?'Boş bırakılırsa şifreli mevcut URL korunur. Yalnız değiştirmek için yeni URL yaz.':'Tam HTTPS webhook adresini gir.']) ?>
        <?= $this->render('components.admin.form-field',['name'=>'events','label'=>'Olaylar','value'=>$editingWebhook?$webhookEvents:'*','maxlength'=>1000,'help'=>'Virgül veya boşlukla ayır; * tüm olaylar.']) ?>
        <?php if($editingWebhook): ?><p class="admin-integration-safe-hint">Mevcut hedef: <strong><?= htmlspecialchars((string)($editRecord['url_display']??''),ENT_QUOTES,'UTF-8') ?></strong> · <?= !empty($editRecord['has_secret'])?'İmzalama anahtarı kayıtlı':'İmzalama anahtarı yok' ?>. Tam URL ve anahtar güvenlik için gösterilmez.</p><?php endif; ?>
        <label class="admin-form-field"><span>HMAC Secret</span><input type="password" name="secret" autocomplete="new-password"><small>Generic webhook için en az 16 byte; boşsa mevcut secret korunur.</small></label>
        <div class="admin-integrations-v3__pair"><?= $this->render('components.admin.form-field',['name'=>'timeout_seconds','label'=>'Timeout','type'=>'number','value'=>$editingWebhook?(string)($editRecord['timeout_seconds']??10):'10','min'=>1,'max'=>30]) ?><?= $this->render('components.admin.form-field',['name'=>'max_attempts','label'=>'Maksimum deneme','type'=>'number','value'=>$editingWebhook?(string)($editRecord['max_attempts']??5):'5','min'=>1,'max'=>10]) ?></div>
        <label class="admin-toggle-row"><span><strong>Aktif</strong><small>Olay eşleştiğinde teslimat oluşturulur.</small></span><input type="checkbox" name="is_active" value="1"<?= $editingWebhook&&(int)($editRecord['is_active']??0)===1?' checked':'' ?>></label>
        <button class="btn btn-primary" type="submit">Webhook Kaydet</button>
      </form>
    </section></div>
    </details>

    <details id="integration-template-editor" class="admin-workspace-disclosure admin-integration-editor"<?= $editingTemplate||!empty($error)?' open':'' ?>>
      <summary class="admin-workspace-disclosure__summary"><span><strong><?= $editingTemplate?'Şablonu Düzenle':'Bildirim Şablonu' ?></strong><small>Kanal, mesaj gövdesi ve yayın durumu</small></span><span class="admin-workspace-disclosure__meta">Ayarları Aç</span></summary>
      <div class="admin-workspace-disclosure__body"><section class="admin-v3-panel">
      <header class="admin-v3-panel__head"><div><div class="eyebrow">ŞABLON</div><h2>Bildirim Şablonu</h2></div></header>
      <form method="post" action="/admin/integrations/templates/save" class="admin-detail-v3__form" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <?php if($editingTemplate): ?><input type="hidden" name="id" value="<?= (int)$editRecord['id'] ?>"><a class="admin-editor-reset" href="/admin/integrations#integration-template-editor">Yeni şablon oluştur</a><?php endif; ?>
        <?= $this->render('components.admin.form-field',['name'=>'event_type','label'=>'Olay türü','help'=>'Tüm olaylar için * kullan. Belirli bir olay için olay anahtarını yaz.','value'=>$editingTemplate?(string)($editRecord['event_type']??'*'):'*','maxlength'=>96,'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'channel','label'=>'Kanal','value'=>$editingTemplate?(string)($editRecord['channel']??'email'):'email','type'=>'select','options'=>['email'=>'E-posta','discord'=>'Discord','webhook'=>'Webhook'],'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'subject','label'=>'Konu','value'=>$editingTemplate?(string)($editRecord['subject']??''):'','maxlength'=>190]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'body_text','label'=>'Mesaj metni','type'=>'textarea','rows'=>6,'maxlength'=>10000,'value'=>$editingTemplate?(string)($editRecord['body_text']??''):'{message}','required'=>true,'help'=>'Mesajda {title}, {message} ve {event_type} kullanabilirsin. Olay verisindeki basit alanlar da süslü parantezle eklenebilir.']) ?>
        <label class="admin-toggle-row"><span><strong>Aktif</strong><small>Bu şablon teslimat üretiminde kullanılabilir.</small></span><input type="checkbox" name="is_active" value="1"<?= !$editingTemplate||(int)($editRecord['is_active']??0)===1?' checked':'' ?>></label>
        <button class="btn btn-primary" type="submit">Şablonu Kaydet</button>
      </form>
    </section></div>
    </details>
  </div>

  <div class="admin-integrations-v3__records">
    <section class="admin-v3-panel"><header class="admin-v3-panel__head"><h2>Webhooklar</h2><span><?= count($webhooks) ?></span></header><div class="admin-mini-records"><?php foreach($webhooks as $webhook): ?><article><div><strong>#<?= (int)$webhook['id'] ?> · <?= htmlspecialchars((string)$webhook['name'],ENT_QUOTES,'UTF-8') ?></strong><small><?= htmlspecialchars((string)$webhook['kind'],ENT_QUOTES,'UTF-8') ?> · <?= htmlspecialchars((string)$webhook['url_display'],ENT_QUOTES,'UTF-8') ?> · secret: <?= !empty($webhook['has_secret'])?'var':'yok' ?></small></div><div class="admin-integration-record__actions"><?= $this->render('components.admin.status-badge',['value'=>(int)$webhook['is_active']===1?'active':'disabled','label'=>(int)$webhook['is_active']===1?'Aktif':'Kapalı']) ?><a class="btn" href="/admin/integrations?edit_type=webhook&amp;edit_id=<?= (int)$webhook['id'] ?>#integration-webhook-editor">Düzenle</a></div></article><?php endforeach; ?><?php if($webhooks===[]): ?><?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Webhook yok','message'=>'İlk outbound webhook kaydını oluşturabilirsin.']) ?><?php endif; ?></div></section>
    <section class="admin-v3-panel"><header class="admin-v3-panel__head"><h2>Şablonlar</h2><span><?= count($templates) ?></span></header><div class="admin-mini-records"><?php foreach($templates as $template): ?><article><div><strong>#<?= (int)$template['id'] ?> · <?= htmlspecialchars((string)$template['event_type'],ENT_QUOTES,'UTF-8') ?></strong><small><?= htmlspecialchars((string)$template['channel'],ENT_QUOTES,'UTF-8') ?></small></div><div class="admin-integration-record__actions"><?= $this->render('components.admin.status-badge',['value'=>(int)$template['is_active']===1?'active':'disabled','label'=>(int)$template['is_active']===1?'Aktif':'Kapalı']) ?><a class="btn" href="/admin/integrations?edit_type=template&amp;edit_id=<?= (int)$template['id'] ?>#integration-template-editor">Düzenle</a></div></article><?php endforeach; ?><?php if($templates===[]): ?><?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Şablon yok','message'=>'Bildirim şablonu oluşturulmadı.']) ?><?php endif; ?></div></section>
  </div>

  <section class="admin-crud-panel">
    <header class="admin-v3-panel__head"><div><div class="eyebrow">KUYRUK</div><h2>Teslimat Kuyruğu</h2></div><form method="post" action="/admin/integrations/deliveries/process"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><button class="btn" type="submit">Bekleyenleri İşle</button></form></header>
    <?= $this->render('components.admin.data-table',[
      'columns'=>[
        ['key'=>'delivery','label'=>'Teslimat'],
        ['key'=>'attempt','label'=>'Deneme'],
        ['key'=>'status','label'=>'Durum'],
      ],
      'rows'=>$deliveryRows,
      'emptyTitle'=>'Teslimat kuyruğu boş',
      'emptyMessage'=>'Outbound bildirim üretildiğinde burada görünecek.',
    ]) ?>
  </section>
</section>
