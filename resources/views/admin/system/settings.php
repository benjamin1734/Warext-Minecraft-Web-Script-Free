<?php
$groupLabels=[
  'registration'=>'Kayıt','security'=>'Güvenlik','social'=>'Sosyal Medya','appearance'=>'Site Kimliği & Marka',
  'minecraft'=>'Minecraft','store'=>'Mağaza','wallet'=>'Cüzdan ve transfer koruması','admin'=>'Yönetim','cloudflare'=>'Cloudflare / Proxy',
];
$keyLabels=[
  'enabled'=>'Etkin','email_verification'=>'E-posta doğrulama','terms_required'=>'Koşullar zorunlu',
  'login_max_attempts'=>'Maksimum giriş denemesi','login_window_seconds'=>'Giriş pencere süresi','remember_days'=>'Beni hatırla günü',
  'site_name'=>'Tam site adı','brand_short'=>'Kısa marka adı','tagline'=>'Site sloganı (alt bilgi & SEO)',
  'logo_url'=>'Genel site logosu (%logo%)','logo_light_url'=>'Açık mod logosu (%logo_light%)','logo_dark_url'=>'Koyu mod logosu (%logo_dark%)',
  'favicon_url'=>'Site simgesi / Favicon (%favicon%)','server_icon_url'=>'Sunucu kutusu logosu',
  'hero_title'=>'Hero başlığı','hero_text'=>'Hero metni',
  'status_label'=>'Sunucu durum etiketi','dashboard_recent_limit'=>'Dashboard son kayıt limiti','log_view_limit'=>'Log görüntüleme limiti',
  'discord_url'=>'Discord davet bağlantısı','discord_guild_id'=>'Discord sunucu ID’si','facebook_url'=>'Facebook bağlantısı','twitter_url'=>'X / Twitter bağlantısı','youtube_url'=>'YouTube bağlantısı','instagram_url'=>'Instagram bağlantısı','tiktok_url'=>'TikTok bağlantısı',
  'tax_rate_percent'=>'KDV oranı (%)',
  'transfer_enabled'=>'Oyuncular arası bakiye transferi','transfer_min_age_hours'=>'Transfer için hesap yaşı (saat)','transfer_daily_count'=>'Günlük transfer adedi (0 = sınırsız)','transfer_daily_amount_minor'=>'Günlük transfer tutarı, kuruş (0 = sınırsız)','gift_cards_enabled'=>'Hediye kartı kullanımı',
  'trusted_proxy_cidrs'=>'Güvenilen proxy IP ağları (CIDR)',
];
$enabledModules=0;
foreach($modules as $module){if((int)$module['enabled']===1)$enabledModules++;}
$moduleLabels=['auth'=>'Hesaplar ve yetkiler','minecraft'=>'Minecraft sunucu sistemi','store'=>'Mağaza ve siparişler','player_marketplace'=>'Oyuncu pazarı','wallet'=>'Cüzdan ve hediye kartları','gamification'=>'Oyunlar ve ödüller','content'=>'Haberler ve sayfalar','forum'=>'Forum ve öneriler','support'=>'Destek sistemi','applications_vote'=>'Başvurular ve oy','notifications'=>'Bildirimler','api'=>'Dış API','payments'=>'Ödeme yöntemleri','inventory'=>'Oyuncu envanteri','integrations'=>'Harici entegrasyonlar','messages'=>'Özel mesajlar'];
$adminPermissions=is_array($adminPermissions??null)?$adminPermissions:[];
?>
<section class="admin-section admin-settings-v3">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">SİSTEM YAPILANDIRMASI</div><h1>Sistem ve Modül Ayarları</h1><p>Yalnız güvenli allow-list içindeki ayarlar düzenlenebilir. Secret ve .env değerleri bu form üzerinden okunamaz.</p></div>
    <span><?= $enabledModules ?>/<?= count($modules) ?> modül aktif</span>
  </header>
  <section class="admin-settings-tools" aria-label="Ayar bul ve yönetim alanlarına git">
    <label for="admin-settings-search">Ayar ara</label>
    <input id="admin-settings-search" type="search" placeholder="Örn. giriş, Discord, vergi, proxy" autocomplete="off" data-admin-settings-search>
    <p data-admin-settings-results aria-live="polite">Ayar gruplarını arayarak ilgili bölümü bul.</p>
    <nav aria-label="Yönetim alanlarına hızlı bağlantılar">
      <?php foreach ([['Güvenlik ve Turnstile','/admin/security','shield',['security.turnstile.manage'],'turnstile captcha cloudflare bot güvenlik güvenlik doğrulama'],['Kullanıcı yönetimi','/admin/users','users',['users.view'],'kullanıcı kullanıcılar oyuncu üye hesap user users player account'],['Entegrasyonlar','/admin/integrations','external-link',['integrations.view'],'entegrasyon bağlantı discord oauth authme webhook'],['Ana sayfa düzeni','/admin/homepage','folder',['homepage.manage'],'ana sayfa düzen içerik hero'],['Tema ve görünüm','/admin/themes','sparkles',['themes.view'],'tema görünüm renk tasarım theme'],['Haber ve duyurular','/admin/content','file-text',['content.view'],'haber duyuru makale içerik']] as [$label,$href,$icon,$requiredPermissions,$searchTerms]): if(!array_filter($requiredPermissions,fn(string $permission):bool=>($adminPermissions[$permission]??false)===true)) continue; ?>
        <a href="<?= htmlspecialchars($href,ENT_QUOTES,'UTF-8') ?>" data-admin-settings-shortcut data-search-terms="<?= htmlspecialchars($searchTerms,ENT_QUOTES,'UTF-8') ?>"><?= $this->render('components.ui.icon',['name'=>$icon]) ?><span><?= htmlspecialchars($label,ENT_QUOTES,'UTF-8') ?></span></a>
      <?php endforeach; ?>
    </nav>
  </section>
  <aside class="admin-settings-discord-note"><div><div class="eyebrow">ANA SAYFA · DISCORD</div><strong>Discord kartını bağla</strong><p>Davet bağlantısı ve sunucu ID’si yalnızca Sosyal Medya ayarlarından okunur. Boş bırakılan alan ana sayfada çizgi olarak görünür; üye sayısı gösterilmez.</p></div><a class="btn" href="#admin-settings-group-social">Discord ayarlarını aç</a></aside>
  <?php if(!empty($message)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Ayarlar kaydedildi','message'=>(string)$message]) ?><?php endif; ?>
  <?php if(!empty($error)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Ayarlar kaydedilemedi','message'=>(string)$error]) ?><?php endif; ?>

  <div class="admin-settings-v3__security-note">
    <span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'shield']) ?></span>
    <div><strong>Secret yönetimi ayrıştırılmıştır</strong><p>Ödeme secret değerleri <a href="/admin/payments">Ödemeler</a> ekranında şifreli olarak güncellenir. Webhook secret’ları <a href="/admin/integrations">Entegrasyonlar</a> ekranında yönetilir. E-posta taşıma/SMTP kimlik bilgileri uygulama ortamı katmanındadır ve bu generic settings formuna açılmaz.</p></div>
  </div>

  <form class="admin-settings-v3__form" method="post" action="/admin/settings" data-admin-form>
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
    <div class="admin-settings-v3__groups">
      <?php $groupIndex=0; foreach($settings as $group=>$values): ?>
        <details id="admin-settings-group-<?= htmlspecialchars((string)$group,ENT_QUOTES,'UTF-8') ?>" class="admin-settings-group admin-workspace-disclosure" data-admin-settings-group<?= ($groupIndex===0||$group==='appearance'||$group==='social'||!empty($error))?' open':'' ?>>
          <summary class="admin-workspace-disclosure__summary"><span><strong><?= htmlspecialchars($groupLabels[(string)$group]??(string)$group,ENT_QUOTES,'UTF-8') ?></strong><small><?= count($values) ?> ayar</small></span><span class="admin-workspace-disclosure__meta">Ayarları Aç</span></summary>
          <div class="admin-settings-v3__fields">
            <?php if($group==='appearance'): ?>
              <p class="muted" style="grid-column:1/-1;margin:0 0 4px;">Buradaki site adı, logo ve favicon ayarları <strong>tüm temalardan bağımsız</strong> olarak sistem genelinde kullanılır. Tema ve özel sayfalarda <code>%logo%</code>, <code>%logo_light%</code>, <code>%logo_dark%</code>, <code>%favicon%</code>, <code>%site_name%</code>, <code>%brand_short%</code>, <code>%tagline%</code>, <code>%server_ip%</code> ve <code>%server_name%</code> yer tutucularını kullanabilirsin.</p>
            <?php endif; ?>
            <?php $mediaKeys=['logo_url'=>'Genel logo — özel açık/koyu logo girilmezse varsayılan olarak kullanılır. Sürükle-bırak ile yükleyebilirsin.','logo_light_url'=>'Açık tema üst menü ve alt bilgide gösterilen logo.','logo_dark_url'=>'Koyu tema üst menü ve alt bilgide gösterilen logo.','favicon_url'=>'Tarayıcı sekmesi ikonu ve webmanifest simgesi (%favicon%).','server_icon_url'=>'Karşılama/sunucu durum kartında görünen simge.']; ?>
            <?php foreach($values as $key=>$value): ?>
              <?php if($group==='appearance'&&isset($mediaKeys[(string)$key])): ?>
                <?= $this->render('components.admin.media-field',['name'=>(string)$group.'__'.(string)$key,'label'=>$keyLabels[(string)$key]??(string)$key,'value'=>(string)$value,'help'=>$mediaKeys[(string)$key]]) ?>
                <?php continue; ?>
              <?php endif; ?>
              <?php $field=['name'=>(string)$group.'__'.(string)$key,'label'=>$keyLabels[(string)$key]??(string)$key,'value'=>(string)$value]; if($group==='store'&&$key==='tax_rate_percent'){$field['type']='number';$field['min']=0;$field['max']=100;$field['help']='Yeni mağaza siparişlerinde indirim sonrası tutara uygulanır. Varsayılan tasarım oranı %20’dir; sunucunun vergi uygulamasına göre düzenle.';} if($group==='social'&&$key==='discord_guild_id'){$field['type']='text';$field['placeholder']='Örnek: 123456789012345678';$field['help']='Discord sunucu kimliğidir (17–20 rakam). Geliştirici Modu’nu açıp sunucuya sağ tıklayarak Kimliği Kopyala seçeneğini kullan.';} elseif($group==='social'){$field['type']='url';$field['placeholder']='https://discord.gg/...';$field['help']=$key==='discord_url' ? 'Discord davet bağlantısı. Ana sayfadaki Discord’a Katıl bağlantısı burada belirlenir.' : 'Footer sosyal bağlantılarında görünür. Yalnızca geçerli HTTPS adresleri kaydedilir; boş bırakılan bağlantılar gösterilmez.';} if($group==='cloudflare'){$field['type']='textarea';$field['help']='Yalnızca Cloudflare veya ters proxy sunucunuzun gerçek IP aralıklarını girin (CIDR; satır, virgül veya boşlukla ayırın). Bu aralıklardan gelen isteklerde CF-Connecting-IP okunur. Boş bırakılırsa proxy başlıkları dikkate alınmaz. Cloudflare IP ağları değişebildiğinden resmi ağ listesini güncel tutun.';} ?>
              <?php if(($group==='registration'&&in_array($key,['enabled','email_verification','terms_required'],true))||($group==='wallet'&&in_array($key,['transfer_enabled','gift_cards_enabled'],true))){$field['type']='select';$field['options']=['1'=>'Açık','0'=>'Kapalı'];$field['help']='Kaydedildiğinde özellik sunucu tarafında da açılır veya kapatılır.';} elseif($group==='wallet'&&$key==='transfer_min_age_hours'){$field['type']='number';$field['min']=0;$field['max']=8760;$field['help']='Yeni hesaplar transfer yapamaz. 0 değeri hesap yaşı şartını kaldırır. Varsayılan 72 saat.';} elseif($group==='wallet'&&$key==='transfer_daily_count'){$field['type']='number';$field['min']=0;$field['max']=1000;$field['help']='Gönderen hesap başına UTC gününde izin verilen transfer adedi. 0 sınırsızdır.';} elseif($group==='wallet'&&$key==='transfer_daily_amount_minor'){$field['type']='number';$field['min']=0;$field['max']=1000000000;$field['help']='Gönderen hesap başına günlük üst sınır kuruş cinsindendir; 1.000.000 = 10.000,00 ₺. 0 sınırsızdır.';} ?>
              <?= $this->render('components.admin.form-field',$field) ?>
            <?php endforeach; ?>
          </div>
        </details>
      <?php $groupIndex++; endforeach; ?>
    </div>
    <div class="admin-settings-v3__save"><button class="btn btn-primary" type="submit">Ayarları Kaydet</button></div>
  </form>

  <section class="admin-v3-panel">
    <header class="admin-v3-panel__head"><div><div class="eyebrow">MODÜLLER</div><h2>Modül denetimi</h2><p>Kapattığın modülün ilgili sayfa ve işlemleri doğrudan URL veya API çağrısıyla da kullanılamaz. Yönetim ayarları açık kalır; modülü buradan yeniden açabilirsin.</p></div><span><?= count($modules) ?> modül</span></header>
    <?php if($modules===[]): ?><?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Modül kaydı yok','message'=>'Modül tablosunda kayıt bulunamadı.']) ?>
    <?php else: ?><div class="admin-module-list"><?php foreach($modules as $module): $active=(int)$module['enabled']===1; $moduleKey=(string)$module['module_key']; ?><article><div><strong><?= htmlspecialchars($moduleLabels[$moduleKey]??(string)$module['name'],ENT_QUOTES,'UTF-8') ?></strong><small><?= htmlspecialchars($moduleKey,ENT_QUOTES,'UTF-8') ?> · v<?= htmlspecialchars((string)$module['version'],ENT_QUOTES,'UTF-8') ?></small></div><?= $this->render('components.admin.status-badge',['value'=>$active?'active':'disabled','label'=>$active?'Aktif':'Kapalı']) ?><form method="post" action="/admin/settings/module"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="module_key" value="<?= htmlspecialchars($moduleKey,ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="enabled" value="<?= $active?'0':'1' ?>"><?= $this->render('components.admin.confirm-submit',['label'=>$active?'Devre Dışı Bırak':'Etkinleştir','message'=>'Modül durumu değiştirilecek. İlgili sayfalar ve işlemler bu durumdan etkilenecek. Devam edilsin mi?']) ?></form></article><?php endforeach; ?></div><?php endif; ?>
  </section>
</section>
