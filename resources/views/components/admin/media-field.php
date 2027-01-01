<?php
$name=is_string($name??null)?$name:'';
if(preg_match('/^[a-zA-Z0-9_-]{1,64}$/',$name)!==1){return;}
$label=is_string($label??null)?$label:'Görsel';
$value=is_scalar($value??null)?trim((string)$value):'';
$help=is_string($help??null)?trim($help):'Relative site yolu veya HTTPS görsel kullan.';
$id='admin-media-'.$name;
$safePreview=($value!==''&&((str_starts_with($value,'/')&&!str_starts_with($value,'//'))||preg_match('#^https://#i',$value)===1))?$value:null;
?>
<div class="admin-media-field-group">
<label class="admin-media-field" for="<?= htmlspecialchars($id,ENT_QUOTES,'UTF-8') ?>">
  <span><?= htmlspecialchars($label,ENT_QUOTES,'UTF-8') ?></span>
  <input id="<?= htmlspecialchars($id,ENT_QUOTES,'UTF-8') ?>" type="text" name="<?= htmlspecialchars($name,ENT_QUOTES,'UTF-8') ?>" value="<?= htmlspecialchars($value,ENT_QUOTES,'UTF-8') ?>" maxlength="500" placeholder="/uploads/... veya https://..." data-admin-media-input>
  <small><?= htmlspecialchars($help,ENT_QUOTES,'UTF-8') ?></small>
  <span class="admin-media-field__preview" data-admin-media-preview>
    <?php if($safePreview!==null): ?><img src="<?= htmlspecialchars($safePreview,ENT_QUOTES,'UTF-8') ?>" alt="" loading="lazy"><?php else: ?><span>Önizleme yok</span><?php endif; ?>
  </span>
</label>
</div>
