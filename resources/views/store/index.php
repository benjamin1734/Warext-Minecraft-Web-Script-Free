<?php
use Warext\MinecraftWeb\View\Media\Artwork;
$manifestStore = is_array($theme['manifest']['store'] ?? null) ? $theme['manifest']['store'] : [];
$categoryNavValue = $manifestStore['category_nav'] ?? null;
$categoryNav = is_string($categoryNavValue) && in_array($categoryNavValue, ['chips', 'sidebar'], true) ? $categoryNavValue : 'sidebar';
$ratioValue = $manifestStore['artwork_ratio'] ?? null;
$ratio = is_string($ratioValue) && in_array($ratioValue, ['16:9','4:3','1:1','3:4'], true) ? $ratioValue : '1:1';
$columnsValue = filter_var($manifestStore['desktop_columns'] ?? null, FILTER_VALIDATE_INT);
$columns = in_array($columnsValue, [3,4], true) ? $columnsValue : 3;
$cardVariantValue = $manifestStore['card_variant'] ?? null;
$cardVariant = is_string($cardVariantValue) && in_array($cardVariantValue, ['elevated','flat','outline'], true) ? $cardVariantValue : 'elevated';
$showFeaturedCategory = ($manifestStore['featured_category'] ?? false) === true;
$showCategory = ($manifestStore['show_category'] ?? true) === true;
$showStock = ($manifestStore['show_stock'] ?? true) === true;
$showComparePrice = ($manifestStore['show_compare_price'] ?? true) === true;
$ratioCss = ['16:9'=>'16 / 9','4:3'=>'4 / 3','1:1'=>'1 / 1','3:4'=>'3 / 4'][$ratio];
$activeCategoryId = (int) ($currentCategory['id'] ?? 0);
$catalogFilters = is_array($catalogFilters ?? null) ? $catalogFilters : [];
$filters = [
    'q' => trim((string) ($catalogFilters['q'] ?? '')),
    'server' => trim((string) ($catalogFilters['server'] ?? '')),
    'stock' => (string) ($catalogFilters['stock'] ?? 'all'),
    'featured' => (string) ($catalogFilters['featured'] ?? 'all'),
    'sort' => (string) ($catalogFilters['sort'] ?? 'featured'),
    'price_min' => (string) ($catalogFilters['price_min'] ?? ''),
    'price_max' => (string) ($catalogFilters['price_max'] ?? ''),
];
$storeServers = is_array($storeServers ?? null) ? $storeServers : [];
$baseCatalogPath = $currentCategory === null
    ? '/magaza'
    : '/magaza/kategori/' . rawurlencode((string) $currentCategory['slug']);
