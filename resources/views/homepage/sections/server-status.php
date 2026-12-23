<?php
$config=is_array($section['config']??null)?$section['config']:[];
$variant=(string)($section['variant']??'hud');
$compactNetworkRail = ($compactNetworkRail ?? false) === true;
?>
<?php if ($compactNetworkRail): ?>
  <div class="home-network-status home-network-module">
    <?= $this->render('components.server-status', array_merge(get_defined_vars(), ['serverStatus'=>$serverStatus??[]])) ?>
  </div>
<?php else: ?>
  <section class="home-section home-server-status home-server-status--<?= htmlspecialchars($variant,ENT_QUOTES,'UTF-8') ?>">
    <div class="container"><?= $this->render('components.server-status',array_merge(get_defined_vars(),['serverStatus'=>$serverStatus??[]])) ?></div>
  </section>
<?php endif; ?>
