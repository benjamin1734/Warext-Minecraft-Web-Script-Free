<?php
$formStatus=['draft'=>'Taslak','open'=>'Açık','closed'=>'Kapalı'];
$submissionStatus=['submitted'=>'Gönderildi','in_review'=>'İnceleniyor','accepted'=>'Kabul Edildi','rejected'=>'Reddedildi','completed'=>'Tamamlandı','closed'=>'Kapalı'];
$formOptions=[];
$formRows=[];
foreach($forms as $form){
  $formOptions[(string)$form['id']]=(string)$form['name'];
  $status=(string)$form['status'];
  $formRows[]=['cells'=>[
    'form'=>['primary'=>(string)$form['name'],'secondary'=>(string)($form['slug']??'')],
    'status'=>['status'=>$status,'label'=>$formStatus[$status]??$status],
    'questions'=>['text'=>(string)($form['question_count']??0)],
  ],'actions'=>[]];
}
$submissionRows=[];
foreach($submissions as $submission){
  $id=(int)$submission['id'];$status=(string)$submission['status'];
  $submissionRows[]=['cells'=>[
    'application'=>['primary'=>'#'.$id.' · '.(string)$submission['form_name_snapshot'],'secondary'=>(string)$submission['username']],
    'status'=>['status'=>$status,'label'=>$submissionStatus[$status]??$status],
    'date'=>['text'=>(string)($submission['submitted_at']??'')],
  ],'actions'=>[['label'=>'İncele','url'=>'/admin/applications?submission='.$id,'icon'=>'search']]];
}
?>
<section class="admin-section admin-community-v3 admin-applications-v3">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">BAŞVURULAR</div><h1>Başvuru Yönetimi</h1><p>Formları, soruları ve gerçek başvuru inceleme kuyruğunu tek merkezden yönet.</p></div>
    <span><?= count($submissionRows) ?> başvuru</span>
  </header>

  <div class="admin-community-editor-grid">
    <section class="admin-crud-card">
      <div class="admin-crud-card__head"><div><div class="eyebrow">FORM</div><h2>Başvuru Formu</h2></div></div>
      <form method="post" action="/admin/applications/forms/save" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <?= $this->render('components.admin.form-field',['name'=>'id','label'=>'ID (düzenleme)','type'=>'number','min'=>1,'help'=>'Yeni form için boş bırak.']) ?>
        <?= $this->render('components.admin.form-field',['name'=>'name','label'=>'Ad','maxlength'=>160,'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'slug','label'=>'Slug','maxlength'=>160,'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'description','label'=>'Açıklama','type'=>'textarea','rows'=>3,'maxlength'=>1000]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'status','label'=>'Durum','type'=>'select','options'=>$formStatus]) ?>
        <label class="inline"><input type="checkbox" name="allow_multiple" value="1"> Birden fazla aktif başvuruya izin ver</label>
        <button class="btn btn-primary" type="submit">Formu Kaydet</button>
      </form>
    </section>

    <section class="admin-crud-card">
      <div class="admin-crud-card__head"><div><div class="eyebrow">SORU</div><h2>Form Sorusu</h2></div></div>
      <form method="post" action="/admin/applications/questions/save" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <?= $this->render('components.admin.form-field',['name'=>'id','label'=>'ID (düzenleme)','type'=>'number','min'=>1]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'form_id','label'=>'Form','type'=>'select','options'=>$formOptions,'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'question_key','label'=>'Soru anahtarı','placeholder'=>'discord_name','required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'label','label'=>'Başlık','maxlength'=>190,'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'help_text','label'=>'Yardım metni','type'=>'textarea','rows'=>2,'maxlength'=>1000]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'question_type','label'=>'Tür','type'=>'select','options'=>['text'=>'Tek satır','textarea'=>'Uzun metin','select'=>'Seçim','radio'=>'Radyo','checkbox'=>'Onay']]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'options','label'=>'Seçenekler','type'=>'textarea','rows'=>3,'help'=>'Seçim/radyo için satır veya virgülle ayır.']) ?>
        <?= $this->render('components.admin.form-field',['name'=>'sort_order','label'=>'Sıra','type'=>'number','value'=>'0']) ?>
        <div class="admin-community-checks"><label class="inline"><input type="checkbox" name="is_required" value="1"> Zorunlu</label><label class="inline"><input type="checkbox" name="is_active" value="1" checked> Aktif</label></div>
        <button class="btn btn-primary" type="submit">Soruyu Kaydet</button>
      </form>
    </section>
  </div>

  <div class="admin-community-record-grid">
    <section class="admin-crud-panel"><header><h2>Formlar</h2><span><?= count($formRows) ?></span></header><?= $this->render('components.admin.data-table',['columns'=>[['key'=>'form','label'=>'Form'],['key'=>'status','label'=>'Durum'],['key'=>'questions','label'=>'Soru']],'rows'=>$formRows,'emptyTitle'=>'Başvuru formu yok']) ?></section>
    <section class="admin-crud-panel"><header><h2>Başvuru Kuyruğu</h2><span><?= count($submissionRows) ?></span></header><?= $this->render('components.admin.data-table',['columns'=>[['key'=>'application','label'=>'Başvuru'],['key'=>'status','label'=>'Durum'],['key'=>'date','label'=>'Tarih']],'rows'=>$submissionRows,'emptyTitle'=>'Başvuru kuyruğu boş']) ?></section>
  </div>

  <?php if($selected!==null): $selectedStatus=(string)$selected['status']; ?>
    <section class="admin-crud-panel admin-application-review-v3">
      <header>
        <div><div class="eyebrow">İNCELEME</div><h2>#<?= (int)$selected['id'] ?> · <?= htmlspecialchars((string)$selected['form_name_snapshot'],ENT_QUOTES,'UTF-8') ?></h2><p><?= htmlspecialchars((string)$selected['username'],ENT_QUOTES,'UTF-8') ?> · <?= htmlspecialchars((string)$selected['submitted_at'],ENT_QUOTES,'UTF-8') ?></p></div>
        <?= $this->render('components.admin.status-badge',['value'=>$selectedStatus,'label'=>$submissionStatus[$selectedStatus]??$selectedStatus]) ?>
      </header>

      <div class="admin-application-review-v3__answers">
        <?php foreach($selectedAnswers as $answer): $value=json_decode((string)$answer['answer_json'],true); ?>
          <article><strong><?= htmlspecialchars((string)$answer['question_label_snapshot'],ENT_QUOTES,'UTF-8') ?></strong><p><?= htmlspecialchars(is_bool($value)?($value?'Evet':'Hayır'):(is_array($value)?implode(', ',array_map('strval',$value)):(string)$value),ENT_QUOTES,'UTF-8') ?></p></article>
        <?php endforeach; ?>
        <?php if($selectedAnswers===[]): ?><?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Yanıt bulunamadı','message'=>'Bu başvuruda kayıtlı cevap yok.']) ?><?php endif; ?>
      </div>

      <?php if($selectedReplies!==[]): ?><div class="admin-application-review-v3__thread"><?php foreach($selectedReplies as $reply): ?><article class="<?= (int)$reply['is_staff']===1?'is-staff':'' ?>"><header><strong><?= htmlspecialchars((string)$reply['username'],ENT_QUOTES,'UTF-8') ?></strong><span><?= (int)$reply['is_staff']===1?'Yetkili':'Kullanıcı' ?></span></header><div class="rich-output"><?= $reply['body_html'] ?></div></article><?php endforeach; ?></div><?php endif; ?>

      <form method="post" action="/admin/applications/submissions/<?= (int)$selected['id'] ?>/review" data-admin-form class="admin-application-review-v3__form">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <?= $this->render('components.admin.form-field',['name'=>'status','label'=>'Durum','type'=>'select','value'=>$selectedStatus,'options'=>$submissionStatus]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'reply_html','label'=>'Kullanıcıya yanıt','type'=>'textarea','rows'=>5,'maxlength'=>10000,'richEditor'=>true]) ?>
        <?= $this->render('components.admin.confirm-submit',['label'=>'İncelemeyi Kaydet','variant'=>'primary','message'=>'Başvurunun inceleme durumu güncellenecek. Devam edilsin mi?']) ?>
      </form>
    </section>
  <?php endif; ?>
</section>
