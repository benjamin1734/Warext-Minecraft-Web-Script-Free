<?php
$manifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
$appUi = is_array($manifest['applications'] ?? null) ? $manifest['applications'] : [];
$threadVariant = in_array(($appUi['thread_variant'] ?? null), ['cards','timeline'], true) ? (string) $appUi['thread_variant'] : 'cards';
$status=(string)($submission['status'] ?? 'submitted');
$statusLabels = [
    'submitted'=>'Gönderildi',
    'in_review'=>'İnceleniyor',
    'under_review'=>'İnceleniyor',
    'accepted'=>'Kabul Edildi',
    'rejected'=>'Reddedildi',
    'completed'=>'Tamamlandı',
    'closed'=>'Kapalı',
];
$statusLabel=$statusLabels[$status]??'İnceleniyor';
$applicationReference='WX-'.str_pad((string)(int)$submission['id'],4,'0',STR_PAD_LEFT);
$replyText=is_string($replyValue??null)?$replyValue:'';
?>
<section class="content-shell applications-v2 applications-v3 application-thread-v2" data-thread-variant="<?= htmlspecialchars($threadVariant, ENT_QUOTES, 'UTF-8') ?>">
  <div class="container applications-v2__shell">
    <nav class="support-v3__breadcrumbs" aria-label="Başvuru yolu"><a href="/">Ana Sayfa</a><span>/</span><a href="/basvurularim">Başvurularım</a><span>/</span><strong>#<?= htmlspecialchars($applicationReference, ENT_QUOTES, 'UTF-8') ?></strong></nav>
    <header class="applications-v2__head">
      <div>
        <div class="eyebrow">BAŞVURU #<?= htmlspecialchars($applicationReference, ENT_QUOTES, 'UTF-8') ?></div>
        <h1><?= htmlspecialchars((string) $submission['form_name_snapshot'], ENT_QUOTES, 'UTF-8') ?></h1>
        <div class="application-thread-v2__status"><span data-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"></span><strong><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></strong></div>
      </div>
      <a class="btn" href="/basvurularim"><?= $this->render('components.ui.icon',['name'=>'arrow-left']) ?> Başvurularım</a>
    </header>

    <?php if (!empty($error)): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'danger','title'=>'Mesaj gönderilemedi','message'=>(string)$error]) ?><?php endif; ?>

    <section class="application-thread-v2__answers" aria-labelledby="application-answers-title">
      <div class="applications-v2__section-head"><div><div class="eyebrow">GÖNDERİLEN FORM</div><h2 id="application-answers-title">Yanıtların</h2></div><span><?= count($answers) ?> yanıt</span></div>
      <div class="application-thread-v2__answer-grid">
        <?php foreach ($answers as $answer): $value=json_decode((string)$answer['answer_json'],true); ?>
          <article><strong><?= htmlspecialchars((string) $answer['question_label_snapshot'], ENT_QUOTES, 'UTF-8') ?></strong><div><?php if (is_bool($value)): ?><?= $value ? 'Evet' : 'Hayır' ?><?php elseif (is_array($value)): ?><?= htmlspecialchars(implode(', ', array_map('strval',$value)), ENT_QUOTES, 'UTF-8') ?><?php else: ?><?= nl2br(htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')) ?><?php endif; ?></div></article>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="application-thread-v2__conversation" aria-labelledby="application-thread-title">
      <div class="applications-v2__section-head"><div><div class="eyebrow">GÖRÜŞME</div><h2 id="application-thread-title">Mesajlar</h2></div><span><?= count($replies) ?> mesaj</span></div>
      <?php if ($replies === []): ?>
        <?= $this->render('components.ui.feedback', ['kind'=>'empty','title'=>'Henüz bir mesaj yok','message'=>'Yetkili veya sen yeni bir mesaj gönderdiğinde görüşme burada görünecek.']) ?>
      <?php else: ?>
        <div class="application-thread-v2__messages">
          <?php foreach ($replies as $reply): $staff=(int)$reply['is_staff']===1; ?>
            <article class="application-thread-v2__message<?= $staff ? ' is-staff' : ' is-user' ?>" id="reply-<?= (int) $reply['id'] ?>">
              <span class="application-thread-v2__avatar" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>$staff?'shield':'user']) ?></span>
              <div>
                <header><strong><?= htmlspecialchars((string) $reply['username'], ENT_QUOTES, 'UTF-8') ?></strong><span class="badge-label"><?= $staff?'Yetkili':'Sen' ?></span><time><?= htmlspecialchars($this->formatDateTime($reply['created_at']), ENT_QUOTES, 'UTF-8') ?></time></header>
                <div class="rich-output"><?= $reply['body_html'] ?></div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <?php if (!in_array($status, ['completed','closed'], true)): ?>
      <form class="application-thread-v2__reply" method="post" action="/basvurularim/<?= (int)$submission['id'] ?>/yanit">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf, ENT_QUOTES, 'UTF-8') ?>">
        <label for="application-reply">Ek mesaj</label>
        <textarea id="application-reply" name="body_html" rows="7" data-rich-editor data-rich-editor-max="10000" required><?= htmlspecialchars($replyText, ENT_QUOTES, 'UTF-8') ?></textarea>
        <button class="btn btn-primary" type="submit"><?= $this->render('components.ui.icon',['name'=>'send']) ?> Mesaj Gönder</button>
      </form>
    <?php else: ?>
      <?= $this->render('components.ui.feedback', ['kind'=>'empty','variant'=>'warning','title'=>'Başvuru tamamlandı','message'=>'Tamamlanan veya kapatılan başvurulara yeni mesaj gönderilemez.']) ?>
    <?php endif; ?>
  </div>
</section>
