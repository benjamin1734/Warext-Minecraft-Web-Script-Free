<?php
$columns=is_array($columns??null)?$columns:[];
$rows=is_array($rows??null)?$rows:[];
$emptyTitle=is_string($emptyTitle??null)?$emptyTitle:'Kayıt bulunamadı';
$emptyMessage=is_string($emptyMessage??null)?$emptyMessage:'Filtreleri değiştirerek tekrar deneyebilirsin.';
?>
<?php if($rows===[]): ?>
  <?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>$emptyTitle,'message'=>$emptyMessage]) ?>
<?php else: ?>
<div class="admin-crud-table-wrap">
  <table class="admin-crud-table">
    <thead><tr><?php foreach($columns as $column): if(!is_array($column)) continue; ?><th scope="col"><?= htmlspecialchars((string)($column['label']??''),ENT_QUOTES,'UTF-8') ?></th><?php endforeach; ?><th scope="col"><span class="sr-only">İşlemler</span></th></tr></thead>
    <tbody>
      <?php foreach($rows as $row): if(!is_array($row)) continue; $cells=is_array($row['cells']??null)?$cells=$row['cells']:[]; ?>
        <tr>
          <?php foreach($columns as $column): if(!is_array($column)) continue; $key=(string)($column['key']??''); $cell=is_array($cells[$key]??null)?$cells[$key]:['text'=>(string)($cells[$key]??'')]; ?>
            <td data-label="<?= htmlspecialchars((string)($column['label']??''),ENT_QUOTES,'UTF-8') ?>">
              <?php if(isset($cell['status'])): ?>
                <?= $this->render('components.admin.status-badge',['value'=>(string)$cell['status'],'label'=>(string)($cell['label']??$cell['status'])]) ?>
              <?php else: ?>
                <?php if(!empty($cell['avatarName'])): ?><?= $this->render('components.ui.avatar',['name'=>(string)$cell['avatarName'],'minecraftUsername'=>(string)($cell['minecraftUsername']??''),'size'=>'sm','shape'=>'square','className'=>'admin-user-table-avatar']) ?><?php endif; ?>
                <?php if(isset($cell['primary'])): ?><strong><?= htmlspecialchars((string)$cell['primary'],ENT_QUOTES,'UTF-8') ?></strong><?php elseif(isset($cell['text'])): ?><?= htmlspecialchars((string)$cell['text'],ENT_QUOTES,'UTF-8') ?><?php endif; ?>
                <?php if(!empty($cell['secondary'])): ?><small><?= htmlspecialchars((string)$cell['secondary'],ENT_QUOTES,'UTF-8') ?></small><?php endif; ?>
              <?php endif; ?>
            </td>
          <?php endforeach; ?>
          <td class="admin-crud-table__actions" data-label="İşlemler">
            <?php foreach((array)($row['actions']??[]) as $action):
              if(!is_array($action)) continue;
              $url=(string)($action['url']??'');
              if(!str_starts_with($url,'/')||str_starts_with($url,'//')) continue;
              $method = strtolower((string)($action['method'] ?? 'get'));
              $btnClass = ($action['variant'] ?? '') === 'danger' ? 'btn btn-danger-outline' : 'btn';
              $confirmText = is_string($action['confirm'] ?? null) ? trim($action['confirm']) : '';
              if ($method === 'post'):
            ?>
              <form method="post" action="<?= htmlspecialchars($url,ENT_QUOTES,'UTF-8') ?>"<?= $confirmText !== '' ? ' data-confirm="' . htmlspecialchars($confirmText,ENT_QUOTES,'UTF-8') . '"' : '' ?>>
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)($action['csrf']??''),ENT_QUOTES,'UTF-8') ?>">
                <button class="<?= $btnClass ?>" type="submit"><?= $this->render('components.ui.icon',['name'=>(string)($action['icon']??'close')]) ?> <?= htmlspecialchars((string)($action['label']??'Sil'),ENT_QUOTES,'UTF-8') ?></button>
              </form>
            <?php else: ?>
              <a class="<?= $btnClass ?>" href="<?= htmlspecialchars($url,ENT_QUOTES,'UTF-8') ?>"><?= $this->render('components.ui.icon',['name'=>(string)($action['icon']??'arrow-right')]) ?> <?= htmlspecialchars((string)($action['label']??'Aç'),ENT_QUOTES,'UTF-8') ?></a>
            <?php endif; endforeach; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
