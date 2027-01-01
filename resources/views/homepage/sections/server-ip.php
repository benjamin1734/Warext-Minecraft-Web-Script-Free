<?php
$config=is_array($section['config']??null)?$section['config']:[];
$data=is_array($section['data']??null)?$section['data']:[];
$server=is_array($data['server']??null)?$data['server']:null;
$address=trim((string)($config['address']??''));
if($address===''&&$server!==null)$address=(string)($server['address']??'');
$compactNetworkRail = ($compactNetworkRail ?? false) === true;
?>
<?php if ($compactNetworkRail): ?>
  <div class="home-network-module home-network-ip">
    <div>
      <div class="eyebrow">SUNUCU IP</div>
      <h2><?= htmlspecialchars((string)($config['title']??'Sunucuya Bağlan'),ENT_QUOTES,'UTF-8') ?></h2>
      <p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t46d372b75201', 'Adresi kopyala ve Minecraft üzerinden doğrudan bağlan.'), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <?php if($address!==''): ?>
      <?= $this->render('components.ui.copy-ip-button',['ip'=>$address,'label'=>(string)($config['label']??'IP Kopyala')]) ?>
    <?php else: ?>
      <span class="ui-text-muted"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t2b9ef200e26a', 'Genel sunucu adresi henüz tanımlanmadı.'), ENT_QUOTES, 'UTF-8') ?></span>
    <?php endif; ?>
  </div>
<?php else: ?>
  <section class="home-section home-server-ip">
    <div class="container ui-surface ui-surface--panel">
      <div><div class="eyebrow">Minecraft</div><h2><?= htmlspecialchars((string)($config['title']??'Sunucuya Bağlan'),ENT_QUOTES,'UTF-8') ?></h2></div>
      <?php if($address!==''): ?><?= $this->render('components.ui.copy-ip-button',['ip'=>$address,'label'=>(string)($config['label']??'IP Kopyala')]) ?><?php else: ?><span class="ui-text-muted"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t2b9ef200e26a', 'Genel sunucu adresi henüz tanımlanmadı.'), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
    </div>
  </section>
<?php endif; ?>
