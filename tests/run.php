<?php
declare(strict_types=1);

$basePath = dirname(__DIR__);
require_once $basePath . '/bootstrap/autoload.php';

use Warext\MinecraftWeb\Support\CssMinifier;
use Warext\MinecraftWeb\View\Media\Artwork;

$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $message) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        return;
    }

    $failed++;
    fwrite(STDERR, "FAIL: {$message}\n");
};

$assert(
    CssMinifier::minify(".card { color: blue; }\n.card > span { margin: 0; }") === '.card{color:blue;}.card>span{margin:0;}',
    'CSS whitespace and safe punctuation are minified'
);
$assert(
    CssMinifier::minify('.box { width: calc(100% - 2rem); }') === '.box{width:calc(100% - 2rem);}',
    'calc() operator whitespace is preserved'
);
$assert(
    CssMinifier::minify('.box::after { content: "a  b"; }') === '.box::after{content:"a  b";}',
    'quoted CSS strings are preserved'
);
$assert(
    CssMinifier::minify('/* remove */ .box { color: red; }') === '.box{color:red;}',
    'ordinary comments are removed'
);
$translator = new \Warext\MinecraftWeb\Services\Localization\Translator('en');
$assert($translator->translate('Foruma Git') === 'Go to the forum', 'English catalogue translates capitalized forum links');
$assert($translator->translate('0 yorum') === '0 comments', 'English catalogue translates zero comment counts');
$assert($translator->translate('1 yorum') === '1 comment', 'English catalogue uses the singular comment count');
$assert($translator->translate('8 yorum') === '8 comments', 'English catalogue translates variable comment counts');
$assert($translator->translate('0 tepki') === '0 reactions', 'English catalogue translates zero reaction counts');
$assert($translator->translate('1 tepki') === '1 reaction', 'English catalogue uses the singular reaction count');
$assert($translator->translate('8 tepki') === '8 reactions', 'English catalogue translates variable reaction counts');
$assert(
    str_contains($translator->translateHtml('<form data-confirm="Bu mesajı silmek istediğine emin misin?">'), 'data-confirm="Are you sure you want to delete this post?"'),
    'English catalogue translates confirmation data attributes used by JavaScript'
);
$assert(
    str_contains($translator->translateHtml('<button data-copy-label="IP Kopyala">'), 'data-copy-label="Copy IP"'),
    'English catalogue translates copy-label data attributes used by JavaScript'
);
$assert(
    str_contains($translator->translateHtml('<form data-confirm="Yönetici rolü silinsin mi? Bu işlem geri alınamaz.">'), 'data-confirm="Delete the Yönetici role? This cannot be undone."'),
    'English catalogue translates interpolated role-delete confirmation text'
);
$confirmationMessages = [
    'Takip ettiğin tüm konuları bırakmak istiyor musun?',
    'Sepetindeki tüm ürünler ve uygulanan kupon kaldırılacak. Devam edilsin mi?',
    'İki aşamalı doğrulamayı kapatmak istediğine emin misin?',
    'Bu cihaz dahil tüm Beni Hatırla erişimleri kapatılacak. Devam edilsin mi?',
    'Bu üçüncü taraf tema paketini kaldırmak istiyor musun?',
    'Yayınlanmamış tüm tema değişiklikleri geri alınacak.',
    'Tema ayarları paket varsayılanlarına dönecek.',
    'Bu tema güncellemesini yedek kopyadan geri yüklemek istiyor musun?',
    'Konu moderasyon işlemi uygulanacak. Devam edilsin mi?',
    'Rapor kuyruğu kaydı kapatılacak. Devam edilsin mi?',
    'Raporlanan mesaj silinecek. Bu işlem moderasyon günlüğüne yazılır. Devam edilsin mi?',
    'Başvurunun inceleme durumu güncellenecek. Devam edilsin mi?',
    'Seçili yorumların görünürlüğü toplu olarak değiştirilecek. Devam edilsin mi?',
    'Seçili kayıtlar güncellenecek. Devam edilsin mi?',
    'Kupon silinecek. Geçmiş kullanım kayıtları korunur. Devam edilsin mi?',
    'Bu ödeme için iade işlemi başlatılacak. Bu işlem geri alınamayabilir. Devam edilsin mi?',
    'Sipariş durumu değiştirilecek. Devam edilsin mi?',
    'Ödemesi alınmış siparişin eksik teslim handoff kaydı yeniden oluşturulacak. Devam edilsin mi?',
    'Kullanıcı bakiyesi doğrudan değiştirilecek ve audit kaydı oluşacak. Devam edilsin mi?',
    'Kullanıcı cüzdanına bonus eklenecek. Devam edilsin mi?',
    'Sunucu kaydı silinecek. Ürün veya kuyruk ilişkileri nedeniyle işlem reddedilebilir. Devam edilsin mi?',
    'Kampanya silinecek. Devam edilsin mi?',
    'Bu ürün görseli silinecek. Devam edilsin mi?',
    'Ürün silinecek. Sipariş geçmişi nedeniyle işlem reddedilebilir. Devam edilsin mi?',
    'Kategori silinecek. Ürün ilişkileri nedeniyle işlem reddedilebilir. Devam edilsin mi?',
    'Bu kullanıcının aktif banı kaldırılacak. Devam edilsin mi?',
    'Bu kullanıcı site erişiminden kısıtlanacak. Devam edilsin mi?',
    'Yeni manuel backup oluşturulacak. Devam edilsin mi?',
    'Staging paketi üretim dosyalarına uygulanacak. Devam edilsin mi?',
    'Bu güncelleme rollback edilecek. Devam edilsin mi?',
    'Site homepage override silinecek ve aktif tema varsayılanına dönülecek. Devam edilsin mi?',
    'Modül durumu değiştirilecek. İlgili sayfalar ve işlemler bu durumdan etkilenecek. Devam edilsin mi?',
    'Minecraft sunucusunda önceki komutun çalışıp çalışmadığını kontrol et. Tekrar denemek aynı komutu yeniden gönderebilir. Yine de yeniden denensin mi?',
    'Önceki Minecraft komutlarının sunucuda çalışıp çalışmadığını kontrol et. Yeniden denemek bazı komutları tekrar gönderebilir. Devam edilsin mi?',
    'Bu teslimat işi iptal edilecek. Devam edilsin mi?',
    'Bu teslimat ve tamamlanmamış işleri iptal edilecek. Devam edilsin mi?',
];
foreach ($confirmationMessages as $message) {
    $assert($translator->translate($message) !== $message, 'English catalogue translates a confirmation prompt');
}