$catalogLink = static function (string $path, array $overrides = []) use ($filters): string {
    $query = array_replace($filters, $overrides);
    if (($query['q'] ?? '') === '') unset($query['q']);
    if (($query['server'] ?? '') === '') unset($query['server']);
    if (($query['stock'] ?? 'all') === 'all') unset($query['stock']);
    if (($query['featured'] ?? 'all') === 'all') unset($query['featured']);
    if (($query['sort'] ?? 'featured') === 'featured') unset($query['sort']);
    if (($query['price_min'] ?? '') === '') unset($query['price_min']);
    if (($query['price_max'] ?? '') === '') unset($query['price_max']);
    return $path . ($query !== [] ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
};
$catalogPagination = is_array($catalogPagination ?? null) ? $catalogPagination : [
    'total' => count($products), 'page' => 1, 'pages' => 1,
    'start' => count($products) > 0 ? 1 : 0, 'end' => count($products),
];
$hasCatalogFilters = $filters['q'] !== ''
    || $filters['server'] !== ''
    || $filters['stock'] !== 'all'
    || $filters['featured'] !== 'all'
    || $filters['sort'] !== 'featured';
$hasCatalogFilters = $hasCatalogFilters || $filters['price_min'] !== '' || $filters['price_max'] !== '';
$isDefaultStoreTheme = (string) ($theme['key'] ?? '') === 'default';
?>
<section class="content-shell store-v2" data-category-nav="<?= htmlspecialchars($categoryNav, ENT_QUOTES, 'UTF-8') ?>" style="--store-artwork-ratio:<?= $ratioCss ?>;--store-desktop-columns:<?= $columns ?>">
  <?= $this->render('components.ui.page-hero', [
    'eyebrow' => $isDefaultStoreTheme ? '' : 'MAĞAZA',
    'title' => (string) ($currentCategory['name'] ?? 'Mağaza'),
    'description' => (string) (($currentCategory['description'] ?? '') !== ''
        ? $currentCategory['description']
        : 'Sunucudaki deneyimini geliştiren ürünleri, paketleri ve dijital içerikleri keşfet.'),
    'variant' => 'compact',
    'primaryLabel' => $isDefaultStoreTheme ? '' : 'Sepetim',
    'primaryUrl' => $isDefaultStoreTheme ? '' : '/sepet',
    'secondaryLabel' => !$isDefaultStoreTheme && ($shellUser ?? null) !== null ? 'Siparişlerim' : '',
    'secondaryUrl' => !$isDefaultStoreTheme && ($shellUser ?? null) !== null ? '/siparisler' : '',
  ]) ?>
  <?php if (is_array($currentCategory ?? null)): ?><div class="container" style="margin-top:-1rem;margin-bottom:1.25rem"><a class="btn" href="/magaza/karsilastir/<?= rawurlencode((string)$currentCategory['slug']) ?>">Paketleri karşılaştır</a></div><?php endif; ?>
  <div class="container store-v3__body">

    <?php if ($showFeaturedCategory && $currentCategory === null && is_array($featuredCategory ?? null)): ?>
      <a class="store-featured-category" href="/magaza/kategori/<?= rawurlencode((string) $featuredCategory['slug']) ?>">
        <div class="store-featured-category__copy">
          <span class="eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra8.t4558fe739388', 'ÖNE ÇIKAN KATEGORİ'), ENT_QUOTES, 'UTF-8') ?></span>
          <strong><?= htmlspecialchars((string) $featuredCategory['name'], ENT_QUOTES, 'UTF-8') ?></strong>
          <span><?= htmlspecialchars((string) (($featuredCategory['description'] ?? '') ?: 'Öne çıkan ürünleri tek yerde incele.'), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <?php $featuredArt=Artwork::category($featuredCategory,(string)($theme['key']??'')); if ($featuredArt!==''): ?><img src="<?= htmlspecialchars($featuredArt, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy" decoding="async"><?php endif; ?>
        <span aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></span>
      </a>
    <?php endif; ?>

    <?php if ($storeServers !== []): ?>
      <nav class="store-server-nav" aria-label="Sunucuya göre ürünler">
        <a class="<?= $filters['server'] === '' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($catalogLink($baseCatalogPath, ['server' => '']), ENT_QUOTES, 'UTF-8') ?>"<?= $filters['server'] === '' ? ' aria-current="page"' : '' ?>>Tüm Sunucular</a>
        <?php foreach ($storeServers as $server): $serverSlug=(string)($server['slug']??''); $activeServer=$filters['server']===$serverSlug; ?>
          <a class="<?= $activeServer ? 'is-active' : '' ?>" href="<?= htmlspecialchars($catalogLink($baseCatalogPath, ['server' => $serverSlug]), ENT_QUOTES, 'UTF-8') ?>"<?= $activeServer ? ' aria-current="page"' : '' ?>>
            <?php if (!empty($server['is_primary'])): ?><span class="store-server-nav__dot" aria-hidden="true"></span><?php endif; ?>
            <?= htmlspecialchars((string)($server['name']??$serverSlug), ENT_QUOTES, 'UTF-8') ?>
          </a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>

    <?php if ($categories !== [] && ($categoryNav !== 'sidebar' || (string) ($theme['key'] ?? '') === 'default')): ?>
      <nav class="store-category-chips" aria-label="Mağaza kategorilerine hızlı erişim">
        <a class="<?= $activeCategoryId === 0 ? 'is-active' : '' ?>" href="<?= htmlspecialchars($catalogLink('/magaza'), ENT_QUOTES, 'UTF-8') ?>"<?= $activeCategoryId === 0 ? ' aria-current="page"' : '' ?>>Tümü</a>
        <?php foreach ($categories as $category): $active=(int)$category['id']===$activeCategoryId; ?>
          <a class="<?= $active ? 'is-active' : '' ?>" href="<?= htmlspecialchars($catalogLink('/magaza/kategori/' . rawurlencode((string)$category['slug'])), ENT_QUOTES, 'UTF-8') ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= htmlspecialchars((string)$category['name'], ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>

    <div class="store-catalog-layout">
      <form class="store-filter-bar store-filter-panel" method="get" action="<?= htmlspecialchars($baseCatalogPath, ENT_QUOTES, 'UTF-8') ?>">
      <?php if ($filters['server'] !== ''): ?><input type="hidden" name="server" value="<?= htmlspecialchars($filters['server'], ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
      <label class="store-filter-search"><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t17233932ffda', 'Ara'), ENT_QUOTES, 'UTF-8') ?></span><input type="search" name="q" value="<?= htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8') ?>" maxlength="80" placeholder="Ürün adı veya SKU"></label>
      <details class="store-filter-advanced" data-store-filter-details<?= $hasCatalogFilters ? ' open' : '' ?>>
        <summary class="store-filter-advanced__summary"><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.tb109d3add9b1', 'Filtreler ve sıralama'), ENT_QUOTES, 'UTF-8') ?></span><span class="store-filter-advanced__chevron" aria-hidden="true">⌄</span></summary>
        <div class="store-filter-advanced__content">
      <nav class="store-category-nav store-category-nav--<?= htmlspecialchars($categoryNav, ENT_QUOTES, 'UTF-8') ?>" aria-label="Mağaza kategorileri">
        <a class="store-category-link<?= $activeCategoryId === 0 ? ' is-active' : '' ?>" href="<?= htmlspecialchars($catalogLink('/magaza'), ENT_QUOTES, 'UTF-8') ?>"<?= $activeCategoryId === 0 ? ' aria-current="page"' : '' ?>>
          <span class="store-category-link__art store-category-link__all" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => 'package']) ?></span>
          <span class="store-category-link__name"><strong>Tüm Ürünler</strong><small>Kataloğa göz at</small></span>
        </a>
        <?php foreach ($categories as $category): $active=(int)$category['id']===$activeCategoryId; $categoryArtwork=Artwork::category($category,(string)($theme['key']??'')); if(empty($category['image_url'])&&str_contains(mb_strtolower((string)($category['name']??''),'UTF-8'),'anahtar'))$categoryArtwork='/assets/illustrations/key-legendary-v3.webp'; ?>
          <a class="store-category-link<?= $active ? ' is-active' : '' ?>" href="<?= htmlspecialchars($catalogLink('/magaza/kategori/' . rawurlencode((string)$category['slug'])), ENT_QUOTES, 'UTF-8') ?>"<?= $active ? ' aria-current="page"' : '' ?>>
            <?php if ($categoryArtwork !== ''): ?><span class="store-category-link__art"><img src="<?= htmlspecialchars($categoryArtwork, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="eager" decoding="sync"></span><?php endif; ?>
            <span class="store-category-link__name"><strong><?= htmlspecialchars((string)$category['name'], ENT_QUOTES, 'UTF-8') ?></strong></span>
          </a>
        <?php endforeach; ?>
      </nav>

      <fieldset class="store-price-range">
        <legend>Fiyat aralığı</legend>
        <div class="store-price-range__readout" data-price-range-readout aria-live="polite">
          <span data-price-range-low>0,00 ₺</span><span aria-hidden="true">–</span><span data-price-range-high><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.ta74fae789b27', 'Sınır yok'), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div class="store-price-range__sliders" data-price-range-sliders aria-label="Fiyat aralığını ayarla">
          <input type="range" min="0" max="10000" step="1" value="0" aria-label="En düşük fiyat kaydırıcısı" data-price-range-min>
          <input type="range" min="0" max="10000" step="1" value="10000" aria-label="En yüksek fiyat kaydırıcısı" data-price-range-max>
        </div>
        <div class="store-price-range__fields">
          <label><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.tb1985ead2b12', 'En az'), ENT_QUOTES, 'UTF-8') ?></span><input type="number" name="price_min" min="0" max="9999999" step="0.01" inputmode="decimal" value="<?= htmlspecialchars($filters['price_min'], ENT_QUOTES, 'UTF-8') ?>" placeholder="0,00" aria-label="En düşük fiyat"></label>
          <span class="store-price-range__separator" aria-hidden="true">–</span>
          <label><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t9a9ce03ce221', 'En çok'), ENT_QUOTES, 'UTF-8') ?></span><input type="number" name="price_max" min="0" max="9999999" step="0.01" inputmode="decimal" value="<?= htmlspecialchars($filters['price_max'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Sınır yok" aria-label="En yüksek fiyat"></label>
        </div>
      </fieldset>

        <label><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t7b12fdf06945', 'Stok'), ENT_QUOTES, 'UTF-8') ?></span><select name="stock"><option value="all"<?= $filters['stock']==='all'?' selected':'' ?>>Tümü</option><option value="in_stock"<?= $filters['stock']==='in_stock'?' selected':'' ?>>Stokta olanlar</option></select></label>
        <label><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra7.tf649aeb14f35', 'Vitrin'), ENT_QUOTES, 'UTF-8') ?></span><select name="featured"><option value="all"<?= $filters['featured']==='all'?' selected':'' ?>>Tümü</option><option value="1"<?= $filters['featured']==='1'?' selected':'' ?>>Öne çıkanlar</option></select></label>
        <label><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t4437eca4af60', 'Sırala'), ENT_QUOTES, 'UTF-8') ?></span><select name="sort"><option value="featured"<?= $filters['sort']==='featured'?' selected':'' ?>>Önerilen</option><option value="newest"<?= $filters['sort']==='newest'?' selected':'' ?>>En yeni</option><option value="price_asc"<?= $filters['sort']==='price_asc'?' selected':'' ?>>Fiyat: düşükten</option><option value="price_desc"<?= $filters['sort']==='price_desc'?' selected':'' ?>>Fiyat: yüksekten</option><option value="name"<?= $filters['sort']==='name'?' selected':'' ?>>Ada göre</option></select></label>
        <div class="store-filter-actions"><button class="btn btn-primary" type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra7.t08a24723d591', 'Uygula'), ENT_QUOTES, 'UTF-8') ?></button><?php if($hasCatalogFilters): ?><a class="btn" href="<?= htmlspecialchars($baseCatalogPath, ENT_QUOTES, 'UTF-8') ?>">Temizle</a><?php endif; ?></div>
        </div>
      </details>
      </form>

      <div class="store-catalog-main">
        <?php if ($hasCatalogFilters): ?>
          <nav class="store-active-filters" aria-label="Aktif katalog filtreleri">
            <span class="store-active-filters__label"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t6cfe8de4c577', 'AKTİF FİLTRELER'), ENT_QUOTES, 'UTF-8') ?></span>
            <?php if ($filters['q'] !== ''): ?><a class="store-filter-chip" href="<?= htmlspecialchars($catalogLink($baseCatalogPath, ['q'=>'']), ENT_QUOTES, 'UTF-8') ?>" aria-label="Arama filtresini kaldır"><span>Arama: <?= htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8') ?></span><b aria-hidden="true">×</b></a><?php endif; ?>
            <?php if ($filters['server'] !== ''): ?>
              <?php $selectedServerName=$filters['server'];foreach($storeServers as $server){if((string)($server['slug']??'')===$filters['server']){$selectedServerName=(string)($server['name']??$selectedServerName);break;}} ?>
              <a class="store-filter-chip" href="<?= htmlspecialchars($catalogLink($baseCatalogPath, ['server'=>'']), ENT_QUOTES, 'UTF-8') ?>" aria-label="Sunucu filtresini kaldır"><span>Sunucu: <?= htmlspecialchars($selectedServerName, ENT_QUOTES, 'UTF-8') ?></span><b aria-hidden="true">×</b></a>
            <?php endif; ?>
            <?php if ($filters['stock'] !== 'all'): ?><a class="store-filter-chip" href="<?= htmlspecialchars($catalogLink($baseCatalogPath, ['stock'=>'all']), ENT_QUOTES, 'UTF-8') ?>" aria-label="Stok filtresini kaldır"><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t1be9ace807bb', 'Stokta olanlar'), ENT_QUOTES, 'UTF-8') ?></span><b aria-hidden="true">×</b></a><?php endif; ?>
            <?php if ($filters['featured'] !== 'all'): ?><a class="store-filter-chip" href="<?= htmlspecialchars($catalogLink($baseCatalogPath, ['featured'=>'all']), ENT_QUOTES, 'UTF-8') ?>" aria-label="Vitrin filtresini kaldır"><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra8.t0f39403b0c93', 'Öne çıkanlar'), ENT_QUOTES, 'UTF-8') ?></span><b aria-hidden="true">×</b></a><?php endif; ?>
            <?php if ($filters['price_min'] !== '' || $filters['price_max'] !== ''): ?><a class="store-filter-chip" href="<?= htmlspecialchars($catalogLink($baseCatalogPath, ['price_min'=>'','price_max'=>'']), ENT_QUOTES, 'UTF-8') ?>" aria-label="Fiyat filtresini kaldır"><span>Fiyat: <?= htmlspecialchars($filters['price_min'] !== '' ? $filters['price_min'] : '0', ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars($filters['price_max'] !== '' ? $filters['price_max'] : '∞', ENT_QUOTES, 'UTF-8') ?></span><b aria-hidden="true">×</b></a><?php endif; ?>
            <?php if ($filters['sort'] !== 'featured'): ?>
              <?php $sortDescriptions=['newest'=>'En yeni','price_asc'=>'Fiyat: düşükten','price_desc'=>'Fiyat: yüksekten','name'=>'Ada göre']; ?>
              <a class="store-filter-chip" href="<?= htmlspecialchars($catalogLink($baseCatalogPath, ['sort'=>'featured']), ENT_QUOTES, 'UTF-8') ?>" aria-label="Sıralama filtresini kaldır"><span><?= htmlspecialchars($sortDescriptions[$filters['sort']]??'Sıralama', ENT_QUOTES, 'UTF-8') ?></span><b aria-hidden="true">×</b></a>
            <?php endif; ?>
          </nav>
        <?php endif; ?>

        <?php if (!($isDefaultStoreTheme && $currentCategory === null && !$hasCatalogFilters)): ?>
        <div class="store-catalog-toolbar">
          <div>
            <span class="eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.t5a1e8f39e54f', 'KATALOG'), ENT_QUOTES, 'UTF-8') ?></span>
            <strong><?= (int) $catalogPagination['total'] ?> ürün</strong>
            <?php if ((int) $catalogPagination['pages'] > 1): ?><small><?= (int) $catalogPagination['start'] ?>–<?= (int) $catalogPagination['end'] ?> gösteriliyor</small><?php endif; ?>
            <?php if ($filters['q'] !== ''): ?><small>“<?= htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8') ?>” araması</small><?php endif; ?>
          </div>
          <?php if ($currentCategory !== null): ?><a class="store-clear-filter" href="<?= htmlspecialchars($catalogLink('/magaza'), ENT_QUOTES, 'UTF-8') ?>">Tüm kategoriler</a><?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($products === []): ?>
          <div class="store-empty-state<?= $hasCatalogFilters ? ' store-empty-state--filtered' : '' ?>" role="status">
            <?php if (!$hasCatalogFilters): $siteImages=is_array($theme['manifest']['site_images']??null)?$theme['manifest']['site_images']:[]; ?><div class="store-empty-state__art" aria-hidden="true"><img src="<?= htmlspecialchars((string)($siteImages['empty_store']??'/assets/illustrations/product-crates-v1.webp'),ENT_QUOTES,'UTF-8') ?>" alt="" width="240" height="144" loading="eager" decoding="async"></div><?php endif; ?>
            <div class="store-empty-state__content">
              <h2><?= $hasCatalogFilters ? 'Filtrelere uygun ürün bulunamadı' : 'Mağaza hazırlanıyor' ?></h2>
              <p><?= $hasCatalogFilters ? 'Arama veya filtrelerini değiştirerek tekrar deneyebilirsin.' : 'Ürünler yayınlandığında burada görebilirsin.' ?></p>
              <?php if ($hasCatalogFilters || $currentCategory !== null): ?><a class="btn btn-primary" href="<?= htmlspecialchars($hasCatalogFilters ? $baseCatalogPath : '/magaza', ENT_QUOTES, 'UTF-8') ?>"><?= $hasCatalogFilters ? 'Filtreleri Temizle' : 'Tüm ürünleri gör' ?></a><?php endif; ?>
            </div>
          </div>
        <?php else: ?>
          <div class="store-product-grid" data-columns="<?= $columns ?>">
            <?php foreach ($products as $productIndex => $item):
              $priceData=is_array($item['price_data'] ?? null)?$item['price_data']:[];
              $compare=(int)($priceData['compare_minor'] ?? 0); $effective=(int)($priceData['effective_minor'] ?? 0);
              $discount=$compare>$effective && $compare>0 ? (int) round((($compare-$effective)/$compare)*100) : 0;
              $demoCatalogProduct=str_starts_with((string)($item['sku']??''),'WAREXT-DEMO-');
            ?>
              <article class="store-product-card store-product-card--<?= htmlspecialchars($cardVariant, ENT_QUOTES, 'UTF-8') ?><?= $demoCatalogProduct ? ' store-product-card--demo' : '' ?><?= empty($item['in_stock']) ? ' is-sold-out' : '' ?>">
                <a class="store-product-card__media" href="/magaza/urun/<?= rawurlencode((string)$item['slug']) ?>">
                  <?php $productArt=Artwork::product($item,(string)($theme['key']??'')); if ($productArt!==''): ?><?= Artwork::responsiveImage($productArt,(string)$item['name'],['loading'=>$productIndex < 6 ? 'eager' : 'lazy','fetchpriority'=>$productIndex < 2 ? 'high' : 'auto','decoding'=>$productIndex < 6 ? 'sync' : 'async','width'=>960,'height'=>720]) ?><?php else: ?><span class="store-product-card__placeholder" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr((string) $item['name'], 0, 1, 'UTF-8'), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                  <span class="store-product-card__badges">
                    <?php if (!empty($item['is_featured'])): ?><span class="store-badge store-badge--featured"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra8.td477fce7c3ed', 'Öne Çıkan'), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                    <?php if ($discount>0): ?><span class="store-badge store-badge--discount">-%<?= $discount ?></span><?php endif; ?>
                    <?php if ($showStock && empty($item['in_stock'])): ?><span class="store-badge store-badge--danger"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra7.tbc9e036c86f3', 'Tükendi'), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                  </span>
                  <span class="store-product-card__quick">Hızlı detay <b aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></b></span>
                </a>
                <form method="post" action="/favoriler/degistir" class="store-favorite-toggle">
                  <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                  <input type="hidden" name="return_to" value="<?= htmlspecialchars((string)($currentPath ?? '/magaza'), ENT_QUOTES, 'UTF-8') ?>">
                  <button type="submit" aria-label="<?= htmlspecialchars((string)$item['name'] . (!empty($item['is_favorite']) ? ' favorilerden çıkar' : ' favorilere ekle'), ENT_QUOTES, 'UTF-8') ?>" aria-pressed="<?= !empty($item['is_favorite']) ? 'true' : 'false' ?>" title="<?= !empty($item['is_favorite']) ? 'Favorilerden çıkar' : 'Favorilere ekle' ?>"><?= $this->render('components.ui.icon', ['name' => 'heart']) ?></button>
                </form>
                <div class="store-product-card__body">
                  <div class="store-product-card__meta">
                    <?php if ($showCategory): ?><a href="<?= htmlspecialchars($catalogLink('/magaza/kategori/' . rawurlencode((string)$item['category_slug'])), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$item['category_name'], ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?>
                  </div>
                  <h2><a href="/magaza/urun/<?= rawurlencode((string)$item['slug']) ?>"><?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8') ?></a></h2>
                  <?php if (!empty($item['short_description'])): ?><p><?= htmlspecialchars((string)$item['short_description'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                  <?php if (!empty($priceData['campaign']['name'])): ?><div class="store-campaign-label"><?= htmlspecialchars((string)$priceData['campaign']['name'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                  <div class="store-product-card__footer">
                    <div class="store-price">
                      <strong><?= htmlspecialchars((string)($priceData['formatted'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                      <?php if ($showComparePrice && !empty($priceData['compare_formatted'])): ?><del><?= htmlspecialchars((string)$priceData['compare_formatted'], ENT_QUOTES, 'UTF-8') ?></del><?php endif; ?>
                    </div>
                    <?php if (!empty($item['in_stock']) && !empty($item['delivery_ready']) && ($shellUser ?? null) !== null): ?>
                      <form method="post" action="/sepet/ekle" class="store-card-cart-form">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>"><input type="hidden" name="quantity" value="1">
                        <button class="store-card-cart-button" type="submit" aria-label="<?= htmlspecialchars((string)$item['name'].' ürününü sepete ekle', ENT_QUOTES, 'UTF-8') ?>"><?= $this->render('components.ui.icon', ['name' => 'plus']) ?><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.t6c940cddabed', 'Sepete Ekle'), ENT_QUOTES, 'UTF-8') ?></span></button>
                      </form>
                    <?php else: ?><a class="store-card-details" href="/magaza/urun/<?= rawurlencode((string)$item['slug']) ?>" aria-label="<?= htmlspecialchars((string)$item['name'].' ürününün detayını aç', ENT_QUOTES, 'UTF-8') ?>"><span><?= !empty($item['in_stock']) && empty($item['delivery_ready']) ? 'Detaylar' : 'İncele' ?></span><?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></a><?php endif; ?>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
          <?php if ((int) $catalogPagination['pages'] > 1): ?>
            <?= $this->render('components.ui.pagination', [
              'current' => (int) $catalogPagination['page'],
              'total' => (int) $catalogPagination['pages'],
              'baseUrl' => $catalogLink($baseCatalogPath),
            ]) ?>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>


