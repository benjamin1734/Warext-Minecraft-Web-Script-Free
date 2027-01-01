<?php
$url=is_string($discordUrl??null)?trim($discordUrl):'';
$guildId=trim((string)($section['data']['guild_id']??''));
$displayUrl=$url!==''?$url:'—';
$displayGuildId=$guildId!==''?$guildId:'—';
$compactNetworkRail = ($compactNetworkRail ?? false) === true;
?>
<?php if ($compactNetworkRail): ?>
  <div class="home-network-module home-network-community">
    <div class="home-discord-card">
      <div class="home-discord-card__brand"><span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'discord']) ?></span><h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t17797625c9ce', 'DISCORD'), ENT_QUOTES, 'UTF-8') ?></h2></div>
      <dl class="home-discord-card__details"><div><dt>Davet bağlantısı</dt><dd><?php if($url!==''): ?><a href="<?= htmlspecialchars($url,ENT_QUOTES,'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Discord’a Katıl</a><?php else: ?><?= htmlspecialchars($displayUrl,ENT_QUOTES,'UTF-8') ?><?php endif; ?></dd></div><div><dt>Sunucu kimliği</dt><dd><?= htmlspecialchars($displayGuildId,ENT_QUOTES,'UTF-8') ?></dd></div></dl>
    </div>
  </div>
<?php else: ?>
  <section class="home-section">
    <div class="container">
      <article class="home-discord-card home-discord-card--full">
        <div class="home-discord-card__brand"><span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'discord']) ?></span><h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t17797625c9ce', 'DISCORD'), ENT_QUOTES, 'UTF-8') ?></h2></div>
        <dl class="home-discord-card__details"><div><dt>Davet bağlantısı</dt><dd><?php if($url!==''): ?><a href="<?= htmlspecialchars($url,ENT_QUOTES,'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Discord’a Katıl</a><?php else: ?><?= htmlspecialchars($displayUrl,ENT_QUOTES,'UTF-8') ?><?php endif; ?></dd></div><div><dt>Sunucu kimliği</dt><dd><?= htmlspecialchars($displayGuildId,ENT_QUOTES,'UTF-8') ?></dd></div></dl>
      </article>
    </div>
  </section>
<?php endif; ?>
