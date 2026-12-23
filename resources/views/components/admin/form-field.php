<?php
$name=is_string($name??null)?$name:'';
if(preg_match('/^[a-zA-Z0-9_-]{1,64}$/',$name)!==1){return;}
$label=is_string($label??null)?$label:$name;
$type=is_string($type??null)?$type:'text';
$value=is_scalar($value??null)?(string)$value:'';
$required=($required??false)===true;
$help=is_string($help??null)?trim($help):'';
$id=is_string($id??null)&&preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,100}$/',$id)===1?$id:'admin-field-'.$name;
?>
<label class="admin-form-field" for="<?= htmlspecialchars($id,ENT_QUOTES,'UTF-8') ?>">
  <span><?= htmlspecialchars($label,ENT_QUOTES,'UTF-8') ?><?php if($required): ?> <b aria-hidden="true">*</b><?php endif; ?></span>
  <?php if($type==='select' && is_array($options??null)): ?>
    <select id="<?= htmlspecialchars($id,ENT_QUOTES,'UTF-8') ?>" name="<?= htmlspecialchars($name,ENT_QUOTES,'UTF-8') ?>"<?= $required?' required':'' ?>>
      <?php foreach($options as $optionValue=>$optionLabel): ?><option value="<?= htmlspecialchars((string)$optionValue,ENT_QUOTES,'UTF-8') ?>"<?= $value===(string)$optionValue?' selected':'' ?>><?= htmlspecialchars((string)$optionLabel,ENT_QUOTES,'UTF-8') ?></option><?php endforeach; ?>
    </select>
  <?php elseif($type==='textarea'): ?>
    <textarea id="<?= htmlspecialchars($id,ENT_QUOTES,'UTF-8') ?>" name="<?= htmlspecialchars($name,ENT_QUOTES,'UTF-8') ?>" rows="<?= max(2,min(20,(int)($rows??5))) ?>" maxlength="<?= max(1,min(20000,(int)($maxlength??5000))) ?>"<?= $required?' required':'' ?><?= !empty($richEditor)?' data-rich-editor data-rich-editor-max="'.max(1,min(20000,(int)($maxlength??5000))).'"':'' ?>><?= htmlspecialchars($value,ENT_QUOTES,'UTF-8') ?></textarea>
  <?php else: ?>
    <input id="<?= htmlspecialchars($id,ENT_QUOTES,'UTF-8') ?>" type="<?= in_array($type,['text','number','email','url','datetime-local'],true)?$type:'text' ?>" name="<?= htmlspecialchars($name,ENT_QUOTES,'UTF-8') ?>" value="<?= htmlspecialchars($value,ENT_QUOTES,'UTF-8') ?>"<?= $required?' required':'' ?><?= !empty($readonly)?' readonly':'' ?><?php if(isset($maxlength)): ?> maxlength="<?= max(1,min(1000,(int)$maxlength)) ?>"<?php endif; ?><?php if(isset($min)): ?> min="<?= htmlspecialchars((string)$min,ENT_QUOTES,'UTF-8') ?>"<?php endif; ?><?php if(isset($max)): ?> max="<?= htmlspecialchars((string)$max,ENT_QUOTES,'UTF-8') ?>"<?php endif; ?><?php if(!empty($placeholder)): ?> placeholder="<?= htmlspecialchars((string)$placeholder,ENT_QUOTES,'UTF-8') ?>"<?php endif; ?>>
  <?php endif; ?>
  <?php if($help!==''): ?><small><?= htmlspecialchars($help,ENT_QUOTES,'UTF-8') ?></small><?php endif; ?>
</label>
