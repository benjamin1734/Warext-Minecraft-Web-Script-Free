<?php
$name=is_string($name??null)?$name:'status';
$options=is_array($options??null)?$options:[];
$label=is_string($label??null)?$label:'Toplu işlem';
$submitLabel=is_string($submitLabel??null)?$submitLabel:'Uygula';
$confirm=is_string($confirm??null)?$confirm:'Seçili kayıtlar güncellenecek. Devam edilsin mi?';
?>
<div class="admin-bulk-actions" data-bulk-bar>
  <label class="admin-bulk-actions__select"><input type="checkbox" data-bulk-select-all> Tümünü seç</label>
  <label><?= htmlspecialchars($label,ENT_QUOTES,'UTF-8') ?>
    <select name="<?= htmlspecialchars($name,ENT_QUOTES,'UTF-8') ?>">
      <?php foreach($options as $value=>$optionLabel): ?><option value="<?= htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8') ?>"><?= htmlspecialchars((string)$optionLabel,ENT_QUOTES,'UTF-8') ?></option><?php endforeach; ?>
    </select>
  </label>
  <button class="btn btn-primary" type="submit" data-bulk-submit data-confirm="<?= htmlspecialchars($confirm,ENT_QUOTES,'UTF-8') ?>" disabled><?= htmlspecialchars($submitLabel,ENT_QUOTES,'UTF-8') ?></button>
</div>
