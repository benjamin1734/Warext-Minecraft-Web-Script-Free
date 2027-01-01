<?php
$config=is_array($section['config']??null)?$section['config']:[];
$data=is_array($section['data']??null)?$section['data']:[];
$stats=is_array($data['stats']??null)?$data['stats']:[];
$discordData=is_array($data['discord']??null)?$data['discord']:[];
$communityDiscordUrl=trim((string)($discordData['url']??''));
$communityGuildId=trim((string)($discordData['guild_id']??''));
$discordInviteValid=$communityDiscordUrl!==''&&filter_var($communityDiscordUrl,FILTER_VALIDATE_URL)!==false&&strtolower((string)(parse_url($communityDiscordUrl,PHP_URL_SCHEME)?:''))==='https';
if(!$discordInviteValid)$communityDiscordUrl='';
$communityGuildId=preg_match('/^[0-9]{17,20}$/',$communityGuildId)===1?$communityGuildId:'';
?>
<section class="home-section home-community-summary">
  <div class="container">
    <?= $this->render('homepage.section-heading',['eyebrow'=>'İstatistik','title'=>(string)($config['title']??'Topluluk İstatistikleri')]) ?>
    <div class="home-stat-grid home-stat-grid--community">
      <?php foreach ([['members','Aktif Üye','users'],['products','Aktif Ürün','package'],['topics','Forum Konusu','message-square'],['votes_30d','30 Günlük Oy','chart']] as [$key,$label,$icon]): ?>
        <article class="ui-stat" aria-label="<?= htmlspecialchars($label . ': ' . (string)($stats[$key]??0),ENT_QUOTES,'UTF-8') ?>">
          <span class="ui-stat__icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>$icon]) ?></span>
          <strong class="ui-stat__value ui-long-text"><?= htmlspecialchars((string)($stats[$key]??0),ENT_QUOTES,'UTF-8') ?></strong>
          <span class="ui-stat__label"><?= htmlspecialchars($label,ENT_QUOTES,'UTF-8') ?></span>
        </article>
      <?php endforeach; ?>
    </div>
    <?php if($communityDiscordUrl!==''||$communityGuildId!==''): ?><section class="home-discord-community" aria-label="Discord bağlantısı">
      <div class="home-discord-community__top"><span class="home-discord-community__mark" aria-hidden="true"><img src="/assets/discord-mark.svg" alt=""></span><div><strong><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t17797625c9ce', 'DISCORD'), ENT_QUOTES, 'UTF-8') ?></strong></div></div>
      <dl class="home-discord-community__details"><div><dt>Davet bağlantısı</dt><dd><?php if($communityDiscordUrl!==''): ?><a class="home-discord-community__join" href="<?= htmlspecialchars($communityDiscordUrl,ENT_QUOTES,'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t41c37b57047d', 'Discord’a Katıl'), ENT_QUOTES, 'UTF-8') ?></span><span aria-hidden="true">↗</span></a><?php else: ?>—<?php endif; ?></dd></div><div><dt>Sunucu kimliği</dt><dd><?= htmlspecialchars($communityGuildId!==''?$communityGuildId:'—',ENT_QUOTES,'UTF-8') ?></dd></div></dl>
    </section><?php endif; ?>
  </div>
</section>
