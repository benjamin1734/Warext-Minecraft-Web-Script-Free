<?php
$status=(string)($user['status']??'');
$statusLabels=['active'=>'Aktif','pending_verification'=>'Doğrulama Bekliyor','suspended'=>'Askıda','disabled'=>'Devre Dışı'];
$assignedRoleKeys=[];
foreach($roles as $role){
  $rk=trim((string)($role['role_key']??''));
  if($rk!==''){ $assignedRoleKeys[$rk]=true; }
}
$overrideMap=[];
foreach($permissionOverrides as $ov){
  $ok=trim((string)($ov['permission_key']??''));
  $oe=trim((string)($ov['effect']??''));
  if($ok!==''&&in_array($oe,['allow','deny'],true)){
    $overrideMap[$ok]=$oe;
  }
}
$permGroupNames=[
  'admin'=>'Yönetim',
  'applications'=>'Başvurular',
  'audit'=>'Denetim',
  'backups'=>'Yedekleme',
  'content'=>'İçerik',
  'delivery'=>'Teslimatlar',
  'forum'=>'Forum',
  'gamification'=>'Ödül Sistemi',
  'gift_cards'=>'Hediye Kartları',
  'homepage'=>'Ana Sayfa',
  'integrations'=>'Entegrasyonlar',
  'minecraft'=>'Minecraft',
  'modules'=>'Modüller',
  'orders'=>'Siparişler',
  'payments'=>'Ödemeler',
  'permissions'=>'İzin Kataloğu',
  'roles'=>'Roller ve İzinler',
  'security'=>'Güvenlik',
  'settings'=>'Ayarlar',
  'store'=>'Mağaza',
  'support'=>'Destek',
  'system'=>'Sistem',
  'themes'=>'Temalar',
  'updates'=>'Güncellemeler',
  'users'=>'Kullanıcılar',
  'vote'=>'Oy Sistemi',
  'wallet'=>'Cüzdan',
];
$groupedPermissions=[];
foreach($allPermissions as $permission){
  $pk=(string)($permission['permission_key']??'');
  if($pk===''){ continue; }
  $prefix=strstr($pk,'.',true)?:'other';
  $groupedPermissions[$prefix][]=$permission;
}
ksort($groupedPermissions);

