<?php
$editing=is_array($editing??null)?$editing:null;
$values=is_array($formValues??null)?$formValues:[];
$selected=array_fill_keys(array_map('strval',is_array($selectedPermissions??null)?$selectedPermissions:[]),true);
$roleKey=(string)($values['role_key']??$editing['role_key']??'');
$roleName=(string)($values['name']??$editing['name']??'');
$roleId=(string)($values['role_id']??$editing['id']??'');
$locked=$editing!==null&&in_array(strtolower((string)($editing['role_key']??'')),['administrator','admin'],true);
$isSystemRole=$editing!==null&&in_array(strtolower((string)($editing['role_key']??'')),['administrator','admin','member'],true);
$groupNames=[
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
$grouped=[];
foreach($permissions as $permission){$key=(string)($permission['permission_key']??'');$prefix=strstr($key,'.',true)?:'other';$grouped[$prefix][]=$permission;}
ksort($grouped);
?>
<section class="admin-section admin-roles-page admin-role-form-page">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">ERİŞİM KONTROLÜ</div><h1><?= $editing?'Rolü düzenle':'Yeni rol oluştur' ?></h1><p><?= $editing?'Rol bilgilerini ve kategori bazlı kutucuklardan izinlerini düzenle.':'Rol bilgilerini gir, ardından izin kategorilerindeki kutucukları işaretle.' ?></p></div>
    <div class="admin-roles-head__actions">
      <a class="btn" href="/admin/roles">← Rollere dön</a>
      <?php if($editing!==null&&!$isSystemRole&&$roleId!==''): ?>
        <form method="post" action="/admin/roles/<?= htmlspecialchars($roleId,ENT_QUOTES,'UTF-8') ?>/force-delete">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
          <button class="btn btn-danger" type="submit" data-confirm="<?= htmlspecialchars($roleName?:$roleKey,ENT_QUOTES,'UTF-8') ?> rolü kalıcı olarak silinsin mi? Bu roldeki kullanıcılar rolden ayrılacaktır.">Rolü Sil</button>
        </form>
      <?php endif; ?>
    </div>
  </header>
  <?php if(!empty($error)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'İşlem tamamlanamadı','message'=>(string)$error]) ?><?php endif; ?>
  <section class="admin-v3-panel admin-roles-editor">
    <header class="admin-v3-panel__head"><div><div class="eyebrow"><?= $editing?'ROL AYARLARI':'YENİ ROL' ?></div><h2><?= $editing?htmlspecialchars((string)$editing['name'],ENT_QUOTES,'UTF-8'):'Rol bilgileri' ?></h2><p>Rol anahtarı sistemde sabit kimliktir; kategorili izin kutucukları erişimi belirler.</p></div></header>
    <?php if($locked): ?><div class="admin-roles-editor__form"><div class="admin-roles-editor__locked"><strong>Sistem yöneticisi rolü</strong><span>Administrator rolü ve tam izin kapsamı güvenlik için değiştirilemez.</span></div><a class="btn" href="/admin/permissions/qa">Permission QA’yı aç</a></div><?php else: ?>
    <form method="post" action="/admin/roles/save" class="admin-roles-editor__form" data-admin-form>
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
      <?php if($roleId!==''): ?><input type="hidden" name="role_id" value="<?= htmlspecialchars($roleId,ENT_QUOTES,'UTF-8') ?>"><?php endif; ?>
      <?= $this->render('components.admin.form-field',['name'=>'role_key','label'=>'Rol anahtarı','value'=>$roleKey,'placeholder'=>'örnek: moderator','maxlength'=>80,'required'=>true,'readonly'=>$editing!==null,'help'=>$editing?'Var olan rol anahtarı sabittir.':'Küçük harf ve sayı kullan; boşluk kullanma.']) ?>
      <?= $this->render('components.admin.form-field',['name'=>'name','label'=>'Görünen rol adı','value'=>$roleName,'placeholder'=>'örnek: Moderatör','maxlength'=>120,'required'=>true]) ?>
      <div class="admin-roles-editor__permission-head"><div><h3>Rol izinleri</h3><p>Kategorileri dilediğin gibi bir arada açabilir ve kutucuk işaretleyerek izin verebilirsin.</p></div><span data-role-permission-count><?= count($selected) ?> seçili</span></div>
      <div class="admin-roles-permission-tools">
        <label><span class="sr-only">İzin ara</span><input type="search" placeholder="İzin anahtarı veya açıklama ara…" data-role-permission-search></label>
        <button class="btn btn-sm" type="button" data-role-permission-action="select">Görünenleri seç</button>
        <button class="btn btn-sm" type="button" data-role-permission-action="clear">Seçimleri temizle</button>
        <button class="btn btn-sm" type="button" data-role-permission-expand="open">Tümünü Aç</button>
        <button class="btn btn-sm" type="button" data-role-permission-expand="close">Tümünü Kapat</button>
      </div>
      <div class="admin-role-permission-categories">
        <?php $first=true; foreach($grouped as $prefix=>$items):
          $catSelected=0;
          foreach($items as $pItem){ if(isset($selected[(string)($pItem['permission_key']??'')])){ $catSelected++; } }
          $openCat=$first||$catSelected>0;
        ?><details class="admin-role-permission-category" data-role-permission-category<?= $openCat?' open':'' ?>><summary><span><?= htmlspecialchars($groupNames[$prefix]??ucfirst(str_replace('_',' ',$prefix)),ENT_QUOTES,'UTF-8') ?></span><small data-role-permission-category-count><?= $catSelected ?> / <?= count($items) ?></small></summary><div class="admin-role-permission-category__tools"><button class="btn btn-sm" type="button" data-role-permission-action="select-category">Bu kategoriyi seç</button><button class="btn btn-sm" type="button" data-role-permission-action="clear-category">Seçimi kaldır</button></div><div class="admin-roles-permissions"><?php foreach($items as $permission): $key=(string)$permission['permission_key']; ?><label data-role-permission-row><input type="checkbox" name="permissions[]" value="<?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?>" data-role-permission<?= isset($selected[$key])?' checked':'' ?>><span><strong><?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?></strong><?php if(!empty($permission['description'])): ?><small><?= htmlspecialchars((string)$permission['description'],ENT_QUOTES,'UTF-8') ?></small><?php endif; ?></span></label><?php endforeach; ?></div></details><?php $first=false; endforeach; ?>
      </div>
      <div class="admin-roles-editor__warning"><strong>Hassas izinler</strong><span><code>admin.access</code>, rol ve izin yönetimi, sistem ayarları ve kullanıcı izin istisnaları geniş yetki verir. Yalnız gerekli izinleri seç.</span></div>
      <div class="admin-roles-editor__footer"><a class="btn" href="/admin/roles">İptal</a><button class="btn btn-primary" type="submit"><?= $editing?'Rolü ve izinleri kaydet':'Rolü oluştur' ?></button></div>
    </form>
    <?php endif; ?>
  </section>
</section>
