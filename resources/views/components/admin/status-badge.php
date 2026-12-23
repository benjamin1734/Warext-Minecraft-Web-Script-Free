<?php
$value=is_string($value??null)?trim($value):'';
$label=is_string($label??null)&&trim($label)!==''?trim($label):$value;
$safe=preg_match('/^[a-z0-9_-]{1,64}$/i',$value)===1?$value:'unknown';
?><span class="admin-status-badge" data-status="<?= htmlspecialchars($safe,ENT_QUOTES,'UTF-8') ?>"><?= htmlspecialchars($label!==''?$label:'Bilinmiyor',ENT_QUOTES,'UTF-8') ?></span>