$mappedAssets = [
    '/assets/illustrations/rank-mvp-v3.png' => '/assets/illustrations/rank-mvp-v3.webp',
    '/assets/illustrations/hero-modern.jpg' => '/assets/illustrations/hero-modern.webp',
    '/assets/illustrations/news-season.jpg' => '/assets/illustrations/news-season.webp',
    '/assets/illustrations/announcement-community.jpg' => '/assets/illustrations/announcement-community.webp',
    '/assets/illustrations/rank-mvp-v3.jpg' => '/assets/illustrations/rank-mvp-v3.webp',
    '/assets/illustrations/rank-mvp-v4.png' => '/assets/illustrations/rank-mvp-v4.webp',
    '/assets/illustrations/rank-vip-v3.png' => '/assets/illustrations/rank-vip-v3.webp',
    '/assets/illustrations/crate-legendary-v3.png' => '/assets/illustrations/crate-legendary-v3.webp',
    '/assets/illustrations/key-legendary-v3.png' => '/assets/illustrations/key-legendary-v3.webp',
    '/assets/illustrations/coin-stack-v3.png' => '/assets/illustrations/coin-stack-v3.webp',
];
foreach ($mappedAssets as $source => $optimized) {
    $assert(Artwork::optimizedUrl($source) === $optimized, "Known starter art maps to {$optimized}");
    $localPath = $basePath . '/public' . str_replace('/', DIRECTORY_SEPARATOR, $optimized);
    $assert(is_file($localPath), "Optimized artwork exists: {$optimized}");
    $assert(!is_file($basePath . '/public' . str_replace('/', DIRECTORY_SEPARATOR, $source)), "Oversized source is absent: {$source}");
}
$assert(
    Artwork::optimizedUrl('/assets/illustrations/rank-mvp-v3.png?v=4') === '/assets/illustrations/rank-mvp-v3.webp?v=4',
    'Artwork URL query strings are preserved'
);
$assert(
    Artwork::optimizedUrl('/uploads/custom-image.png') === '/uploads/custom-image.png',
    'User-uploaded URLs are not rewritten'
);
$assert(
    Artwork::optimizedUrl('https://cdn.example.test/image.png') === 'https://cdn.example.test/image.png',
    'External URLs are not rewritten'
);
$assert(
    str_contains(Artwork::responsiveImage('/assets/illustrations/rank-mvp-v3.png', 'MVP'), 'src="/assets/illustrations/rank-mvp-v3.webp"'),
    'Responsive artwork renders the optimized source directly'
);

