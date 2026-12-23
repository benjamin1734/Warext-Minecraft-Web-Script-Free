<section class="admin-section admin-security-v1">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">GÜVENLİK · BOT KORUMASI</div><h1>Giriş ve Bot Koruması</h1><p>Cloudflare Turnstile ile kayıt ve giriş formlarındaki otomatik bot denemelerini doğrula.</p></div>
    <a class="btn" href="/admin/integrations">Entegrasyonlara Dön</a>
  </header>
  <?php if(!empty($error)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Güvenlik ayarı kaydedilemedi','message'=>(string)$error]) ?><?php endif; ?>
  <?php if(!empty($success)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Güvenlik ayarı güncellendi','message'=>(string)$success]) ?><?php endif; ?>
  <section class="admin-security-panel">
    <header><span class="admin-security-panel__icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'shield']) ?></span><div><h2>Cloudflare Turnstile</h2><p>Widget anahtarları bu panelde tek yerde yönetilir. Gizli anahtar şifreli saklanır.</p></div></header>
    <ol class="admin-security-steps"><li><strong>Cloudflare’da widget oluştur</strong><span>Alan adını ve widget türünü seç.</span></li><li><strong>Anahtarları gir</strong><span>Site Key ve Secret Key’i bu ekranda kaydet.</span></li><li><strong>Koruma durumunu seç</strong><span>Etkinleştirildiğinde giriş ve kayıt formları doğrulama ister.</span></li></ol>
    <?php $turnstileConfig=$turnstileConfiguration??['site_key'=>'','secret_configured'=>false,'enabled'=>false]; ?>
    <form method="post" action="/admin/security/turnstile/save" class="admin-security-form" data-admin-form>
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
      <?= $this->render('components.admin.form-field',['name'=>'site_key','label'=>'Cloudflare Site Key','value'=>(string)($turnstileConfig['site_key']??''),'maxlength'=>255]) ?>
      <label class="admin-form-field"><span>Cloudflare Secret Key</span><input type="password" name="secret_key" autocomplete="new-password" maxlength="2048" <?= !empty($turnstileConfig['secret_configured'])?'placeholder="Kayıtlı anahtar korunuyor; değiştirmek istersen yenisini yaz"':'' ?>><small><?= !empty($turnstileConfig['secret_configured'])?'Kayıtlı anahtar şifreli saklanır. Boş bırakırsan mevcut anahtar korunur.':'Henüz Secret Key kaydedilmedi.' ?></small></label>
      <?= $this->render('components.admin.form-field',['name'=>'enabled','label'=>'Koruma durumu','value'=>!empty($turnstileConfig['enabled'])?'1':'0','type'=>'select','options'=>['0'=>'Kapalı','1'=>'Açık']]) ?>
      <button class="btn btn-primary" type="submit">Güvenlik ayarlarını kaydet</button>
    </form>
  </section>
</section>
