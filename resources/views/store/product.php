<?php
use Warext\MinecraftWeb\View\Media\Artwork;
$manifestStore=is_array($theme['manifest']['store'] ?? null)?$theme['manifest']['store']:[];
$ratioValue=(string)($manifestStore['artwork_ratio']??'4:3');
$ratio=in_array($ratioValue,['16:9','4:3','1:1','3:4'],true)?$ratioValue:'4:3';
$ratioCss=['16:9'=>'16 / 9','4:3'=>'4 / 3','1:1'=>'1 / 1','3:4'=>'3 / 4'][$ratio];
$compare=(int)($price['compare_minor'] ?? 0); $effective=(int)($price['effective_minor'] ?? 0);
$discount=$compare>$effective && $compare>0?(int)round((($compare-$effective)/$compare)*100):0;
$deliveryMode=(string)($product['delivery_mode'] ?? 'minecraft');
$deliveryReady=(bool)($deliveryReady ?? false);
$stockQuantity=(string)($product['stock_mode']??'')==='finite'
    ? max(0,(int)($product['stock_quantity']??0)) : 100000;
$orderQuantityLimit=($product['per_order_limit']??null)!==null
    ? max(1,(int)$product['per_order_limit']) : 100000;
$maxQuantity=max(1,min($stockQuantity,$orderQuantityLimit));
$firstImage=$images[0] ?? null;
$firstImageUrl=is_array($firstImage)?trim((string)($firstImage['image_url']??'')):'';
$firstImageIsBundledSvg=str_starts_with($firstImageUrl,'/assets/illustrations/')&&preg_match('/\.svg(?:\?.*)?$/i',$firstImageUrl)===1;
$fallbackArt=Artwork::product($product,(string)($theme['key']??''));
$descriptionLines=preg_split('/\R/u',trim((string)($product['description']??'')))?:[];
$productHighlights=[];
$descriptionBody=[];
foreach($descriptionLines as $descriptionLine){
    if(preg_match('/^\s*[•*-]\s+(.+)$/u',$descriptionLine,$highlightMatch)===1){
        $productHighlights[]=trim($highlightMatch[1]);
    }elseif(trim($descriptionLine)!==''){
        $descriptionBody[]=trim($descriptionLine);
    }
}
$descriptionText=implode("\n",$descriptionBody);
?>
<section class="content-shell store-product-page store-product-v3" style="--store-artwork-ratio:<?= $ratioCss ?>">
  <div class="container">
    <nav class="store-breadcrumbs" aria-label="Sayfa yolu"><a href="/magaza">Mağaza</a><span>/</span><a href="/magaza/kategori/<?= rawurlencode((string)$product['category_slug']) ?>"><?= htmlspecialchars((string)$product['category_name'], ENT_QUOTES, 'UTF-8') ?></a><span>/</span><span aria-current="page"><?= htmlspecialchars((string)$product['name'], ENT_QUOTES, 'UTF-8') ?></span></nav>
    <div class="store-product-layout">
      <div class="store-gallery<?= count($images) > 1 ? '' : ' store-gallery--single' ?>" data-store-gallery>
        <div class="store-gallery__main">
          <?php if ($firstImage !== null && !$firstImageIsBundledSvg): ?><img data-store-gallery-main src="<?= htmlspecialchars((string)$firstImage['image_url'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string)($firstImage['alt_text'] ?: $product['name']), ENT_QUOTES, 'UTF-8') ?>" loading="eager" fetchpriority="high" decoding="async"><?php elseif ($fallbackArt!==''): ?><?= Artwork::responsiveImage($fallbackArt,(string)$product['name'].' ürün görseli',['data-store-gallery-main'=>'','loading'=>'eager','fetchpriority'=>'high','decoding'=>'async']) ?><?php else: ?><div class="store-gallery__empty"><?= htmlspecialchars((string) $product['name'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
          <div class="store-gallery__badges"><?php if (!empty($product['is_featured'])): ?><span class="store-badge store-badge--featured">Öne Çıkan</span><?php endif; ?><?php if ($discount>0): ?><span class="store-badge store-badge--discount">-%<?= $discount ?></span><?php endif; ?><?php if (!$inStock): ?><span class="store-badge store-badge--danger">Stokta Yok</span><?php endif; ?></div>
          <button class="store-gallery__expand" type="button" data-store-gallery-expand aria-label="Ürün görselini büyüt"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3m13-5v3a2 2 0 0 1-2 2h-3M8 8 3 3m13 5 5-5M8 16l-5 5m13-5 5 5"/></svg></button>
        </div>
        <?php if (count($images)>1): ?><div class="store-gallery__thumbs" aria-label="Ürün görselleri"><?php foreach($images as $index=>$image): ?><button type="button" class="store-gallery__thumb<?= $index===0?' is-active':'' ?>" data-store-gallery-thumb data-src="<?= htmlspecialchars((string)$image['image_url'], ENT_QUOTES, 'UTF-8') ?>" data-alt="<?= htmlspecialchars((string)($image['alt_text'] ?: $product['name']), ENT_QUOTES, 'UTF-8') ?>" aria-label="Görsel <?= $index+1 ?>" aria-pressed="<?= $index===0?'true':'false' ?>"><img src="<?= htmlspecialchars((string)$image['image_url'], ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy" decoding="async"></button><?php endforeach; ?></div><?php endif; ?>
        <dialog class="store-gallery-viewer" data-store-gallery-dialog aria-label="Ürün görseli">
          <form method="dialog"><button class="store-gallery-viewer__close" type="submit" aria-label="Görseli kapat"><span aria-hidden="true">×</span></button></form>
          <img data-store-gallery-dialog-image alt="<?= htmlspecialchars((string)$product['name'], ENT_QUOTES, 'UTF-8') ?>">
        </dialog>
      </div>

      <aside class="store-product-summary">
        <div class="store-product-summary__top">
          <div class="eyebrow"><?= htmlspecialchars((string)$product['category_name'], ENT_QUOTES, 'UTF-8') ?></div>
          <div class="store-product-title-row"><h1><?= htmlspecialchars((string)$product['name'], ENT_QUOTES, 'UTF-8') ?></h1><div class="store-price store-price--xl"><strong><?= htmlspecialchars((string)$price['formatted'], ENT_QUOTES, 'UTF-8') ?></strong><?php if ($price['compare_formatted']!==null): ?><del><?= htmlspecialchars((string)$price['compare_formatted'], ENT_QUOTES, 'UTF-8') ?></del><?php endif; ?></div></div>
          <?php if (!empty($product['short_description'])): ?><p><?= htmlspecialchars((string)$product['short_description'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
          <?php if($productHighlights!==[]): ?><ul class="store-product-highlights" aria-label="Ürün avantajları"><?php foreach($productHighlights as $highlight): ?><li><span aria-hidden="true">✓</span><?= htmlspecialchars($highlight,ENT_QUOTES,'UTF-8') ?></li><?php endforeach; ?></ul><?php endif; ?>
        </div>
        <div class="store-product-summary__purchase">
        <?php if (!empty($price['campaign']['name'])): ?><div class="store-campaign-callout"><span>Kampanya</span><strong><?= htmlspecialchars((string)$price['campaign']['name'], ENT_QUOTES, 'UTF-8') ?></strong></div><?php endif; ?>

        <div class="store-product-facts">
          <div><span>Stok</span><strong class="<?= $inStock?'ok':'error' ?>"><?= $inStock?((string)$product['stock_mode']==='finite'?(int)$product['stock_quantity'].' adet':'Stokta'):'Tükendi' ?></strong></div>
          <div><span><?= !$deliveryReady?'Satış durumu':'Teslimat' ?></span><strong class="store-delivery-state<?= !$deliveryReady?' is-unavailable':'' ?>"><?= $deliveryMode==='inventory'?'Envantere aktarım':($deliveryReady?'Minecraft sunucusuna otomatik':'Şu an satışta değil') ?></strong></div>
          <?php if ($product['per_order_limit']!==null): ?><div><span>Sipariş limiti</span><strong><?= (int)$product['per_order_limit'] ?> adet</strong></div><?php endif; ?>
        </div>

        <?php if ($targets!==[]): ?><div class="store-server-restrictions"><span>Geçerli sunucular</span><div><?php foreach($targets as $target): ?><span class="store-server-pill"><?= htmlspecialchars((string)$target['name'], ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?></div></div><?php endif; ?>

        <div class="store-delivery-help">
          <strong><?= $deliveryMode==='inventory'?'Nasıl kullanılır?':'Teslimat nasıl çalışır?' ?></strong>
          <p><?= $deliveryMode==='inventory'
            ? 'Satın alma tamamlandığında ürün Envanterim sayfana düşer. Kullanmak istediğinde Minecraft hesabına güvenli biçimde aktarabilirsin.'
            : ($deliveryReady
              ? 'Ödeme tamamlandıktan sonra sistem ürüne bağlı güvenli komut şablonunu seçili Minecraft sunucusunda otomatik kuyruğa alır.'
              : 'Bu ürün şu an satın alınamıyor. Daha sonra tekrar kontrol edebilirsin.') ?></p>
          <?php if ($deliveryMode==='inventory' && $product['inventory_expiry_days']!==null): ?><small>Envanter kullanım süresi: <?= (int)$product['inventory_expiry_days'] ?> gün.</small><?php endif; ?>
        </div>

        <div class="store-product-actions">
        <?php if ($inStock && $deliveryReady): ?>
          <?php if (($shellUser ?? null)!==null): ?><form id="store-product-buy-form" method="post" action="/sepet/ekle" class="store-buy-box"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>"><label for="store-product-qty">Adet</label><div class="cart-qty-stepper store-product-qty-stepper"><button type="button" data-cart-quantity-step="-1" aria-label="Adedi azalt">−</button><input id="store-product-qty" type="number" name="quantity" min="1" max="<?= $maxQuantity ?>" value="1" required><button type="button" data-cart-quantity-step="1" aria-label="Adedi artır">+</button></div><button class="btn btn-primary" type="submit">Sepete Ekle</button></form>
          <?php else: ?><a class="btn btn-primary store-product-login" href="/login">Satın almak için giriş yap</a><?php endif; ?>
        <?php else: ?><button class="btn store-delivery-pending" type="button" disabled><?= $inStock?'Şu an satışta değil':'Şu anda satın alınamıyor' ?></button><?php endif; ?>
          <form method="post" action="/favoriler/degistir" class="store-favorite-toggle store-favorite-toggle--detail">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
            <input type="hidden" name="return_to" value="/magaza/urun/<?= rawurlencode((string)$product['slug']) ?>">
            <button type="submit" aria-label="<?= htmlspecialchars((string)$product['name'] . (!empty($isFavorite) ? ' favorilerden çıkar' : ' favorilere ekle'), ENT_QUOTES, 'UTF-8') ?>" aria-pressed="<?= !empty($isFavorite) ? 'true' : 'false' ?>" title="<?= !empty($isFavorite) ? 'Favorilerden çıkar' : 'Favorilere ekle' ?>"><?= $this->render('components.ui.icon', ['name' => 'heart']) ?></button>
          </form>
        </div>
        </div>
      </aside>
    </div>

    <div class="store-product-assurances" aria-label="Alışveriş bilgileri">
      <div><span aria-hidden="true">↗</span><strong><?= $deliveryMode==='inventory'?'Envanter teslimatı':($deliveryReady?'Otomatik teslimat':'Şu an satışta değil') ?></strong><small><?= $deliveryMode==='inventory'?'Ürün hesabındaki envanterine eklenir.':($deliveryReady?'Ödeme onayından sonra teslimat süreci başlar.':'Bu ürün şu an satın alınamıyor.') ?></small></div>
      <div><span aria-hidden="true">✓</span><strong>Güvenli sipariş</strong><small>Sipariş ve ödeme durumunu hesabından takip et.</small></div>
      <div><span aria-hidden="true">?</span><strong>Warext Pro desteği</strong><small>Gelişmiş destek araçları Pro sürümünde sunulur.</small></div>
    </div>

    <?php if($descriptionText!==''): ?><section class="store-description-section"><div class="store-section-heading"><span class="eyebrow">ÜRÜN DETAYLARI</span><h2>Açıklama</h2></div><div class="store-description-prose"><?= nl2br(htmlspecialchars($descriptionText, ENT_QUOTES, 'UTF-8')) ?></div></section><?php endif; ?>

    <?php if (($relatedProducts ?? [])!==[]): ?><section class="store-related-section"><div class="store-section-heading"><span class="eyebrow">BENZER ÜRÜNLER</span><h2>Bunlar da ilgini çekebilir</h2></div><div class="store-related-grid"><?php foreach($relatedProducts as $item): $pd=is_array($item['price_data']??null)?$item['price_data']:[]; ?><a class="store-related-card" href="/magaza/urun/<?= rawurlencode((string)$item['slug']) ?>"><?php $relatedArt=Artwork::product($item,(string)($theme['key']??'')); if($relatedArt!==''):?><?= Artwork::responsiveImage($relatedArt,(string)$item['name'],['loading'=>'eager','fetchpriority'=>'low','decoding'=>'async']) ?><?php else:?><span class="store-related-card__empty" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr((string) $item['name'], 0, 1, 'UTF-8'), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?><span><small><?= htmlspecialchars((string)$item['category_name'], ENT_QUOTES, 'UTF-8') ?></small><strong><?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?></strong><b><?= htmlspecialchars((string)($pd['formatted']??''), ENT_QUOTES, 'UTF-8') ?></b></span></a><?php endforeach; ?></div></section><?php endif; ?>
  </div>

  <div class="store-mobile-purchase" aria-label="Mobil satın alma">
    <div><span><?= htmlspecialchars((string)$product['name'], ENT_QUOTES, 'UTF-8') ?></span><strong><?= htmlspecialchars((string)$price['formatted'], ENT_QUOTES, 'UTF-8') ?></strong></div>
    <?php if ($inStock && $deliveryReady && ($shellUser ?? null)!==null): ?><button class="btn btn-primary" type="submit" form="store-product-buy-form">Sepete Ekle</button><?php elseif ($inStock && $deliveryReady): ?><a class="btn btn-primary" href="/login">Giriş Yap</a><?php elseif ($inStock): ?><button class="btn" type="button" disabled>Şu an satışta değil</button><?php else: ?><button class="btn" type="button" disabled>Tükendi</button><?php endif; ?>
  </div>
</section>
