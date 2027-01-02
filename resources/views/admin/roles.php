<?php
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
$reqPath=(string)parse_url((string)($_SERVER['REQUEST_URI']??''),PHP_URL_PATH);
$isBulkView=(($_GET['tab']??'')==='bulk')||isset($_GET['bulk'])||str_ends_with(rtrim($reqPath,'/'),'/bulk-permissions');
?>
<section class="admin-section admin-roles-page">
  <header class="admin-crud-page__head">
    <div>
      <div class="eyebrow">ERİŞİM KONTROLÜ</div>
      <h1><?= $isBulkView?'Toplu İzin Yönetimi':'Rol Listesi' ?></h1>
      <p><?= $isBulkView?'Birden fazla role kategori bazlı kutucuklardan toplu izin ata veya kaldır.':'Kayıtlı rolleri görüntüle, düzenleme ekranına geç veya kullanıcısız/özel rolleri kaldır. Rol ekleme ve düzenleme ayrı sayfalarda açılır.' ?></p>
    </div>
    <div class="admin-roles-head__actions">
      <?php if($isBulkView): ?>
        <a class="btn" href="/admin/roles">← Rol Listesine Dön</a>
        <a class="btn btn-primary" href="/admin/roles/new">+ Rol Ekle</a>
      <?php else: ?>
        <a class="btn" href="/admin/roles?tab=bulk">Toplu İzin Yönetimi</a>
        <a class="btn btn-primary" href="/admin/roles/new">+ Yeni Rol Ekle</a>
      <?php endif; ?>
    </div>
  </header>
  <?php if(!empty($message)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Kaydedildi','message'=>(string)$message]) ?><?php endif; ?>
  <?php if(!empty($error)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'İşlem tamamlanamadı','message'=>(string)$error]) ?><?php endif; ?>

  <?php if($isBulkView): ?>
  <section id="bulk-permissions" class="admin-v3-panel">
    <header class="admin-v3-panel__head"><div><div class="eyebrow">TOPLU İZİN İŞLEMİ</div><h2>Birden fazla role izin ata veya kaldır</h2><p>İzinleri kategorilerine göre açıp kutucuklardan seç; ardından seçtiğin rollere aynı anda uygula.</p></div></header>
    <form method="post" action="/admin/roles/bulk-permissions" class="admin-roles-editor__form" data-admin-form>
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
      <label>İşlem<select name="operation" required><option value="grant">Seçili izinleri ata</option><option value="revoke">Seçili izinleri kaldır</option></select></label>
      <fieldset><legend>Roller</legend><div class="admin-roles-permissions"><?php foreach($roles as $role): if(in_array((string)$role['role_key'],['administrator'],true)) continue; ?><label><input type="checkbox" name="role_ids[]" value="<?= (int)$role['id'] ?>"><span><strong><?= htmlspecialchars((string)$role['name'],ENT_QUOTES,'UTF-8') ?></strong><small><?= htmlspecialchars((string)$role['role_key'],ENT_QUOTES,'UTF-8') ?></small></span></label><?php endforeach; ?></div></fieldset>
      <fieldset><legend>İzinler (Kategorili Kutucuk Seçimi)</legend>
        <div class="admin-roles-permission-tools">
          <label><span class="sr-only">İzin ara</span><input type="search" placeholder="İzin veya açıklama ara…" data-role-permission-search></label>
          <button class="btn btn-sm" type="button" data-role-permission-action="select">Görünenleri seç</button>
          <button class="btn btn-sm" type="button" data-role-permission-action="clear">Seçimleri temizle</button>
          <button class="btn btn-sm" type="button" data-role-permission-expand="open">Tümünü Aç</button>
          <button class="btn btn-sm" type="button" data-role-permission-expand="close">Tümünü Kapat</button>
        </div>
        <div class="admin-role-permission-categories">
          <?php $first=true; foreach($grouped as $prefix=>$items): ?><details class="admin-role-permission-category" data-role-permission-category<?= $first?' open':'' ?>><summary><span><?= htmlspecialchars($groupNames[$prefix]??ucfirst(str_replace('_',' ',$prefix)),ENT_QUOTES,'UTF-8') ?></span><small data-role-permission-category-count>0 / <?= count($items) ?></small></summary><div class="admin-role-permission-category__tools"><button class="btn btn-sm" type="button" data-role-permission-action="select-category">Bu kategoriyi seç</button><button class="btn btn-sm" type="button" data-role-permission-action="clear-category">Seçimi kaldır</button></div><div class="admin-roles-permissions"><?php foreach($items as $permission): $key=(string)$permission['permission_key']; ?><label data-role-permission-row><input type="checkbox" name="permission_keys[]" value="<?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?>" data-role-permission><span><strong><?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?></strong><small><?= htmlspecialchars((string)($permission['description']??''),ENT_QUOTES,'UTF-8') ?></small></span></label><?php endforeach; ?></div></details><?php $first=false; endforeach; ?>
        </div>
      </fieldset>
      <button class="btn btn-primary" type="submit">Toplu işlemi uygula</button>
    </form>
  </section>
  <?php else: ?>
  <section id="role-list" class="admin-v3-panel">
    <header class="admin-v3-panel__head"><div><div class="eyebrow">ROL LİSTESİ</div><h2><?= count($roles) ?> rol</h2><p>Administrator ve varsayılan Oyuncu (<code>member</code>) sistem rolleridir. Özel roller kaldırılabilir; rol oluşturma ve düzenleme ayrı sayfalarda yapılır.</p></div></header>
    <?php if($roles===[]): ?><?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Henüz rol yok','message'=>'Yeni bir rol oluşturarak başlayabilirsin.']) ?>
    <?php else: ?><div class="admin-roles-list">
      <?php foreach($roles as $role): $id=(int)$role['id'];$key=(string)$role['role_key'];$isProtected=in_array($key,['administrator','member'],true);$userCount=(int)$role['user_count']; ?>
        <article class="admin-roles-list__item">
          <div class="admin-roles-list__main"><strong><?= htmlspecialchars((string)$role['name'],ENT_QUOTES,'UTF-8') ?></strong><code><?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?></code><small><?= $userCount ?> kullanıcı · <?= (int)$role['permission_count'] ?> izin<?= $isProtected?($key==='member'?' · Varsayılan Oyuncu/Üye rolü':' · Sistem yöneticisi rolü'):'' ?></small></div>
          <div class="admin-roles-list__actions"><a class="btn btn-sm" href="/admin/roles/<?= $id ?>"><?= $key==='administrator'?'Görüntüle':'Düzenle' ?></a>
            <?php if(!$isProtected): ?>
              <?php if($userCount===0): ?><form method="post" action="/admin/roles/<?= $id ?>/delete"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><button class="btn btn-sm btn-danger" type="submit" data-confirm="<?= htmlspecialchars((string)$role['name'],ENT_QUOTES,'UTF-8') ?> rolü silinsin mi? Bu işlem geri alınamaz.">Sil</button></form>
              <?php else: ?><form method="post" action="/admin/roles/<?= $id ?>/force-delete"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><button class="btn btn-sm btn-danger" type="submit" data-confirm="<?= htmlspecialchars((string)$role['name'],ENT_QUOTES,'UTF-8') ?> rolü kaldırılsın mı? Bu role atanmış <?= $userCount ?> kullanıcı rolden ayrılacak (başka rolü olmayanlara Oyuncu rolü atanacaktır).">Ayır ve Sil</button></form><?php endif; ?>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div><?php endif; ?>
  </section>
  <?php endif; ?>
</section>