$displayName=(string)($user['username']??'');
$minecraftName=(string)($user['username']??'');
$emailVerified=!empty($user['email_verified_at']);
$profilePublic=(int)($user['profile_public']??0)===1;
$formValues=is_array($formValues??null)?$formValues:[];
$accountUsername=(string)($formValues['username']??$user['username']??'');
$accountEmail=(string)($formValues['email']??$user['email']??'');
$accountStatus=(string)($formValues['status']??$status);
$accountDisplayName=$accountUsername;
$accountEmailVerified=array_key_exists('email_verified',$formValues)?!empty($formValues['email_verified']):$emailVerified;
$accountProfilePublic=array_key_exists('profile_public',$formValues)?!empty($formValues['profile_public']):$profilePublic;
?>
<section class="admin-section admin-crud-page admin-user-detail-v3">
  <header class="admin-crud-page__head">
    <div>
      <div class="eyebrow">KULLANICI / OYUNCU</div>
      <div class="admin-user-detail-v3__identity"><?= $this->render('components.ui.avatar',['name'=>(string)($user['username']??''),'src'=>'','minecraftUsername'=>(string)($user['username']??''),'size'=>'lg','shape'=>'square']) ?><div><h1><?= htmlspecialchars((string)($user['username']??''),ENT_QUOTES,'UTF-8') ?></h1>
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
    <a href="#admin-user-permissions">Özel İzinler</a>
    <a href="#admin-user-moderation">Ban yönetimi</a>
  </nav>

  <section id="admin-user-account" class="admin-crud-card admin-user-account-editor">
    <div class="admin-crud-card__head"><div><div class="eyebrow">HESAP AYARLARI</div><h2>Kimlik ve profil</h2></div></div>
    <form method="post" action="/admin/users/<?= (int)$user['id'] ?>/account" data-admin-form class="admin-user-account-editor__form">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
      <?= $this->render('components.admin.form-field',['name'=>'username','label'=>'Kullanıcı adı (Minecraft)','value'=>$accountUsername,'maxlength'=>16,'required'=>true]) ?>
      <?= $this->render('components.admin.form-field',['name'=>'email','label'=>'E-posta','type'=>'email','value'=>$accountEmail,'maxlength'=>190,'required'=>true]) ?>
      <?= $this->render('components.admin.form-field',['name'=>'status','label'=>'Hesap durumu','value'=>$accountStatus,'type'=>'select','options'=>$statusLabels]) ?>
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
      <p class="admin-crud-card__hint">Kutucukları işaretleyerek kullanıcıya birden fazla rol atayabilir veya kaldırabilirsin.</p>
      <form method="post" action="/admin/users/<?= (int)$user['id'] ?>/roles-sync" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <div class="admin-user-roles-checkboxes">
          <?php foreach($allRoles as $role): $rk=(string)($role['role_key']??''); $rn=(string)($role['name']??$rk); $isChecked=isset($assignedRoleKeys[$rk]); $isSys=in_array(strtolower($rk),['administrator','admin','member'],true); ?>
            <label class="admin-user-role-check">
              <input type="checkbox" name="roles[]" value="<?= htmlspecialchars($rk,ENT_QUOTES,'UTF-8') ?>"<?= $isChecked?' checked':'' ?>>
              <span>
                <strong><?= htmlspecialchars($rn,ENT_QUOTES,'UTF-8') ?></strong>
                <small><?= htmlspecialchars($rk,ENT_QUOTES,'UTF-8') ?><?= $isSys?' · Sistem rolü':'' ?></small>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
        <button class="btn btn-primary" type="submit">Rolleri Kaydet</button>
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

  <section id="admin-user-permissions" class="admin-crud-card admin-user-permissions-card">
    <div class="admin-crud-card__head">
      <div><div class="eyebrow">ROLDEN BAĞIMSIZ ÖZEL İZİNLER</div><h2>Kullanıcı İzin İstisnaları</h2></div>
      <span data-user-perm-summary><?= count(array_filter($overrideMap, static fn($e) => $e === 'allow')) ?> izin ver · <?= count(array_filter($overrideMap, static fn($e) => $e === 'deny')) ?> reddet</span>
    </div>
    <p class="admin-crud-card__hint">Kullanıcıya rollerinden bağımsız olarak tek tek veya kategori bazında özel izin verebilir (✓) ya da reddedebilirsin (✕). İkisi de işaretli değilse kullanıcının rol izinleri geçerli olur.</p>
    <form method="post" action="/admin/users/<?= (int)$user['id'] ?>/permissions-batch" class="admin-user-permissions-form" data-user-permissions-editor data-admin-form>
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
      <div class="admin-roles-permission-tools">
        <label><span class="sr-only">İzin ara</span><input type="search" placeholder="İzin anahtarı veya açıklama ara…" data-user-perm-search></label>
        <button class="btn btn-sm" type="button" data-user-perm-expand="open">Tümünü Aç</button>
        <button class="btn btn-sm" type="button" data-user-perm-expand="close">Tümünü Kapat</button>
        <button class="btn btn-sm" type="button" data-user-perm-action="clear-all">Tüm Özel İzinleri Sıfırla</button>
      </div>
      <div class="admin-role-permission-categories">
        <?php $firstCat=true; foreach($groupedPermissions as $prefix=>$items):
          $allowCat=0; $denyCat=0;
          foreach($items as $pItem){
            $ovEff=$overrideMap[(string)($pItem['permission_key']??'')]??'';
            if($ovEff==='allow') $allowCat++;
            elseif($ovEff==='deny') $denyCat++;
          }
          $openCat=$firstCat||$allowCat>0||$denyCat>0;
        ?>
          <details class="admin-role-permission-category admin-user-perm-category" data-user-perm-category<?= $openCat?' open':'' ?>>
            <summary>
              <span><?= htmlspecialchars($permGroupNames[$prefix]??ucfirst(str_replace('_',' ',$prefix)),ENT_QUOTES,'UTF-8') ?></span>
              <small data-user-perm-cat-count><?= $allowCat ?> izin · <?= $denyCat ?> red / <?= count($items) ?></small>
            </summary>
            <div class="admin-role-permission-category__tools">
              <button class="btn btn-sm" type="button" data-user-perm-action="allow-category">Tümüne İzin Ver</button>
              <button class="btn btn-sm" type="button" data-user-perm-action="deny-category">Tümünü Reddet</button>
              <button class="btn btn-sm" type="button" data-user-perm-action="clear-category">Kategoriyi Sıfırla</button>
            </div>
            <div class="admin-user-perm-grid">
              <?php foreach($items as $permission):
                $pkey=(string)($permission['permission_key']??'');
                $pdesc=(string)($permission['description']??'');
                $eff=$overrideMap[$pkey]??'';
              ?>
                <div class="admin-user-perm-row" data-user-perm-row data-state="<?= htmlspecialchars($eff?:'inherit',ENT_QUOTES,'UTF-8') ?>">
                  <div class="admin-user-perm-row__info">
                    <strong><code><?= htmlspecialchars($pkey,ENT_QUOTES,'UTF-8') ?></code></strong>
                    <?php if($pdesc!==''): ?><small><?= htmlspecialchars($pdesc,ENT_QUOTES,'UTF-8') ?></small><?php endif; ?>
                  </div>
                  <div class="admin-user-perm-row__controls">
                    <label class="admin-perm-choice admin-perm-choice--allow">
                      <input type="checkbox" name="allow_permissions[]" value="<?= htmlspecialchars($pkey,ENT_QUOTES,'UTF-8') ?>" data-perm-allow<?= $eff==='allow'?' checked':'' ?>>
                      <span>İzin Ver</span>
                    </label>
                    <label class="admin-perm-choice admin-perm-choice--deny">
                      <input type="checkbox" name="deny_permissions[]" value="<?= htmlspecialchars($pkey,ENT_QUOTES,'UTF-8') ?>" data-perm-deny<?= $eff==='deny'?' checked':'' ?>>
                      <span>Reddet</span>
                    </label>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </details>
        <?php $firstCat=false; endforeach; ?>
      </div>
      <div class="admin-roles-editor__footer">
        <button class="btn btn-primary" type="submit">Özel İzinleri Kaydet</button>
      </div>
    </form>
  </section>
</section>
