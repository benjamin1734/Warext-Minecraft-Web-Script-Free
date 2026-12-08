<?php
$manifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
$appUi = is_array($manifest['applications'] ?? null) ? $manifest['applications'] : [];
$layout = in_array(($appUi['layout'] ?? null), ['grid','list'], true) ? (string) $appUi['layout'] : 'grid';
$answerValues = is_array($answersValue ?? null) ? $answersValue : [];
?>
<section class="content-shell applications-v2 applications-v3" data-app-layout="<?= htmlspecialchars($layout, ENT_QUOTES, 'UTF-8') ?>">
  <div class="container applications-v2__shell applications-v2__form-shell">
    <nav class="support-v3__breadcrumbs" aria-label="Başvuru yolu"><a href="/">Ana Sayfa</a><span>/</span><a href="/basvurular">Açık Başvurular</a><span>/</span><strong><?= htmlspecialchars((string) $form['name'], ENT_QUOTES, 'UTF-8') ?></strong></nav>
    <header class="applications-v2__head">
      <div><div class="eyebrow">BAŞVURU FORMU</div><h1><?= htmlspecialchars((string) $form['name'], ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars((string) ($form['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p></div>
      <a class="btn" href="/basvurular"><?= $this->render('components.ui.icon',['name'=>'arrow-left']) ?> Tüm Başvurular</a>
    </header>

    <?php if (!empty($error)): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'danger','title'=>'Başvuru gönderilemedi','message'=>(string)$error]) ?><?php endif; ?>

    <?php if ($questions === []): ?>
      <?= $this->render('components.ui.feedback', ['kind'=>'empty','variant'=>'warning','title'=>'Bu form henüz hazır değil','message'=>'Başvuru formunda cevaplanabilir aktif soru bulunmuyor.','action_label'=>'Açık Başvurular','action_url'=>'/basvurular']) ?>
    <?php else: ?>
      <form class="application-v2-form application-v3-form" method="post" action="/basvurular/<?= rawurlencode((string) $form['slug']) ?>">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
        <div class="application-v2-form__progress"><span><?= count($questions) ?> soru</span><small>Zorunlu alanlar * ile işaretlidir.</small></div>

        <?php foreach ($questions as $index => $question):
          $key=(string)$question['question_key'];
          $type=(string)$question['question_type'];
          $options=[];
          if (!empty($question['options'])) {
              $decoded=json_decode((string)$question['options'],true);
              $options=is_array($decoded)?$decoded:[];
          }
          $inputId='application-'.$key;
          $current=$answerValues[$key]??null;
          $required=(int)$question['is_required']===1;
        ?>
          <div class="application-v2-field">
            <div class="application-v2-field__number" aria-hidden="true"><?= (int) $index + 1 ?></div>
            <?php if ($type === 'radio'): ?>
              <fieldset>
                <legend><?= htmlspecialchars((string) $question['label'], ENT_QUOTES, 'UTF-8') ?><?= $required ? ' *' : '' ?></legend>
                <?php if (!empty($question['help_text'])): ?><p class="muted"><?= htmlspecialchars((string) $question['help_text'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <div class="application-options">
                  <?php foreach ($options as $i => $option): ?>
                    <label class="application-v2-option">
                      <input type="radio" name="answers[<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>]" value="<?= htmlspecialchars((string)$option, ENT_QUOTES, 'UTF-8') ?>" <?= (string)$current === (string)$option ? 'checked' : '' ?><?= $required ? ' required' : '' ?>>
                      <span><?= htmlspecialchars((string)$option, ENT_QUOTES, 'UTF-8') ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </fieldset>
            <?php else: ?>
              <label for="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $question['label'], ENT_QUOTES, 'UTF-8') ?><?= $required ? ' *' : '' ?></label>
              <?php if (!empty($question['help_text'])): ?><p id="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>-help" class="muted"><?= htmlspecialchars((string) $question['help_text'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

              <?php if ($type === 'textarea'): ?>
                <textarea id="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>" name="answers[<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>]" rows="6" maxlength="5000"<?= !empty($question['help_text']) ? ' aria-describedby="'.htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8').'-help"' : '' ?><?= $required ? ' required' : '' ?>><?= htmlspecialchars(is_scalar($current) ? (string)$current : '', ENT_QUOTES, 'UTF-8') ?></textarea>
              <?php elseif ($type === 'select'): ?>
                <select id="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>" name="answers[<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>]"<?= $required ? ' required' : '' ?>>
                  <option value="">Seçiniz</option>
                  <?php foreach ($options as $option): ?><option value="<?= htmlspecialchars((string)$option, ENT_QUOTES, 'UTF-8') ?>" <?= (string)$current === (string)$option ? 'selected' : '' ?>><?= htmlspecialchars((string)$option, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                </select>
              <?php elseif ($type === 'checkbox'): ?>
                <?php $checked=in_array($current,[1,'1',true,'on','yes'],true); ?>
                <label class="application-v2-option application-v2-option--check" for="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>">
                  <input id="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>" type="checkbox" name="answers[<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>]" value="1" <?= $checked ? 'checked' : '' ?><?= $required ? ' required' : '' ?>>
                  <span>Onaylıyorum</span>
                </label>
              <?php else: ?>
                <input id="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>" name="answers[<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>]" maxlength="5000" value="<?= htmlspecialchars(is_scalar($current) ? (string)$current : '', ENT_QUOTES, 'UTF-8') ?>"<?= !empty($question['help_text']) ? ' aria-describedby="'.htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8').'-help"' : '' ?><?= $required ? ' required' : '' ?>>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>

        <div class="application-v2-form__actions">
          <button class="btn btn-primary" type="submit"><?= $this->render('components.ui.icon',['name'=>'send']) ?> Başvuruyu Gönder</button>
          <a class="btn" href="/basvurular">Vazgeç</a>
        </div>
      </form>
    <?php endif; ?>
  </div>
</section>
