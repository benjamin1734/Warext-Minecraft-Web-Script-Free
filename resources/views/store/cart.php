<?php use Warext\MinecraftWeb\View\Media\Artwork; ?>
<section class="content-shell commerce-page store-cart-v4">
  <div class="container">
    <header class="cart-v4__head">
      <div><div class="eyebrow">ALIŞVERİŞ SEPETİ</div><h1><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.tb10cdc1a1f44', 'Sepetim'), ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.td4cf73ad2051', 'Ürünlerini gözden geçir, indirim kodunu uygula ve siparişini tamamla.'), ENT_QUOTES, 'UTF-8') ?></p></div>
      <a class="btn" href="/magaza"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t77f5462071d9', 'Alışverişe devam et'), ENT_QUOTES, 'UTF-8') ?></a>
    </header>
    <?php if ($message !== null): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'success','title'=>'Sepet güncellendi','message'=>(string)$message]) ?><?php endif; ?>
    <?php if ($error !== null): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'danger','title'=>'Sepet işlemi tamamlanamadı','message'=>(string)$error]) ?><?php endif; ?>
    <?php if ($quote['lines'] === []): ?>
      <?= $this->render('components.ui.feedback', ['kind'=>'empty','title'=>'Sepetin şu an boş','message'=>'Mağazadaki ürünleri keşfedip istediğin ürünü sepete ekleyebilirsin.','action_label'=>'Mağazaya Git','action_url'=>'/magaza']) ?>
    <?php else: ?>
      <div class="cart-v4__layout">
        <section class="cart-v4__items" aria-label="Sepetteki ürünler">
          <div class="cart-v4__list-head"><strong><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.t9f299878993d', 'Ürünler'), ENT_QUOTES, 'UTF-8') ?></strong><span><?= count($quote['lines']) ?> ürün</span><form method="post" action="/sepet/temizle" data-confirm="Sepetindeki tüm ürünler ve uygulanan kupon kaldırılacak. Devam edilsin mi?"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><button class="commerce-link-button" type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.t66925f144089', 'Sepeti Temizle'), ENT_QUOTES, 'UTF-8') ?></button></form></div>
          <div class="cart-line-list">
            <div class="cart-table-head" aria-hidden="true"><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t32b732522863', 'Ürün'), ENT_QUOTES, 'UTF-8') ?></span><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t2982d73f1981', 'Birim fiyat'), ENT_QUOTES, 'UTF-8') ?></span><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.tfb2a010eeea2', 'Adet'), ENT_QUOTES, 'UTF-8') ?></span><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t86e8f7f954ce', 'Toplam'), ENT_QUOTES, 'UTF-8') ?></span></div>
            <?php foreach ($quote['lines'] as $line):
              $cartStockLimit=(string)($line['stock_mode']??'')==='finite' ? max(0,(int)($line['stock_quantity']??0)) : 100000;
              $cartOrderLimit=($line['per_order_limit']??null)!==null ? max(1,(int)$line['per_order_limit']) : 100000;
              $cartQtyMax=max(1,min($cartStockLimit,$cartOrderLimit));
              $cartArt=Artwork::productThumbnail($line,(string)($theme['key']??''));
            ?>
              <article class="cart-line-v2">
                <div class="cart-line-v2__product"><div class="cart-line-v2__art"><?php if($cartArt!==''): ?><img src="<?= htmlspecialchars($cartArt,ENT_QUOTES,'UTF-8') ?>" alt="" loading="lazy" decoding="async" width="160" height="120"><?php else: ?><span aria-hidden="true">W</span><?php endif; ?></div><div class="cart-line-v2__copy"><span class="eyebrow"><?= htmlspecialchars((string)($line['category_name']??'ÜRÜN'),ENT_QUOTES,'UTF-8') ?></span><h2><?= htmlspecialchars((string)$line['name'],ENT_QUOTES,'UTF-8') ?></h2><p><?= htmlspecialchars((string)$line['unit_price_formatted'],ENT_QUOTES,'UTF-8') ?> / adet</p></div></div>
                <div class="cart-line-v2__unit" aria-label="Birim fiyat"><?= htmlspecialchars((string)$line['unit_price_formatted'],ENT_QUOTES,'UTF-8') ?></div>
                <form method="post" action="/sepet/guncelle" class="cart-qty-form"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="product_id" value="<?= (int)$line['product_id'] ?>"><div class="cart-qty-stepper"><button type="button" data-cart-quantity-step="-1" aria-label="<?= htmlspecialchars((string)$line['name'],ENT_QUOTES,'UTF-8') ?> adetini azalt">−</button><input type="number" name="quantity" min="0" max="<?= $cartQtyMax ?>" value="<?= (int)$line['quantity'] ?>" aria-label="Adet" inputmode="numeric"><button type="button" data-cart-quantity-step="1" aria-label="<?= htmlspecialchars((string)$line['name'],ENT_QUOTES,'UTF-8') ?> adetini artır">+</button></div><button class="cart-qty-save" type="submit" aria-label="Adet değişikliğini uygula" title="Adet değişikliğini uygula"><?= $this->render('components.ui.icon',['name'=>'check']) ?></button></form>
                <div class="cart-line-v2__total"><strong><?= htmlspecialchars((string)$line['line_total_formatted'],ENT_QUOTES,'UTF-8') ?></strong><form method="post" action="/sepet/kaldir"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="product_id" value="<?= (int)$line['product_id'] ?>"><button class="commerce-link-button" type="submit" aria-label="<?= htmlspecialchars((string)$line['name'],ENT_QUOTES,'UTF-8') ?> ürününü sepetten kaldır">Kaldır</button></form></div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
        <div class="cart-v4__summary-stack">
          <a class="cart-v4__coupon" href="/pro?feature=coupons"><strong>Kuponlar · Warext Pro</strong><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t56f28bf958e5', 'Kupon özelliği Pro sürümünde.'), ENT_QUOTES, 'UTF-8') ?></span></a>
          <aside class="commerce-summary cart-v4__summary" aria-label="Sipariş özeti">
            <div class="commerce-summary__head"><span class="eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.tcaaf4e5c1ee4', 'SİPARİŞ ÖZETİ'), ENT_QUOTES, 'UTF-8') ?></span><h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t86e8f7f954ce', 'Toplam'), ENT_QUOTES, 'UTF-8') ?></h2></div>
            <div class="summary-line"><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t1f0d1c2646fc', 'Ara toplam'), ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format(((int)$quote['subtotal_minor'])/100,2,',','.') ?> <?= htmlspecialchars((string)$quote['currency'],ENT_QUOTES,'UTF-8') ?></strong></div>
            <div class="summary-line"><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t37f0700640d8', 'İndirim'), ENT_QUOTES, 'UTF-8') ?></span><strong>-<?= number_format(((int)$quote['discount_minor'])/100,2,',','.') ?> <?= htmlspecialchars((string)$quote['currency'],ENT_QUOTES,'UTF-8') ?></strong></div>
            <div class="summary-line"><span>KDV (%<?= (int)$quote['tax_rate_percent'] ?>)</span><strong><?= number_format(((int)$quote['tax_minor'])/100,2,',','.') ?> <?= htmlspecialchars((string)$quote['currency'],ENT_QUOTES,'UTF-8') ?></strong></div>
            <div class="summary-line total"><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t81a016fd21bc', 'Genel toplam'), ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format(((int)$quote['total_minor'])/100,2,',','.') ?> <?= htmlspecialchars((string)$quote['currency'],ENT_QUOTES,'UTF-8') ?></strong></div>
            <form method="post" action="/checkout"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><button class="btn btn-primary commerce-primary-action" type="submit">Ödemeye Geç <?= $this->render('components.ui.icon',['name'=>'arrow-right']) ?></button></form>
            <p class="commerce-summary__hint"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t892cd68a854f', 'Ödeme adımında kullanılabilir yöntemleri görebilirsin.'), ENT_QUOTES, 'UTF-8') ?></p>
          </aside>
        </div>
        <div class="cart-v4__assurances" aria-label="Sipariş bilgileri">
          <article><span><?= $this->render('components.ui.icon',['name'=>'shield']) ?></span><div><strong>Güvenli ödeme</strong><small>Ödeme bilgileri seçtiğin sağlayıcıda işlenir.</small></div></article>
          <article><span><?= $this->render('components.ui.icon',['name'=>'package']) ?></span><div><strong>Dijital teslimat</strong><small>Siparişinin durumunu hesabından takip et.</small></div></article>
          <article><span><?= $this->render('components.ui.icon',['name'=>'message-square']) ?></span><div><strong>Destek yanında</strong><small>Sorun yaşarsan destek talebi oluştur.</small></div></article>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