$pwaManifestPath = $basePath . '/public/manifest.webmanifest';
$pwaWorkerPath = $basePath . '/public/sw.js';
$publicLayout = file_get_contents($basePath . '/resources/views/layouts/public.php');
$pwaManifest = is_file($pwaManifestPath)
    ? json_decode((string) file_get_contents($pwaManifestPath), true)
    : null;
$pwaWorker = is_file($pwaWorkerPath) ? (string) file_get_contents($pwaWorkerPath) : '';
$assert(is_array($pwaManifest) && ($pwaManifest['display'] ?? null) === 'standalone', 'PWA manifest enables standalone installation');
$assert(is_array($pwaManifest) && ($pwaManifest['icons'][0]['src'] ?? null) === '/assets/brand/warext-server-logo-v1.png', 'PWA manifest uses the site logo');
$assert(is_string($publicLayout) && str_contains($publicLayout, 'rel="manifest"'), 'Public layout links the PWA manifest');
$appCoreCss = (string) @file_get_contents($basePath . '/public/assets/app.css');
$adminCss = (string) @file_get_contents($basePath . '/public/assets/app-admin.css');
$homeCss = (string) @file_get_contents($basePath . '/public/assets/app-home.css');
$assert($appCoreCss !== '' && $adminCss !== '' && $homeCss !== '', 'Shared, admin, and homepage CSS bundles are built');
$assert(!str_contains($appCoreCss, '.admin-sidebar') && str_contains($adminCss, '.admin-sidebar'), 'Admin-only styles are kept out of the shared bundle');
$assert(str_contains($homeCss, '.home-hero'), 'Homepage bundle includes homepage-scoped styles');
$assert(is_string($publicLayout) && str_contains($publicLayout, "'assets/app-' . \$cssRoute"), 'Public routes select their page CSS bundle');
$assert(is_string($publicLayout) && str_contains($publicLayout, "register('/sw.js')"), 'Public layout registers the service worker');
$assert(str_contains($pwaWorker, "request.mode === 'navigate'") && str_contains($pwaWorker, "caches.match('/offline.html')"), 'Service worker provides an offline navigation fallback');
$assert(!preg_match('/caches\.match\([^)]*(?:request|url)[^)]*\).*navigation/i', $pwaWorker), 'Service worker does not serve cached private pages');
$assert(is_file($basePath . '/public/offline.html'), 'Offline fallback document exists');

