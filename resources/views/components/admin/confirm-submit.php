<?php
$label=is_string($label??null)&&trim($label)!==''?trim($label):'Kaydet';
$message=is_string($message??null)&&trim($message)!==''?trim($message):'Bu işlemi onaylıyor musun?';
$variant=is_string($variant??null)?$variant:'';
$class='btn'.($variant==='danger'?' admin-btn-danger':($variant==='primary'?' btn-primary':''));
?>
<button class="<?= $class ?>" type="submit" data-confirm="<?= htmlspecialchars($message,ENT_QUOTES,'UTF-8') ?>"><?= htmlspecialchars($label,ENT_QUOTES,'UTF-8') ?></button>
