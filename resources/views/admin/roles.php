<?php
$editing=is_array($editing??null)?$editing:null;
$values=is_array($formValues??null)?$formValues:[];
$selected=array_fill_keys(array_map('strval',is_array($selectedPermissions??null)?$selectedPermissions:[]),true);
$roleKey=(string)($values['role_key']??$editing['role_key']??'');
$roleName=(string)($values['name']??$editing['name']??'');
$roleId=(string)($values['role_id']??$editing['id']??'');
$locked=$editing!==null&&(string)($editing['role_key']??'')==='administrator';
$groupNames=['admin'=>'Yönetim','applications'=>'Başvurular','audit'=>'Denetim','backups'=>'Yedekleme','content'=>'İçerik','delivery'=>'Teslimatlar','forum'=>'Forum','gamification'=>'Ödül sistemi','gift_cards'=>'Hediye kartları','homepage'=>'Ana sayfa','integrations'=>'Entegrasyonlar','minecraft'=>'Minecraft','orders'=>'Siparişler','payments'=>'Ödemeler','permissions'=>'İzin kataloğu','security'=>'Güvenlik','settings'=>'Ayarlar','store'=>'Mağaza','support'=>'Destek','system'=>'Sistem','themes'=>'Temalar','updates'=>'Güncellemeler','users'=>'Kullanıcılar','vote'=>'Oy sistemi','wallet'=>'Cüzdan'];
$grouped=[];
foreach($permissions as $permission){$key=(string)($permission['permission_key']??'');$prefix=strstr($key,'.',true)?:'other';$grouped[$prefix][]=$permission;}
ksort($grouped);
?>
<section class="admin-section admin-roles-page">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">ERİŞİM KONTROLÜ</div><h1>Roller ve izinler</h1><p>Rolleri oluştur, izinlerini tek ekrandan belirle ve kullanıcı yönetiminde bu rolleri ata.</p></div>
    <a class="btn btn-primary" href="/admin/roles#role-editor">Yeni rol oluştur</a>
  </header>
  <?php if(!empty($message)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Kaydedildi','message'=>(string)$message]) ?><?php endif; ?>
  <?php if(!empty($error)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'İşlem tamamlanamadı','message'=>(string)$error]) ?><?php endif; ?>
  <section id="bulk-permissions" class="admin-v3-panel" style="margin-bottom:1rem">
    <header class="admin-v3-panel__head"><div><div class="eyebrow">TOPLU İZİN İŞLEMİ</div><h2>Birden fazla role izin ata veya kaldır</h2><p>Seçilen roller ve izinler tek işlemde güncellenir. Sistem rolleri korunur; hassas izinler için ayrı yetki gerekir.</p></div></header>
    <form method="post" action="/admin/roles/bulk-permissions" class="admin-roles-editor__form" data-admin-form>
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
      <label>İşlem<select name="operation" required><option value="grant">Seçili izinleri ata</option><option value="revoke">Seçili izinleri kaldır</option></select></label>
      <fieldset><legend>Roller</legend><div class="admin-roles-permissions"><?php foreach($roles as $role): if(in_array((string)$role['role_key'],['administrator','member'],true)) continue; ?><label><input type="checkbox" name="role_ids[]" value="<?= (int)$role['id'] ?>"><span><strong><?= htmlspecialchars((string)$role['name'],ENT_QUOTES,'UTF-8') ?></strong><small><?= htmlspecialchars((string)$role['role_key'],ENT_QUOTES,'UTF-8') ?></small></span></label><?php endforeach; ?></div></fieldset>
      <fieldset><legend>İzinler</legend><div class="admin-roles-permission-tools"><input type="search" placeholder="İzin ara…" data-role-permission-search><button class="btn btn-sm" type="button" data-role-permission-action="select">Görünenleri seç</button><button class="btn btn-sm" type="button" data-role-permission-action="clear">Seçimleri temizle</button></div><div class="admin-roles-permissions"><?php foreach($grouped as $prefix=>$items): ?><fieldset><legend><?= htmlspecialchars($groupNames[$prefix]??ucfirst(str_replace('_',' ',$prefix)),ENT_QUOTES,'UTF-8') ?></legend><?php foreach($items as $permission): $key=(string)$permission['permission_key']; ?><label data-role-permission-row><input type="checkbox" name="permission_keys[]" value="<?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?>" data-role-permission><span><strong><?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?></strong><small><?= htmlspecialchars((string)($permission['description']??''),ENT_QUOTES,'UTF-8') ?></small></span></label><?php endforeach; ?></fieldset><?php endforeach; ?></div></fieldset>
      <button class="btn btn-primary" type="submit">Toplu işlemi uygula</button>
    </form>
  </section>
  <div class="admin-roles-page__layout">
    <section id="role-list" class="admin-v3-panel">
      <header class="admin-v3-panel__head"><div><div class="eyebrow">ROL LİSTESİ</div><h2><?= count($roles) ?> rol</h2><p>Administrator rolü sistem erişimini korumak için kilitlidir.</p></div></header>
      <?php if($roles===[]): ?><?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Henüz rol yok','message'=>'Yeni bir rol oluşturarak başlayabilirsin.']) ?>
      <?php else: ?><div class="admin-roles-list">
        <?php foreach($roles as $role): $id=(int)$role['id'];$key=(string)$role['role_key'];$isProtected=in_array($key,['administrator','member'],true); ?>
          <article class="admin-roles-list__item">
            <div class="admin-roles-list__main"><strong><?= htmlspecialchars((string)$role['name'],ENT_QUOTES,'UTF-8') ?></strong><code><?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?></code><small><?= (int)$role['user_count'] ?> kullanıcı · <?= (int)$role['permission_count'] ?> izin<?= $isProtected?' · Sistem rolü':'' ?></small></div>
            <div class="admin-roles-list__actions"><a class="btn btn-sm" href="/admin/roles?edit=<?= $id ?>#role-editor"><?= $key==='administrator'?'Görüntüle':'Düzenle' ?></a>
              <?php if(!$isProtected): ?>
                <?php if((int)$role['user_count']===0): ?><form method="post" action="/admin/roles/<?= $id ?>/delete"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><button class="btn btn-sm btn-danger" type="submit" data-confirm="<?= htmlspecialchars((string)$role['name'],ENT_QUOTES,'UTF-8') ?> rolü silinsin mi? Bu işlem geri alınamaz.">Sil</button></form>
                <?php else: ?><span class="admin-roles-list__locked" title="Önce bu role atanmış kullanıcıları başka role geçir">Kullanıcı atanmış</span><?php endif; ?>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div><?php endif; ?>
    </section>

    <section id="role-editor" class="admin-v3-panel admin-roles-editor">
      <header class="admin-v3-panel__head"><div><div class="eyebrow"><?= $editing?'ROL AYARLARI':'YENİ ROL' ?></div><h2><?= $editing?htmlspecialchars((string)$editing['name'],ENT_QUOTES,'UTF-8'):'Rol oluştur' ?></h2><p>Rol anahtarı sistemde sabit kimliktir; izin seçimi erişimi belirler.</p></div><?php if($editing): ?><a class="btn btn-sm" href="/admin/roles#role-editor">Yeni rol</a><?php endif; ?></header>
      <?php if($locked): ?><div class="admin-roles-editor__form"><div class="admin-roles-editor__locked"><strong>Sistem yöneticisi rolü</strong><span>Administrator rolü ve tam izin kapsamı güvenlik için değiştirilemez. Rol, Permission QA sayfasında denetlenebilir.</span></div><a class="btn" href="/admin/permissions/qa">Permission QA’yı aç</a></div><?php else: ?>
      <form method="post" action="/admin/roles/save" class="admin-roles-editor__form" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <?php if($roleId!==''): ?><input type="hidden" name="role_id" value="<?= htmlspecialchars($roleId,ENT_QUOTES,'UTF-8') ?>"><?php endif; ?>
        <?= $this->render('components.admin.form-field',['name'=>'role_key','label'=>'Rol anahtarı','value'=>$roleKey,'placeholder'=>'örnek: moderator','maxlength'=>80,'required'=>true,'readonly'=>$editing!==null,'help'=>$editing?'Var olan rol anahtarı sabittir.':'Küçük harf ve sayı kullan; boşluk kullanma.']) ?>
        <?= $this->render('components.admin.form-field',['name'=>'name','label'=>'Görünen rol adı','value'=>$roleName,'placeholder'=>'örnek: Moderatör','maxlength'=>120,'required'=>true]) ?>
        <?php if(!$locked): ?>
          <div class="admin-roles-editor__permission-head"><div><h3>İzinler</h3><p>Seçili izinler bu role atanan tüm kullanıcılara verilir.</p></div><span data-role-permission-count><?= count($selected) ?> seçili</span></div>
          <div class="admin-roles-permission-tools"><label><span class="sr-only">İzin ara</span><input type="search" placeholder="İzin anahtarı veya açıklama ara…" data-role-permission-search></label><button class="btn btn-sm" type="button" data-role-permission-action="select">Görünenleri seç</button><button class="btn btn-sm" type="button" data-role-permission-action="clear">Seçimleri temizle</button></div>
          <div class="admin-roles-permissions">
            <?php foreach($grouped as $prefix=>$items): ?><fieldset><legend><?= htmlspecialchars($groupNames[$prefix]??ucfirst(str_replace('_',' ',$prefix)),ENT_QUOTES,'UTF-8') ?></legend>
              <?php foreach($items as $permission): $key=(string)$permission['permission_key']; ?><label data-role-permission-row><input type="checkbox" name="permissions[]" value="<?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?>" data-role-permission<?= isset($selected[$key])?' checked':'' ?>><span><strong><?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?></strong><?php if(!empty($permission['description'])): ?><small><?= htmlspecialchars((string)$permission['description'],ENT_QUOTES,'UTF-8') ?></small><?php endif; ?></span></label><?php endforeach; ?>
            </fieldset><?php endforeach; ?>
          </div>
          <div class="admin-roles-editor__warning"><strong>Hassas izinler</strong><span><code>admin.access</code>, rol/izin yönetimi, sistem ayarları ve kullanıcı izin istisnaları geniş yetki verir. Yalnız gerekli izinleri seç.</span></div>
        <?php endif; ?>
        <div class="admin-roles-editor__footer"><button class="btn btn-primary" type="submit"<?= $locked?' disabled':'' ?>><?= $editing?'Rolü ve izinleri kaydet':'Rolü oluştur' ?></button></div>
      </form>
      <?php endif; ?>
    </section>
  </div>
</section>
