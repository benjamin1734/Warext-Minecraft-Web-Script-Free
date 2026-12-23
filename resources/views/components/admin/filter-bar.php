<?php
$actionValue=is_string($action??null)?trim($action):'';
$actionUrl=str_starts_with($actionValue,'/')&&!str_starts_with($actionValue,'//')?$actionValue:'/admin';
$fields=is_array($fields??null)?$fields:[];
?>
<form class="admin-crud-filter" method="get" action="<?= htmlspecialchars($actionUrl,ENT_QUOTES,'UTF-8') ?>" data-admin-filter>
  <div class="admin-crud-filter__fields">
    <?php foreach($fields as $field):
      if(!is_array($field)) continue;
      $name=(string)($field['name']??'');
      if(preg_match('/^[a-zA-Z0-9_-]{1,64}$/',$name)!==1) continue;
      $label=(string)($field['label']??$name);
      $type=(string)($field['type']??'text');
      $value=is_scalar($field['value']??null)?(string)$field['value']:'';
    ?>
      <label><?= htmlspecialchars($label,ENT_QUOTES,'UTF-8') ?>
        <?php if($type==='select' && is_array($field['options']??null)): ?>
          <select name="<?= htmlspecialchars($name,ENT_QUOTES,'UTF-8') ?>">
            <?php foreach($field['options'] as $optionValue=>$optionLabel): ?>
              <option value="<?= htmlspecialchars((string)$optionValue,ENT_QUOTES,'UTF-8') ?>"<?= $value===(string)$optionValue?' selected':'' ?>><?= htmlspecialchars((string)$optionLabel,ENT_QUOTES,'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
        <?php else: ?>
          <input name="<?= htmlspecialchars($name,ENT_QUOTES,'UTF-8') ?>" value="<?= htmlspecialchars($value,ENT_QUOTES,'UTF-8') ?>" maxlength="<?= max(1,min(255,(int)($field['maxlength']??120))) ?>" placeholder="<?= htmlspecialchars((string)($field['placeholder']??''),ENT_QUOTES,'UTF-8') ?>">
        <?php endif; ?>
      </label>
    <?php endforeach; ?>
  </div>
  <div class="admin-crud-filter__actions">
    <button class="btn btn-primary" type="submit"><?= $this->render('components.ui.icon',['name'=>'search']) ?> Filtrele</button>
    <?php if(!empty($showReset)): ?><a class="btn" href="<?= htmlspecialchars($actionUrl,ENT_QUOTES,'UTF-8') ?>">Temizle</a><?php endif; ?>
  </div>
</form>