$sdkBrand = [
    'siteBrand' => [
        'site_name' => 'Aether <MC>',
        'brand_short' => 'AETHER',
        'tagline' => 'Skyblock & Survival',
        'logo' => '/uploads/site-logo.png',
        'logo_light' => '/uploads/site-logo-light.png',
        'logo_dark' => '/uploads/site-logo-dark.png',
        'favicon' => '/uploads/site-fav.png',
    ],
    'serverStatus' => ['address' => 'play.aether.test', 'name' => 'Aether'],
];
$assert(\Warext\MinecraftWeb\View\Theme\ThemeSdk::logoUrl($sdkBrand) === '/uploads/site-logo.png', 'ThemeSdk resolves system logoUrl');
$assert(\Warext\MinecraftWeb\View\Theme\ThemeSdk::faviconUrl($sdkBrand) === '/uploads/site-fav.png', 'ThemeSdk resolves system faviconUrl');
$renderedTokens = \Warext\MinecraftWeb\View\Theme\ThemeSdk::replaceTokens(
    '<img src="%logo%"><link href="%favicon%"><b>%site_name%</b><span>%server_ip%</span><textarea>%logo%</textarea>',
    $sdkBrand
);
$assert(str_contains($renderedTokens, '<img src="/uploads/site-logo.png">'), 'ThemeSdk replaces %logo%');
$assert(str_contains($renderedTokens, '<link href="/uploads/site-fav.png">'), 'ThemeSdk replaces %favicon%');
$assert(str_contains($renderedTokens, '<b>Aether &lt;MC&gt;</b>'), 'ThemeSdk escapes %site_name%');
$assert(str_contains($renderedTokens, '<textarea>%logo%</textarea>'), 'ThemeSdk skips textarea contents');
$defaultSchema = json_decode((string) file_get_contents($basePath . '/themes/default/settings.schema.json'), true);
$schemaGroupKeys = array_map(static fn(array $g): string => (string) ($g['key'] ?? ''), (array) ($defaultSchema['groups'] ?? []));
$assert(!in_array('branding', $schemaGroupKeys, true), 'Default theme schema delegates site branding to system settings');
$adminEnhCss = (string) file_get_contents($basePath . '/public/assets/admin-enhancements.css');
$assert(str_contains($adminEnhCss, '.admin-form-grid[hidden]'), 'Admin enhancements CSS enforces hidden attribute on form grids');
$assert(!str_contains($adminEnhCss, '.admin-section > section {'), 'Admin enhancements CSS does not paint sharp box backgrounds on wrapper sections');
$assert(str_contains($adminEnhCss, '.admin-settings-media-grid .admin-media-field'), 'Admin enhancements CSS aligns settings media upload columns vertically');
$settingsViewSrc = (string) file_get_contents($basePath . '/resources/views/admin/system/settings.php');
$assert(str_contains($settingsViewSrc, "'disabled'") && str_contains($settingsViewSrc, "'optional'") && str_contains($settingsViewSrc, "'required'"), 'Settings view uses valid enum options for email_verification');
$assert(str_contains($settingsViewSrc, 'data-settings-tab') && str_contains($settingsViewSrc, 'data-settings-panel'), 'Settings view renders categorized tab workspace');
$brandViewSrc = (string) file_get_contents($basePath . '/resources/views/components/navbar/brand.php');
$footerViewSrc = (string) file_get_contents($basePath . '/resources/views/components/footer.php');
$assert(str_contains($brandViewSrc, 'brand-mark--image'), 'Navbar brand logo uses transparent image wrapper class');
$assert(str_contains($footerViewSrc, 'https://studios.warext.com') && str_contains($footerViewSrc, 'This site was designed and developed by') && str_contains($footerViewSrc, 'Warext Studios'), 'Footer credit links to studios.warext.com and localizes to English');

