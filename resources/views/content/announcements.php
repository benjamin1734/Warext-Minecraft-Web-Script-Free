<?php
$manifestContent = is_array($theme['manifest']['content'] ?? null) ? $theme['manifest']['content'] : [];
$variantValue = $manifestContent['announcement_variant'] ?? null;
$variant = is_string($variantValue) && in_array($variantValue, ['stacked','banner'], true) ? $variantValue : 'stacked';
$levelLabels=['info'=>'Bilgi','success'=>'Başarı','warning'=>'Önemli','danger'=>'Kritik'];
$announcementCategories=['server'=>'Sunucu','platform'=>'Platform','event'=>'Etkinlik','maintenance'=>'Bakım'];
$announcementIcons=['server'=>'server','platform'=>'shield','event'=>'gift','maintenance'=>'warning'];
$categoryCounts=array_fill_keys(array_keys($announcementCategories),0);
foreach($announcements as $item){$key=(string)($item['category']??'server');if(array_key_exists($key,$categoryCounts))$categoryCounts[$key]++;}
?>
<section class="content-shell announcements-v3" data-announcement-variant="<?= htmlspecialchars($variant, ENT_QUOTES, 'UTF-8') ?>">
  <?= $this->render('components.ui.breadcrumbs', ['items' => [['label' => 'Ana Sayfa', 'href' => '/'], ['label' => 'Duyurular']]]) ?>
  <header class="announcements-v3__header">
    <div class="announcements-v3__heading">
      <h1><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.ta7229717cff4', 'Duyurular'), ENT_QUOTES, 'UTF-8') ?></h1>
      <p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t30744155b767', 'Bakım, etkinlik ve topluluk için önemli bildirimler.'), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <?php if (!empty($announcements)): ?>
      <nav class="member-filter-tabs announcement-filter-tabs" aria-label="Duyuru türüne göre filtrele" data-member-filter="announcements">
        <button type="button" class="is-active" aria-pressed="true" data-filter-value="all"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.tf43a65ad8268', 'Tümü'), ENT_QUOTES, 'UTF-8') ?></button>
        <?php foreach($announcementCategories as $key=>$label): ?><button type="button" aria-pressed="false" data-filter-value="<?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?>"><?= htmlspecialchars($label,ENT_QUOTES,'UTF-8') ?></button><?php endforeach; ?>
      </nav>
    <?php endif; ?>
  </header>
  <div class="ui-container announcements-v3__body">
    <?php if (empty($announcements)): ?>
      <?= $this->render('components.ui.feedback', ['kind'=>'empty','title'=>'Aktif duyuru yok','message'=>'Şu anda görüntülenecek bir duyuru bulunmuyor.']) ?>
    <?php else: ?>
      <div class="announcements-v3__list">
        <?php foreach ($announcements as $announcement): $level=(string)($announcement['level']??'info');$safeLevel=array_key_exists($level,$levelLabels)?$level:'info';$category=(string)($announcement['category']??'server');$safeCategory=array_key_exists($category,$announcementCategories)?$category:'server'; ?>
          <article class="announcement-v3 announcement-v3--<?= htmlspecialchars($safeLevel, ENT_QUOTES, 'UTF-8') ?> announcement-v3--category-<?= htmlspecialchars($safeCategory, ENT_QUOTES, 'UTF-8') ?>" data-filter-item="announcements" data-filter-status="<?= htmlspecialchars($safeCategory,ENT_QUOTES,'UTF-8') ?>">
            <div class="announcement-v3__icon" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => $announcementIcons[$safeCategory]]) ?></div>
            <div>
              <div class="announcement-v3__meta"><div class="announcement-v3__labels"><span class="announcement-v3__kind announcement-v3__kind--category"><?= htmlspecialchars($announcementCategories[$safeCategory], ENT_QUOTES, 'UTF-8') ?></span><span class="announcement-v3__priority announcement-v3__priority--<?= htmlspecialchars($safeLevel,ENT_QUOTES,'UTF-8') ?>"><?= htmlspecialchars($levelLabels[$safeLevel], ENT_QUOTES, 'UTF-8') ?></span></div><time><?= htmlspecialchars($this->formatDateTime($announcement['published_at']??''), ENT_QUOTES, 'UTF-8') ?></time></div>
              <h2><a href="/duyuru/<?= rawurlencode((string) $announcement['slug']) ?>"><?= htmlspecialchars((string)$announcement['title'], ENT_QUOTES, 'UTF-8') ?></a></h2>
              <?php
                $announcementExcerpt = trim(preg_replace(
                    '/\s+/u',
                    ' ',
                    html_entity_decode(
                        strip_tags((string) ($announcement['body_html'] ?? '')),
                        ENT_QUOTES | ENT_HTML5,
                        'UTF-8'
                    )
                ) ?? '');
                if (mb_strlen($announcementExcerpt, 'UTF-8') > 220) {
                    $announcementExcerpt = rtrim(mb_substr($announcementExcerpt, 0, 217, 'UTF-8')) . '…';
                }
              ?>
              <?php if ($announcementExcerpt !== ''): ?><p class="announcement-v3__excerpt"><?= htmlspecialchars($announcementExcerpt, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
              <div class="announcement-v3__metrics" aria-label="Duyuru istatistikleri">
                <span><?= $this->render('components.ui.icon', ['name' => 'eye']) ?> <?= number_format((int) ($announcement['view_count'] ?? 0), 0, ',', '.') ?></span>
                <a href="/duyuru/<?= rawurlencode((string) $announcement['slug']) ?>#comments"><?= $this->render('components.ui.icon', ['name' => 'message-square']) ?> <?= (int) ($announcement['comment_count'] ?? 0) ?> yorum</a>
              </div>
              <?php if(!empty($announcement['ends_at'])): ?><small class="announcement-v3__expiry">Bitiş: <?= htmlspecialchars($formatDate($announcement['ends_at']),ENT_QUOTES,'UTF-8') ?></small><?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
