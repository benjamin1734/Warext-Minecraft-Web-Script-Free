<?php
$avatarFallback = (string) (($theme['manifest']['site_images']['avatar'] ?? null) ?: '/assets/illustrations/minecraft-avatar-default.svg');

use Warext\MinecraftWeb\View\Media\Artwork;
$commentTotal = (int)($post['comment_count'] ?? count($comments));
$reactionTotal = (int)($post['reaction_count'] ?? array_sum($reactions));
$coverImage = Artwork::post($post,(string)($theme['key']??''));
?>
<section class="content-shell article-v3">
  <div class="ui-container article-v3__frame">
    <nav class="article-v3__breadcrumbs" aria-label="İçerik yolu">
      <a href="/haberler"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.t3ee26ad8acd9', 'Haberler'), ENT_QUOTES, 'UTF-8') ?></a><span aria-hidden="true">/</span>
      <?php if (!empty($post['category_slug'])): ?><a href="/haberler/kategori/<?= rawurlencode((string)$post['category_slug']) ?>"><?= htmlspecialchars((string)$post['category_name'], ENT_QUOTES, 'UTF-8') ?></a><?php else: ?><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t0f1322006dc9', 'Genel'), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
    </nav>

    <header class="article-v3__hero">
      <div class="article-v3__hero-copy">
        <div class="ui-surface__eyebrow"><?= htmlspecialchars((string)($post['category_name'] ?? 'Haber'), ENT_QUOTES, 'UTF-8') ?></div>
        <h1><?= htmlspecialchars((string)$post['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($post['excerpt'])): ?><p class="article-v3__lead"><?= htmlspecialchars((string)$post['excerpt'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <div class="article-v3__meta">
          <span><?= htmlspecialchars((string)($post['author_username'] ?? 'Warext'), ENT_QUOTES, 'UTF-8') ?></span>
          <time><?= htmlspecialchars($this->formatDateTime($post['published_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></time>
          <span><?= $commentTotal ?> yorum</span><span><?= $reactionTotal ?> tepki</span>
        </div>
      </div>
      <div class="article-v3__cover">
        <?php if ($coverImage !== ''): ?><?= Artwork::responsiveImage($coverImage,'',['loading'=>'eager','fetchpriority'=>'high','decoding'=>'async','width'=>1200,'height'=>720]) ?><?php else: ?><span class="content-media-fallback" aria-hidden="true">W</span><?php endif; ?>
      </div>
    </header>

    <?php if (!empty($error)): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'danger','title'=>'İşlem tamamlanamadı','message'=>(string)$error]) ?><?php endif; ?>
    <?php if (!empty($message)): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'success','title'=>'Tamamlandı','message'=>(string)$message]) ?><?php endif; ?>

    <article class="article-v3__content">
      <div class="article-v3__body rich-output"><?= \Warext\MinecraftWeb\View\Theme\ThemeSdk::replaceTokens((string) ($post['body_html'] ?? ''), get_defined_vars()) ?></div>
      <?php if (!empty($tags)): ?>
        <div class="article-v3__tags" aria-label="Etiketler"><?php foreach ($tags as $tag): ?><span>#<?= htmlspecialchars((string)$tag['name'], ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?></div>
      <?php endif; ?>
    </article>

    <div class="article-v3__discussion">
      <section id="reactions" class="article-v3__panel">
        <header><div class="ui-surface__eyebrow">TEPKİLER</div><h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.tfc9f5a098177', 'Bu haberi nasıl buldun?'), ENT_QUOTES, 'UTF-8') ?></h2></header>
        <div class="article-reactions">
          <?php foreach (['like'=>['Beğen','♡'],'love'=>['Sevdim','♥'],'fire'=>['Harika','✦']] as $type=>$item): ?>
            <?php [$label,$icon]=$item; if ($shellUser !== null): ?>
              <form method="post" action="/haber/<?= (int)$post['id'] ?>/tepki">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="reaction_type" value="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>">
                <button class="article-reaction<?= $userReaction === $type ? ' is-active' : '' ?>" type="submit"><span aria-hidden="true"><?= $icon ?></span><b><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></b><small><?= (int)($reactions[$type] ?? 0) ?></small></button>
              </form>
            <?php else: ?>
              <span class="article-reaction"><span aria-hidden="true"><?= $icon ?></span><b><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></b><small><?= (int)($reactions[$type] ?? 0) ?></small></span>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </section>

      <section id="comments" class="article-v3__panel article-comments">
        <header><div><div class="ui-surface__eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t1c1e05251805', 'TOPLULUK'), ENT_QUOTES, 'UTF-8') ?></div><h2>Yorumlar <span><?= count($comments) ?></span></h2></div></header>
        <?php if ((int)$post['allow_comments'] === 1 && $shellUser !== null): ?>
          <form class="article-comment-form" method="post" action="/haber/<?= (int)$post['id'] ?>/yorum">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf, ENT_QUOTES, 'UTF-8') ?>">
            <label>Yorum<textarea name="body_html" rows="5" data-rich-editor required></textarea></label>
            <button class="btn btn-primary" type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t5fb9bf07eb2d', 'Yorum Yap'), ENT_QUOTES, 'UTF-8') ?></button>
          </form>
        <?php elseif ((int)$post['allow_comments'] === 1): ?>
          <?= $this->render('components.ui.context-callout', ['variant'=>'info','title'=>'Yorumlara katıl','message'=>'Yorum yapmak için giriş yapmalısın.','actionLabel'=>'Giriş Yap','actionUrl'=>'/login']) ?>
        <?php else: ?>
          <?= $this->render('components.ui.context-callout', ['variant'=>'neutral','title'=>'Yorumlar kapalı','message'=>'Bu haberde yeni yorum kabul edilmiyor.']) ?>
        <?php endif; ?>

        <div class="article-comment-list">
          <?php foreach ($comments as $comment):
            $name=(string)(($comment['display_name'] ?? '') ?: $comment['username']);
          ?>
            <article class="article-comment">
              <?= $this->render('components.ui.avatar',['name'=>$name,'src'=>$comment['avatar_url']??$avatarFallback,'minecraftUsername'=>$comment['minecraft_username']??($comment['username']??''),'size'=>'sm','shape'=>'square','className'=>'article-avatar']) ?>
              <div><header><strong><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></strong><time><?= htmlspecialchars($this->formatDateTime($comment['created_at']), ENT_QUOTES, 'UTF-8') ?></time></header><div class="rich-output"><?= $comment['body_html'] ?></div></div>
            </article>
          <?php endforeach; ?>
          <?php if (empty($comments)): ?><?= $this->render('components.ui.feedback', ['kind'=>'empty','title'=>'Henüz yorum yok','message'=>'İlk yorumu sen bırakabilirsin.']) ?><?php endif; ?>
        </div>
      </section>
    </div>
  </div>
</section>