$sqlitePdo = new \PDO('sqlite::memory:');
$sqlitePdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
$sqlitePdo->exec('CREATE TABLE minecraft_server_groups (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, image_url TEXT)');
$sqlitePdo->exec('CREATE TABLE minecraft_servers (id INTEGER PRIMARY KEY AUTOINCREMENT, group_id INTEGER NULL, name TEXT, slug TEXT, host TEXT, public_address TEXT NULL, port INTEGER, rcon_port INTEGER, rcon_password_encrypted TEXT, provider TEXT, enabled INTEGER, is_public INTEGER, is_primary INTEGER, timeout_ms INTEGER)');
$sqlitePdo->exec("INSERT INTO minecraft_servers (name, slug, host, port, rcon_port, rcon_password_encrypted, provider, enabled, is_public, is_primary, timeout_ms) VALUES ('Survival', 'survival', '127.0.0.1', 25565, 25575, 'x', 'rcon', 1, 1, 1, 3000)");
$mcRepo = new \Warext\MinecraftWeb\Repositories\MinecraftServerRepository($sqlitePdo);
$mcCipher = (new \ReflectionClass(\Warext\MinecraftWeb\Security\AppKeyCipher::class))->newInstanceWithoutConstructor();
$mcService = new \Warext\MinecraftWeb\Services\Minecraft\MinecraftServerService($mcRepo, $mcCipher);
$mcValidate = (new \ReflectionClass($mcService))->getMethod('validate');
$autoServer1 = $mcValidate->invoke($mcService, ['name' => 'Survival', 'host' => '127.0.0.1', 'rcon_password' => 'secret123'], true);
$assert(($autoServer1['slug'] ?? '') === 'survival-2', 'MinecraftServerService auto-generates unique collision slug');
$autoServer2 = $mcValidate->invoke($mcService, ['name' => 'İlk Şehir', 'host' => '127.0.0.1', 'rcon_password' => 'secret123'], true);
$assert(($autoServer2['slug'] ?? '') === 'ilk-sehir', 'MinecraftServerService transliterates Turkish characters in auto-slug');
$contentPdo = new \PDO('sqlite::memory:');
$contentPdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
$contentPdo->exec('CREATE TABLE content_news_categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, slug TEXT, description TEXT, sort_order INTEGER, is_active INTEGER, updated_at TEXT NULL)');
$contentPdo->exec('CREATE TABLE content_posts (id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INTEGER NULL, author_user_id INTEGER, slug TEXT, title TEXT, excerpt TEXT, cover_image_url TEXT, body_html TEXT, status TEXT, allow_comments INTEGER, meta_description TEXT, published_at TEXT NULL, scheduled_at TEXT NULL, created_at TEXT NULL, updated_at TEXT NULL)');
$contentPdo->exec('CREATE TABLE pages (id INTEGER PRIMARY KEY AUTOINCREMENT, slug TEXT, title TEXT, content TEXT, content_html TEXT, page_type TEXT, status TEXT, author_user_id INTEGER, meta_description TEXT, is_published INTEGER, published_at TEXT NULL, scheduled_at TEXT NULL, show_in_footer INTEGER, sort_order INTEGER, updated_at TEXT NULL)');
$contentPdo->exec('CREATE TABLE content_announcements (id INTEGER PRIMARY KEY AUTOINCREMENT, author_user_id INTEGER, slug TEXT, title TEXT, body_html TEXT, category TEXT, level TEXT, status TEXT, starts_at TEXT NULL, ends_at TEXT NULL, published_at TEXT NULL, scheduled_at TEXT NULL, updated_at TEXT NULL)');
$contentPdo->exec('CREATE TABLE content_announcement_comments (id INTEGER PRIMARY KEY AUTOINCREMENT, announcement_id INTEGER)');
$contentPdo->exec('CREATE TABLE content_tags (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, slug TEXT, updated_at TEXT NULL)');
$contentPdo->exec('CREATE TABLE content_post_tags (post_id INTEGER, tag_id INTEGER)');
$contentRepo = new \Warext\MinecraftWeb\Repositories\ContentRepository($contentPdo);
$contentService = new \Warext\MinecraftWeb\Services\Content\ContentService($contentPdo, $contentRepo, new \Warext\MinecraftWeb\Services\Content\ContentSanitizer());
$catId1 = $contentService->saveCategory(null, ['name' => 'Güncellemeler', 'slug' => '', 'is_active' => 1]);
$catId2 = $contentService->saveCategory(null, ['name' => 'Güncellemeler', 'slug' => '', 'is_active' => 1]);
$catRow1 = $contentRepo->categoryById($catId1);
$catRow2 = $contentRepo->categoryById($catId2);
$assert(($catRow1['slug'] ?? '') === 'guncellemeler' && ($catRow2['slug'] ?? '') === 'guncellemeler-2', 'ContentService auto-generates unique category slugs when blank');
$contentService->deleteCategory($catId1);
$assert($contentRepo->categoryById($catId1) === null, 'ContentService deletes category cleanly');
$serverViewSrc = (string) file_get_contents($basePath . '/resources/views/admin/minecraft/servers.php');
$assert(str_contains($serverViewSrc, 'data-auto-slug-form') && str_contains($serverViewSrc, 'data-auto-slug-preview'), 'Server create form uses automatic slug generation');
$contentRoutesSrc = (string) file_get_contents($basePath . '/routes/content.php');
$contentViewSrc = (string) file_get_contents($basePath . '/resources/views/admin/content/index.php');
$assert(str_contains($contentRoutesSrc, 'admin.content.posts.delete') && str_contains($contentRoutesSrc, 'admin.content.categories.delete') && str_contains($contentRoutesSrc, 'admin.content.pages.delete') && str_contains($contentRoutesSrc, 'admin.content.announcements.delete'), 'Content routes register delete endpoints for all content entities');
$assert(str_contains($contentViewSrc, '$showPosts') && str_contains($contentViewSrc, 'data-auto-slug-form') && str_contains($contentViewSrc, '/delete'), 'Content admin overview renders CRUD lists, delete actions, and auto-slug create forms');
$assert(str_contains($adminEnhCss, 'input[type="file"]::file-selector-button') && str_contains($adminEnhCss, '.theme-editor__nav::-webkit-scrollbar') && str_contains($adminEnhCss, 'select:not([multiple])') && str_contains($adminEnhCss, '.admin-content-record-accordion'), 'Admin enhancements CSS styles dark selects, file inputs, nav scrollbars, and accordion spacing');

