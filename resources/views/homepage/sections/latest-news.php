<?php
use Warext\MinecraftWeb\View\Media\Artwork;
$config=is_array($section['config']??null)?$section['config']:[];
$data=is_array($section['data']??null)?$section['data']:[];
$posts=is_array($data['posts']??null)?$data['posts']:[];
?>
<section class="home-section home-news-latest">
  <div class="container">
    <?= $this->render('homepage.section-heading',['eyebrow'=>'Güncel','title'=>(string)($config['title']??''),'action_label'=>'Haber Merkezi','action_url'=>'/haberler']) ?>
    <?php if($posts===[]): ?>
      <?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Güncel haber yok','message'=>'Yeni yayınlar geldiğinde burada listelenecek.']) ?>
    <?php else: ?>
      <div class="home-latest-news-list">
        <?php foreach($posts as $post): $image=Artwork::post($post,(string)($theme['key']??'')); ?>
          <a class="home-latest-news-row" href="/haber/<?= rawurlencode((string)$post['slug']) ?>">
            <span class="home-latest-news-row__media"><?php if($image!==''): ?><?= Artwork::responsiveImage($image,'',['loading'=>'lazy','decoding'=>'async','width'=>240,'height'=>150]) ?><?php else: ?><span aria-hidden="true">W</span><?php endif;?></span>
            <span class="home-latest-news-row__copy"><small><?= htmlspecialchars((string)($post['category_name']??'Haber'),ENT_QUOTES,'UTF-8') ?></small><strong><?= htmlspecialchars((string)$post['title'],ENT_QUOTES,'UTF-8') ?></strong><?php if(!empty($post['excerpt'])):?><span><?= htmlspecialchars((string)$post['excerpt'],ENT_QUOTES,'UTF-8') ?></span><?php endif;?></span>
            <?= $this->render('components.ui.icon',['name'=>'arrow-right']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
