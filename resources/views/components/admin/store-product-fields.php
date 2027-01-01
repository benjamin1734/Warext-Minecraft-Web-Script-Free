<?php
$item = is_array($product ?? null) ? $product : [];
$serverOptions = [];
foreach (($servers ?? []) as $server) $serverOptions[(string)$server['id']] = (string)$server['name'];
$categoryOptions = [];
foreach (($categories ?? []) as $category) $categoryOptions[(string)$category['id']] = (string)$category['name'];
$selectedServer = (string)(($selectedServerIds[0] ?? null) ?? '');
$price = number_format(((int)($item['base_price_minor'] ?? 0))/100, 2, '.', '');
$compare = ($item['compare_at_minor'] ?? null) !== null ? number_format(((int)$item['compare_at_minor'])/100, 2, '.', '') : '';
$discount = $compare !== '' && (float)$compare > (float)$price;
$command = str_replace('{username}', '%player%', (string)($consoleCommand ?? $commandsText ?? ''));
$stockMode = (string)($item['stock_mode'] ?? 'unlimited');
?>
<div class="admin-form-grid">
  <?= $this->render('components.admin.form-field',['name'=>'server_id','label'=>'Sunucu','type'=>'select','options'=>$serverOptions,'value'=>$selectedServer,'required'=>true]) ?>
  <label class="admin-form-field"><span>Kategori</span><select name="category_id" data-product-category required>
    <option value="">Kategori seçin</option>
    <?php foreach (($categories??[]) as $category): if ((int)($category['is_vip']??0)===1) continue; ?>
      <option value="<?= (int)$category['id'] ?>" data-server-id="<?= (int)($category['server_id']??0) ?>"<?= (int)($item['category_id']??0)===(int)$category['id']?' selected':'' ?>><?= htmlspecialchars((string)$category['name'],ENT_QUOTES,'UTF-8') ?></option>
    <?php endforeach; ?>
  </select></label>
</div>
<?= $this->render('components.admin.form-field',['name'=>'name','label'=>'Ürün adı','value'=>(string)($item['name']??''),'maxlength'=>190,'required'=>true]) ?>
<div data-product-base-price><?= $this->render('components.admin.form-field',['name'=>'base_price','label'=>'Fiyat','value'=>$price,'required'=>true]) ?></div>
<label class="inline"><input type="checkbox" name="discount_active" value="1" data-product-discount-toggle<?= $discount?' checked':'' ?>> İndirim açık</label>
<div class="admin-form-grid" data-product-discount-fields<?= $discount?'':' hidden' ?>>
  <?= $this->render('components.admin.form-field',['name'=>'regular_price','label'=>'İndirimsiz fiyat','value'=>$compare]) ?>
  <?= $this->render('components.admin.form-field',['name'=>'discounted_price','label'=>'İndirimli fiyat','value'=>$price]) ?>
</div>
<?= $this->render('components.admin.form-field',['name'=>'short_description','label'=>'Kısa açıklama','type'=>'textarea','rows'=>2,'maxlength'=>500,'value'=>(string)($item['short_description']??'')]) ?>
<?= $this->render('components.admin.form-field',['name'=>'description','label'=>'Açıklama','type'=>'textarea','rows'=>8,'maxlength'=>20000,'value'=>(string)($item['description']??''),'required'=>true,'richEditor'=>true]) ?>
<div class="admin-form-grid">
  <?= $this->render('components.admin.form-field',['name'=>'stock_mode','label'=>'Stok modu','type'=>'select','options'=>['unlimited'=>'Sınırsız','finite'=>'Sınırlı'],'value'=>$stockMode,'id'=>'product-stock-mode']) ?>
  <div data-product-stock-fields<?= $stockMode==='finite'?'':' hidden' ?>>
    <?= $this->render('components.admin.form-field',['name'=>'stock_quantity','label'=>'Stok adedi','type'=>'number','min'=>0,'value'=>(string)($item['stock_quantity']??0)]) ?>
  </div>
  <?= $this->render('components.admin.form-field',['name'=>'inventory_expiry_days','label'=>'Sandıkta bekleme süresi (gün)','type'=>'number','min'=>0,'max'=>3650,'value'=>(string)($item['inventory_expiry_days']??0),'help'=>'0 = süresiz']) ?>
  <?= $this->render('components.admin.form-field',['name'=>'status','label'=>'Durum','type'=>'select','options'=>['active'=>'Aktif','draft'=>'Deaktif'],'value'=>(string)($item['status']??'active')]) ?>
</div>
<label class="admin-form-field"><span>Konsola gönderilecek komut</span><input name="console_command" value="<?= htmlspecialchars($command,ENT_QUOTES,'UTF-8') ?>" maxlength="1000" placeholder="vipver %player%" required><small>İsteğe bağlı yer tutucu: <code>%player%</code> (satın alan oyuncunun Minecraft adı). İstediğiniz konsol komutunu yazabilirsiniz; komut başına <code>/</code> koymayın.</small></label>