$adminLayoutSrc = (string) file_get_contents($basePath . '/resources/views/layouts/admin.php');
$assert(str_contains($adminLayoutSrc, "'İçerik & Haberler' => [") && str_contains($adminLayoutSrc, "'href'=>'/admin/content?area=posts'"), 'Free admin sidebar expands İçerik & Haberler sub-pages');
$assert(str_contains($adminLayoutSrc, "'Forum Sistemi' => [") && str_contains($adminLayoutSrc, "'label'=>'Forum Ayarları'"), 'Free admin sidebar exposes Forum Sistemi entries with Pro badges');
$assert(str_contains($adminLayoutSrc, "'href'=>'/admin/integrations?section=social-google'"), 'Free admin sidebar lists individual integration pages');
$assert(str_contains($adminLayoutSrc, "'exactQuery'=>true"), 'Free admin sidebar supports query-aware active menu matching');
$freeIntSrc = (string) file_get_contents($basePath . '/resources/views/admin/integrations/index.php');
$assert(str_contains($freeIntSrc, 'admin-integration-directory') && str_contains($freeIntSrc, "section=social-google"), 'Free integrations admin splits providers and webhooks into dedicated pages');

$commerceCss = (string) file_get_contents($basePath . '/public/assets/app-commerce.css');
$defaultThemeCss = (string) file_get_contents($basePath . '/themes/default/assets/theme.css');
$assert(str_contains($commerceCss, '.store-product-assurances') && str_contains($commerceCss, '.store-product-actions>.store-buy-box>.store-product-qty-stepper') && str_contains($commerceCss, '.store-related-card>picture'), 'Free built commerce CSS includes product assurances, stepper, and related-card rules');
$assert(str_contains($defaultThemeCss, '.store-delivery-help{border-color:#46515d!important') && str_contains($defaultThemeCss, 'a.btn:not(.btn-primary)'), 'Free default theme CSS dark-styles delivery help and secondary buttons');
$assert(str_contains($adminEnhCss, 'width: 196px !important;') && str_contains($adminEnhCss, '.admin-crud-table__action-form'), 'Free admin enhancements CSS keeps edit and delete action buttons side-by-side');
$assert(!is_file($basePath . '/resources/views/components/vip-compare-table.php'), 'Free excludes Pro VIP comparison table partial');
$assert(str_contains($commerceCss, 'grid-column:auto!important;grid-row:auto!important'), 'Free built commerce CSS resets stepper child grid placement');
$assert(!str_contains($contentViewSrc, '<nav class="admin-content-hub"'), 'Free content admin removes redundant top hub tabs');
$prodCtrlSrc = (string) file_get_contents($basePath . '/app/Controllers/Admin/StoreProductController.php');
$assert(!str_contains($prodCtrlSrc, '!str_contains($command, \'%player%\')'), 'Free StoreProductController allows commands without %player%');
$opsSvcSrc = (string) file_get_contents($basePath . '/app/Services/Admin/AdminOperationsService.php');
$publicLayoutSrc = (string) file_get_contents($basePath . '/resources/views/layouts/public.php');
$assert(str_contains($opsSvcSrc, "'server_ip'") && str_contains($opsSvcSrc, "'server_version'") && str_contains($publicLayoutSrc, 'Hemen Oyna') && str_contains($publicLayoutSrc, 'global-page-hero__play-status'), 'Free system appearance settings expose server IP/version and hero renders Hemen Oyna status widget');
$assert(str_contains($commerceCss, '.store-product-summary__purchase{display:grid'), 'Free product summary purchase stack uses display:grid gap');
$assert(str_contains($adminLayoutSrc, 'admin-nav-accordion--nested') && str_contains($adminLayoutSrc, "'Başvuru Sistemi'") && str_contains($adminLayoutSrc, "'Oyun Sistemi'"), 'Free admin sidebar renders nested category-within-category accordions');

printf("Tests: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
