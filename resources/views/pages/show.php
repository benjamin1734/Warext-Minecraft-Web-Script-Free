<?php
$pageType=strtolower(trim((string)($page['page_type']??'static')));
$isLegal=in_array($pageType,['legal','policy','privacy','terms','agreement','kvkk'],true);
$isRules=$pageType==='rules';
$isAbout=$pageType==='about';
$manifest=is_array($theme['manifest']??null)?$theme['manifest']:[];
$legalUi=is_array($manifest['legal']??null)?$manifest['legal']:[];
$legalLayout=in_array(($legalUi['layout']??null),['document','card'],true)?(string)$legalUi['layout']:'document';
$legalWidth=in_array(($legalUi['max_width']??null),['readable','wide'],true)?(string)$legalUi['max_width']:'readable';
$documentType=$isLegal?'legal':($isRules?'rules':($isAbout?'about':'static'));
$eyebrow=$isLegal?'BİLGİ VE YASAL':($isRules?'TOPLULUK':($isAbout?'PLATFORM':'BİLGİ'));
$icon=$isRules?'shield':($isAbout?'users':($isLegal?'file-text':'info'));
?>
<section class="content-shell public-document-v3" data-document-type="<?= htmlspecialchars($documentType, ENT_QUOTES, 'UTF-8') ?>" data-document-layout="<?= htmlspecialchars($legalLayout, ENT_QUOTES, 'UTF-8') ?>" data-document-width="<?= htmlspecialchars($legalWidth, ENT_QUOTES, 'UTF-8') ?>">
  <article class="container public-document-v3__shell">
    <header class="public-document-v3__head">
      <span class="public-document-v3__icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>$icon]) ?></span>
      <div>
        <div class="eyebrow"><?= htmlspecialchars($eyebrow, ENT_QUOTES, 'UTF-8') ?></div>
        <h1><?= htmlspecialchars((string) ($page['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($page['updated_at'])): ?><p>Son güncelleme: <?= htmlspecialchars((string)$page['updated_at'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
      </div>
    </header>

    <div class="public-document-v3__content rich-output"><?php $pageBodyRendered = !empty($page['content_html']) ? (string) $page['content_html'] : nl2br(htmlspecialchars((string) ($page['content'] ?? ''), ENT_QUOTES, 'UTF-8')); ?><?= \Warext\MinecraftWeb\View\Theme\ThemeSdk::replaceTokens($pageBodyRendered, get_defined_vars()) ?></div>

    <footer class="public-document-v3__footer">
      <a class="btn" href="/"><?= $this->render('components.ui.icon',['name'=>'arrow-left']) ?> Ana Sayfa</a>
      <a class="btn" href="/pro?feature=support"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.tc90515d95450', 'Warext Pro'), ENT_QUOTES, 'UTF-8') ?></a>
    </footer>
  </article>
</section>
