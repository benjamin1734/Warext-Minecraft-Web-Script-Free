<?php
$statusLabels=[
  'active'=>'Aktif',
  'pending_verification'=>'Doğrulama Bekliyor',
  'suspended'=>'Askıda',
  'disabled'=>'Devre Dışı',
];
$tableRows=[];
foreach($users as $item){
  $id=(int)($item['id']??0);
  $userStatus=(string)($item['status']??'');
  $tableRows[]=[
    'cells'=>[
      'user'=>[
        'primary'=>(string)($item['username']??''),
        'secondary'=>(string)($item['display_name']??'') . ' · ' . (string)($item['email']??''),
        'avatarName'=>(string)($item['username']??''),
        'minecraftUsername'=>(string)($item['minecraft_username']??'') !== '' ? (string)$item['minecraft_username'] : (string)($item['username']??''),
      ],
      'minecraft'=>['primary'=>(string)($item['minecraft_username']??'') !== '' ? (string)$item['minecraft_username'] : 'Skin adı yok','secondary'=>implode(' · ', array_filter(array_map('trim', explode('||', (string)($item['role_names']??''))))) ?: 'Rol atanmamış'],
      'status'=>[
        'status'=>$userStatus,
        'label'=>$statusLabels[$userStatus]??$userStatus,
      ],
      'verified'=>['text'=>!empty($item['email_verified_at'])?'Doğrulanmış':'Doğrulanmamış'],
      'created'=>['text'=>(string)($item['created_at']??'')],
    ],
    'actions'=>[
      ['label'=>'Yönet','url'=>'/admin/users/'.$id,'icon'=>'edit-3'],
    ],
  ];
}
$pagination=is_array($pagination??null)?$pagination:['current'=>1,'total'=>1,'count'=>count($users),'base_url'=>'/admin/users'];
?>
<section class="admin-section admin-crud-page">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">HESAPLAR</div><h1>Kullanıcılar</h1><p>Kayıtlı kullanıcı hesaplarını filtrele, sayfala ve yetkili yönetim ekranına geç.</p></div>
    <span><?= (int)($pagination['count']??0) ?> kayıt</span>
  </header>

  <?= $this->render('components.admin.filter-bar',[
    'action'=>'/admin/users',
    'showReset'=>$q!==''||$status!=='',
    'fields'=>[
      ['name'=>'q','label'=>'Arama','value'=>$q,'placeholder'=>'kullanıcı, e-posta, görünen ad','maxlength'=>120],
      ['name'=>'status','label'=>'Durum','type'=>'select','value'=>$status,'options'=>[''=>'Tümü']+$statusLabels],
    ],
  ]) ?>

  <section class="admin-crud-panel">
    <?= $this->render('components.admin.data-table',[
      'columns'=>[
        ['key'=>'user','label'=>'Kullanıcı'],
        ['key'=>'minecraft','label'=>'Minecraft / Roller'],
        ['key'=>'status','label'=>'Durum'],
        ['key'=>'verified','label'=>'E-posta'],
        ['key'=>'created','label'=>'Kayıt Tarihi'],
      ],
      'rows'=>$tableRows,
      'emptyTitle'=>'Filtreye uyan kullanıcı yok',
      'emptyMessage'=>'Arama veya durum filtresini değiştirerek tekrar deneyebilirsin.',
    ]) ?>

    <?php if((int)($pagination['total']??1)>1): ?>
      <footer class="admin-crud-panel__footer">
        <?= $this->render('components.ui.pagination',[
          'current'=>(int)$pagination['current'],
          'total'=>(int)$pagination['total'],
          'baseUrl'=>(string)$pagination['base_url'],
        ]) ?>
      </footer>
    <?php endif; ?>
  </section>
</section>
