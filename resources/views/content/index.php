<?php
use Warext\MinecraftWeb\View\Media\Artwork;
$manifestContent = is_array($theme['manifest']['content'] ?? null) ? $theme['manifest']['content'] : [];
$listingVariantValue = $manifestContent['listing_variant'] ?? null;
$listingVariant = is_string($listingVariantValue) && in_array($listingVariantValue, ['editorial','cards','compact'], true) ? $listingVariantValue : 'editorial';
$cardVariantValue = $manifestContent['card_variant'] ?? null;
$cardVariant = is_string($cardVariantValue) && in_array($cardVariantValue, ['elevated','outline','minimal'], true) ? $cardVariantValue : 'elevated';
$pageTitleText = (string) ($currentCategory['name'] ?? 'Haberler');
$pageDescription = (string) (($currentCategory['description'] ?? '') ?: 'Sunucu güncellemeleri, topluluk haberleri ve önemli gelişmeler.');
?>
<section class="content-shell content-v3" data-listing-variant="<?= htmlspecialchars($listingVariant, ENT_QUOTES, 'UTF-8') ?>" data-card-variant="<?= htmlspecialchars($cardVariant, ENT_QUOTES, 'UTF-8') ?>">
    <?= $this->render('components.ui.breadcrumbs', ['items' => [['label' => 'Ana Sayfa', 'href' => '/'], ['label' => $pageTitleText]]]) ?>
  <header class="content-v3__header">
    <div class="content-v3__heading">
      <div class="content-v3__heading-copy"><h1><?= htmlspecialchars($pageTitleText, ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?></p></div>
      <nav class="content-category-nav content-category-nav--v3" aria-label="Haber kategorileri">
        <a class="content-category-link<?= $currentCategory === null ? ' is-active' : '' ?>" href="/haberler"<?= $currentCategory === null ? ' aria-current="page"' : '' ?>>Tümü</a>
        <?php foreach ($categories as $category): $active=(int)($currentCategory['id'] ?? 0)===(int)$category['id']; ?>
          <a class="content-category-link<?= $active ? ' is-active' : '' ?>" href="/haberler/kategori/<?= rawurlencode((string)$category['slug']) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= htmlspecialchars((string)$category['name'], ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
        <a class="content-v3__announcements-link" href="/duyurular">Duyurular <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></a>
      </nav>
    </div>
  </header>

  <div class="ui-container content-v3__body">
    <?php if (empty($posts)): ?>
      <?= $this->render('components.ui.feedback', ['kind'=>'empty','title'=>'Henüz haber yok','message'=>'Bu bölümde yayımlanmış içerik bulunmuyor.']) ?>
    <?php else: ?>
      <div class="content-v3__grid">
        <?php foreach ($posts as $postIndex=>$post): $image=Artwork::post($post,(string)($theme['key']??'')); ?>
          <article class="content-v3-card content-v3-card--<?= htmlspecialchars($cardVariant, ENT_QUOTES, 'UTF-8') ?>"<?= $postIndex === 0 ? ' data-featured="true"' : '' ?>>
            <a class="content-v3-card__media" href="/haber/<?= rawurlencode((string)$post['slug']) ?>" aria-label="<?= htmlspecialchars((string)$post['title'], ENT_QUOTES, 'UTF-8') ?>">
              <?php if ($image !== ''): ?><?= Artwork::responsiveImage($image,'',['loading'=>$postIndex < 3 ? 'eager' : 'lazy','fetchpriority'=>$postIndex < 2 ? 'high' : 'auto','decoding'=>$postIndex < 3 ? 'sync' : 'async','width'=>800,'height'=>480]) ?><?php else: ?><span class="content-media-fallback" aria-hidden="true">W</span><?php endif; ?>
            </a>
            <div class="content-v3-card__body">
              <div class="content-v3-card__top">
                <span><?= htmlspecialchars((string)($post['category_name'] ?? 'Haber'), ENT_QUOTES, 'UTF-8') ?></span>
                <time><?= htmlspecialchars($this->formatDateTime($post['published_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></time>
              </div>
              <h2><a href="/haber/<?= rawurlencode((string)$post['slug']) ?>"><?= htmlspecialchars((string)$post['title'], ENT_QUOTES, 'UTF-8') ?></a></h2>
              <?php if (!empty($post['excerpt'])): ?><p><?= htmlspecialchars((string)$post['excerpt'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
              <footer>
                <span><?= htmlspecialchars((string)($post['author_username'] ?? 'Warext'), ENT_QUOTES, 'UTF-8') ?></span>
                <span><?= (int)($post['comment_count'] ?? 0) ?> yorum · <?= (int)($post['reaction_count'] ?? 0) ?> tepki</span>
              </footer>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
