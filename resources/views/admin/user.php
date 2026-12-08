<?php
$status=(string)($user['status']??'');
$statusLabels=['active'=>'Aktif','pending_verification'=>'Doğrulama Bekliyor','suspended'=>'Askıda','disabled'=>'Devre Dışı'];
$roleOptions=[];
foreach($allRoles as $role){$roleOptions[(string)$role['role_key']]=(string)$role['name'];}
$permissionOptions=[];
foreach($allPermissions as $permission){$permissionOptions[(string)$permission['permission_key']]=(string)$permission['permission_key'];}
$displayName=trim((string)($user['display_name']??''));
$minecraftName=trim((string)($user['minecraft_username']??''));
$emailVerified=!empty($user['email_verified_at']);
$profilePublic=(int)($user['profile_public']??0)===1;
$formValues=is_array($formValues??null)?$formValues:[];
$accountUsername=(string)($formValues['username']??$user['username']??'');
$accountEmail=(string)($formValues['email']??$user['email']??'');
$accountStatus=(string)($formValues['status']??$status);
$accountDisplayName=array_key_exists('display_name',$formValues)?(string)$formValues['display_name']:$displayName;
$accountEmailVerified=array_key_exists('email_verified',$formValues)?!empty($formValues['email_verified']):$emailVerified;
$accountProfilePublic=array_key_exists('profile_public',$formValues)?!empty($formValues['profile_public']):$profilePublic;
?>
<section class="admin-section admin-crud-page admin-user-detail-v3">
  <header class="admin-crud-page__head">
    <div>
      <div class="eyebrow">KULLANICI / OYUNCU</div>
      <div class="admin-user-detail-v3__identity"><?= $this->render('components.ui.avatar',['name'=>(string)(trim((string)($user['minecraft_username']??''))!==''?$user['minecraft_username']:($user['username']??'')),'src'=>'','minecraftUsername'=>(string)($user['minecraft_username']??''),'size'=>'lg','shape'=>'square']) ?><div><h1><?= htmlspecialchars((string)($user['username']??''),ENT_QUOTES,'UTF-8') ?></h1>
      <p><?= htmlspecialchars((string)($user['email']??''),ENT_QUOTES,'UTF-8') ?></p>
      <small>Hesap #<?= (int)$user['id'] ?> · <?= htmlspecialchars((string)($user['public_id']??''),ENT_QUOTES,'UTF-8') ?></small></div></div>
    </div>
    <div class="admin-community-head__actions">
      <?= $this->render('components.admin.status-badge',['value'=>$status,'label'=>$statusLabels[$status]??$status]) ?>
      <a class="btn" href="/admin/users"><?= $this->render('components.ui.icon',['name'=>'arrow-left']) ?> Kullanıcılara Dön</a>
    </div>
  </header>

  <?php if($message!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'İşlem tamamlandı','message'=>(string)$message]) ?><?php endif; ?>
  <?php if($error!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'İşlem tamamlanamadı','message'=>(string)$error]) ?><?php endif; ?>

  <section class="admin-community-profile">
    <article>
      <span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'user']) ?></span>
      <div><small>Görünen ad</small><strong><?= htmlspecialchars($displayName!==''?$displayName:'Belirlenmemiş',ENT_QUOTES,'UTF-8') ?></strong></div>
    </article>
    <article>
      <span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'server']) ?></span>
      <div><small>Minecraft oyuncusu</small><strong><?= htmlspecialchars($minecraftName!==''?$minecraftName:'Bağlı değil',ENT_QUOTES,'UTF-8') ?></strong></div>
    </article>
    <article>
      <span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>$emailVerified?'check':'warning']) ?></span>
      <div><small>E-posta</small><strong><?= $emailVerified?'Doğrulandı':'Doğrulanmadı' ?></strong></div>
    </article>
    <article>
      <span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>$profilePublic?'external-link':'lock']) ?></span>
      <div><small>Profil görünürlüğü</small><strong><?= $profilePublic?'Herkese Açık':'Gizli' ?></strong></div>
    </article>
  </section>

  <section class="admin-user-detail-v3__summary ui-surface ui-surface--panel">
    <div><strong><?= count($roles) ?></strong><span>Atanmış rol</span></div>
    <div><strong><?= count($permissionOverrides) ?></strong><span>Hesap izni override</span></div>
    <div><strong><?= $activeBan!==null?'1':'0' ?></strong><span>Aktif ban</span></div>
    <div><strong><?= $emailVerified?'Evet':'Hayır' ?></strong><span>E-posta doğrulaması</span></div>
  </section>

  <nav class="admin-user-detail-nav" aria-label="Kullanıcı yönetimi bölümleri">
    <a href="#admin-user-account">Hesap bilgileri</a>
    <a href="#admin-user-password">Şifre ve güvenlik</a>
    <a href="#admin-user-roles">Roller</a>
    <a href="#admin-user-permissions">İzinler</a>
    <a href="#admin-user-moderation">Ban yönetimi</a>
  </nav>

  <section id="admin-user-account" class="admin-crud-card admin-user-account-editor">
    <div class="admin-crud-card__head"><div><div class="eyebrow">HESAP AYARLARI</div><h2>Kimlik ve profil</h2></div></div>
    <form method="post" action="/admin/users/<?= (int)$user['id'] ?>/account" data-admin-form class="admin-user-account-editor__form">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
      <?= $this->render('components.admin.form-field',['name'=>'username','label'=>'Kullanıcı adı / Minecraft adı','value'=>$accountUsername,'maxlength'=>16,'required'=>true]) ?>
      <?= $this->render('components.admin.form-field',['name'=>'email','label'=>'E-posta','type'=>'email','value'=>$accountEmail,'maxlength'=>190,'required'=>true]) ?>
      <?= $this->render('components.admin.form-field',['name'=>'status','label'=>'Hesap durumu','value'=>$accountStatus,'type'=>'select','options'=>$statusLabels]) ?>
      <?= $this->render('components.admin.form-field',['name'=>'display_name','label'=>'Görünen ad','value'=>$accountDisplayName,'maxlength'=>80]) ?>
      <label class="admin-form-field"><span>Minecraft kullanıcı adı</span><input type="text" value="<?= htmlspecialchars($accountUsername,ENT_QUOTES,'UTF-8') ?>" readonly><small>Hesap kullanıcı adıyla aynı tutulur.</small></label>
      <label class="admin-user-account-editor__check"><input type="checkbox" name="email_verified" value="1"<?= $accountEmailVerified?' checked':'' ?>> E-posta doğrulandı</label>
      <label class="admin-user-account-editor__check"><input type="checkbox" name="profile_public" value="1"<?= $accountProfilePublic?' checked':'' ?>> Profili herkese açık</label>
      <button class="btn btn-primary" type="submit">Hesap bilgilerini kaydet</button>
    </form>
  </section>

  <section id="admin-user-password" class="admin-crud-card admin-user-password-editor">
    <div class="admin-crud-card__head"><div><div class="eyebrow">GÜVENLİK</div><h2>Şifre yenile</h2></div></div>
    <p class="admin-crud-card__hint">Yeni şifre en az 12 karakter, en az bir harf ve bir rakam içermelidir. Kaydedildiğinde kullanıcının diğer oturumları kapatılır.</p>
    <form method="post" action="/admin/users/<?= (int)$user['id'] ?>/password" data-admin-form>
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
      <?= $this->render('components.admin.form-field',['name'=>'new_password','label'=>'Yeni şifre','type'=>'password','minlength'=>12,'maxlength'=>200,'required'=>true,'autocomplete'=>'new-password']) ?>
      <button class="btn btn-primary" type="submit">Şifreyi yenile</button>
    </form>
  </section>

  <section class="admin-community-meta">
    <div><small>Public ID</small><strong><?= htmlspecialchars((string)($user['public_id']??'-'),ENT_QUOTES,'UTF-8') ?></strong></div>
    <div><small>Kayıt tarihi</small><strong><?= htmlspecialchars((string)($user['created_at']??'-'),ENT_QUOTES,'UTF-8') ?></strong></div>
    <div><small>Son güncelleme</small><strong><?= htmlspecialchars((string)($user['updated_at']??'-'),ENT_QUOTES,'UTF-8') ?></strong></div>
  </section>

  <div class="admin-crud-card-grid">
    <section id="admin-user-roles" class="admin-crud-card">
      <div class="admin-crud-card__head"><div><div class="eyebrow">ERİŞİM</div><h2>Roller</h2></div><span><?= count($roles) ?> atanmış</span></div>
      <div class="admin-role-chips"><?php foreach($roles as $role): ?><span><?= htmlspecialchars((string)($role['name']??''),ENT_QUOTES,'UTF-8') ?></span><?php endforeach; ?><?php if($roles===[]):?><small>Atanmış rol yok.</small><?php endif;?></div>
      <form method="post" action="/admin/users/<?= (int)$user['id'] ?>/role" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <?= $this->render('components.admin.form-field',['name'=>'role','label'=>'Rol','type'=>'select','options'=>$roleOptions]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'operation','label'=>'İşlem','type'=>'select','options'=>['assign'=>'Ata','remove'=>'Kaldır']]) ?>
        <button class="btn btn-primary" type="submit">Rolü Güncelle</button>
      </form>
    </section>

    <section id="admin-user-permissions" class="admin-crud-card">
      <div class="admin-crud-card__head"><div><div class="eyebrow">OVERRIDE</div><h2>Hesap İzni</h2></div><span><?= count($permissionOptions) ?> izin</span></div>
      <p class="admin-crud-card__hint">Hesap bazlı allow/deny sonucu rol izinlerinden önce değerlendirilir. “Rolü miras al” override kaydını kaldırır.</p>
      <?php if($permissionOverrides!==[]): ?><div class="admin-user-overrides"><h3>Mevcut özel izinler</h3><?php foreach($permissionOverrides as $override): ?><div><code><?= htmlspecialchars((string)$override['permission_key'],ENT_QUOTES,'UTF-8') ?></code><span class="admin-user-overrides__effect" data-effect="<?= htmlspecialchars((string)$override['effect'],ENT_QUOTES,'UTF-8') ?>"><?= (string)$override['effect']==='allow'?'İzin ver':'Reddedildi' ?></span></div><?php endforeach; ?></div><?php else: ?><p class="admin-crud-card__hint">Özel hesap izni yok; hesap rol izinlerini kullanıyor.</p><?php endif; ?>
      <form method="post" action="/admin/users/<?= (int)$user['id'] ?>/permission" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <?= $this->render('components.admin.form-field',['name'=>'permission','label'=>'İzin','type'=>'select','options'=>$permissionOptions]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'effect','label'=>'Etki','type'=>'select','options'=>['inherit'=>'Rolü miras al','allow'=>'İzin ver','deny'=>'Reddet']]) ?>
        <button class="btn btn-primary" type="submit">İzni Güncelle</button>
      </form>
    </section>

    <section id="admin-user-moderation" class="admin-crud-card admin-crud-card--danger">
      <div class="admin-crud-card__head"><div><div class="eyebrow">MODERASYON</div><h2>Ban Yönetimi</h2></div></div>
      <?php if($activeBan!==null): ?>
        <?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Aktif ban','message'=>(string)($activeBan['reason']??'')]) ?>
        <dl class="admin-community-ban-meta">
          <div><dt>Tür</dt><dd><?= htmlspecialchars((string)($activeBan['ban_type']??'site'),ENT_QUOTES,'UTF-8') ?></dd></div>
          <div><dt>Başlangıç</dt><dd><?= htmlspecialchars((string)($activeBan['created_at']??'-'),ENT_QUOTES,'UTF-8') ?></dd></div>
          <div><dt>Bitiş</dt><dd><?= htmlspecialchars((string)($activeBan['expires_at']??'Süresiz'),ENT_QUOTES,'UTF-8') ?></dd></div>
        </dl>
        <form method="post" action="/admin/users/<?= (int)$user['id'] ?>/unban" data-admin-form>
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
          <?= $this->render('components.admin.form-field',['name'=>'reason','label'=>'Kaldırma nedeni','value'=>'Administrative revoke','maxlength'=>500,'required'=>true]) ?>
          <?= $this->render('components.admin.confirm-submit',['label'=>'Banı Kaldır','variant'=>'danger','message'=>'Bu kullanıcının aktif banı kaldırılacak. Devam edilsin mi?']) ?>
        </form>
      <?php else: ?>
        <p class="admin-crud-card__hint">Aktif site banı yok. Ban işlemleri audit kaydı üretir.</p>
        <form method="post" action="/admin/users/<?= (int)$user['id'] ?>/ban" data-admin-form>
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
          <?= $this->render('components.admin.form-field',['name'=>'reason','label'=>'Ban nedeni','maxlength'=>500,'required'=>true,'placeholder'=>'Açık ve denetlenebilir bir neden yaz']) ?>
          <?= $this->render('components.admin.form-field',['name'=>'hours','label'=>'Süre (saat)','type'=>'number','min'=>1,'help'=>'Boş bırakırsan ban süresiz olur.']) ?>
          <?= $this->render('components.admin.confirm-submit',['label'=>'Kullanıcıyı Banla','variant'=>'danger','message'=>'Bu kullanıcı site erişiminden kısıtlanacak. Devam edilsin mi?']) ?>
        </form>
      <?php endif; ?>
    </section>
  </div>
</section>
