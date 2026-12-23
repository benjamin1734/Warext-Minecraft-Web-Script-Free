<?php
use Warext\MinecraftWeb\View\Media\Artwork;
$config=is_array($section['config']??null)?$section['config']:[];
$data=is_array($section['data']??null)?$section['data']:[];
$posts=is_array($data['posts']??null)?$data['posts']:[];
?>
<section class="home-section home-news-featured">
  <div class="container">
    <?= $this->render('homepage.section-heading',['eyebrow'=>'Haberler','title'=>(string)($config['title']??''),'action_label'=>'Tüm Haberler','action_url'=>'/haberler']) ?>
    <?php if($posts===[]): ?>
      <?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Henüz haber yok','message'=>'Yayınlanmış içerikler burada görünecek.']) ?>
    <?php else: ?>
      <div class="home-news-grid">
        <?php foreach($posts as $index=>$post): $image=Artwork::post($post,(string)($theme['key']??'')); ?>
          <article class="home-news-card<?= $index===0?' home-news-card--lead':'' ?>">
            <a class="home-news-card__media" href="/haber/<?= rawurlencode((string)$post['slug']) ?>" aria-label="<?= htmlspecialchars((string)$post['title'],ENT_QUOTES,'UTF-8') ?>">
              <?php if($image!==''): ?><?= Artwork::responsiveImage($image,'',['loading'=>$index===0?'eager':'lazy','decoding'=>'async','width'=>960,'height'=>540]) ?><?php else: ?><span class="home-news-card__fallback" aria-hidden="true">W</span><?php endif; ?>
            </a>
            <div class="home-news-card__body">
              <div class="home-news-card__meta"><span><?= htmlspecialchars((string)($post['category_name']??'Haber'),ENT_QUOTES,'UTF-8') ?></span><?php if(!empty($post['published_at'])):?><time><?= htmlspecialchars($this->formatDateTime($post['published_at']),ENT_QUOTES,'UTF-8') ?></time><?php endif;?></div>
              <h3><a href="/haber/<?= rawurlencode((string)$post['slug']) ?>"><?= htmlspecialchars((string)$post['title'],ENT_QUOTES,'UTF-8') ?></a></h3>
              <?php if(!empty($post['excerpt'])):?><p><?= htmlspecialchars((string)$post['excerpt'],ENT_QUOTES,'UTF-8') ?></p><?php endif;?>
              <a class="home-news-card__link" href="/haber/<?= rawurlencode((string)$post['slug']) ?>">Haberi oku <?= $this->render('components.ui.icon',['name'=>'arrow-right']) ?></a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
