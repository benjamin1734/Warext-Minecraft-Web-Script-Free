<?php
use Warext\MinecraftWeb\View\Media\Artwork;
$config=is_array($section['config']??null)?$section['config']:[];
$data=is_array($section['data']??null)?$section['data']:[];
$products=is_array($data['products']??null)?$data['products']:[];
$variant=(string)($section['variant']??'grid');
?>
<section class="home-section home-featured-products">
  <div class="container">
    <?= $this->render('homepage.section-heading',['eyebrow'=>'Mağaza','title'=>(string)($config['title']??''),'action_label'=>'Mağazayı Aç','action_url'=>'/magaza']) ?>
    <?php if($products===[]): ?>
      <?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Öne çıkan ürün yok','message'=>'Öne çıkan aktif ürünler burada görünecek.']) ?>
    <?php else: ?>
      <div class="home-product-grid home-product-grid--<?= htmlspecialchars($variant,ENT_QUOTES,'UTF-8') ?>">
        <?php foreach($products as $product): $image=Artwork::product($product,(string)($theme['key']??'')); ?>
          <article class="ui-media-card home-product-card">
            <a class="ui-media-card__media home-product-card__media" href="/magaza/urun/<?= rawurlencode((string)$product['slug']) ?>">
              <?php if($image!==''): ?><?= Artwork::responsiveImage($image,'',['loading'=>'lazy','decoding'=>'async','width'=>800,'height'=>600]) ?><?php else: ?><span class="home-product-card__fallback" aria-hidden="true">W</span><?php endif; ?>
            </a>
            <div class="ui-media-card__body">
              <div class="ui-surface__eyebrow"><?= htmlspecialchars((string)($product['category_name']??'Ürün'),ENT_QUOTES,'UTF-8') ?></div>
              <h3><a href="/magaza/urun/<?= rawurlencode((string)$product['slug']) ?>"><?= htmlspecialchars((string)$product['name'],ENT_QUOTES,'UTF-8') ?></a></h3>
              <?php if(!empty($product['short_description'])):?><p class="ui-text-muted"><?= htmlspecialchars((string)$product['short_description'],ENT_QUOTES,'UTF-8') ?></p><?php endif;?>
              <div class="home-product-card__footer"><strong><?= htmlspecialchars((string)($product['formatted_price']??''),ENT_QUOTES,'UTF-8') ?></strong><span>İncele <?= $this->render('components.ui.icon',['name'=>'arrow-right']) ?></span></div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
