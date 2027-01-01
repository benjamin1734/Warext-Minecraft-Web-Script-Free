<?php
$avatarFallback = (string) (($theme['manifest']['site_images']['avatar'] ?? null) ?: '/assets/illustrations/minecraft-avatar-default.svg');

$levelLabels = ['info'=>'Bilgi','success'=>'Başarı','warning'=>'Önemli','danger'=>'Kritik'];
$categoryLabels = ['server'=>'Sunucu','platform'=>'Platform','event'=>'Etkinlik','maintenance'=>'Bakım'];
$level = (string) ($announcement['level'] ?? 'info');
$category = (string) ($announcement['category'] ?? 'server');
$level = array_key_exists($level, $levelLabels) ? $level : 'info';
$category = array_key_exists($category, $categoryLabels) ? $category : 'server';
$commentCount = (int) ($announcement['comment_count'] ?? count($comments));
?>
<section class="content-shell article-v3 announcement-detail-v3">
  <div class="ui-container article-v3__frame">
    <nav class="article-v3__breadcrumbs" aria-label="İçerik yolu">
      <a href="/duyurular"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.ta7229717cff4', 'Duyurular'), ENT_QUOTES, 'UTF-8') ?></a><span aria-hidden="true">/</span><span><?= htmlspecialchars($categoryLabels[$category], ENT_QUOTES, 'UTF-8') ?></span>
    </nav>

    <header class="announcement-detail-v3__hero">
      <span class="announcement-detail-v3__icon" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => ['server'=>'server','platform'=>'shield','event'=>'gift','maintenance'=>'warning'][$category]]) ?></span>
      <div>
        <div class="announcement-detail-v3__labels"><span class="announcement-v3__kind announcement-v3__kind--category"><?= htmlspecialchars($categoryLabels[$category], ENT_QUOTES, 'UTF-8') ?></span><span class="announcement-v3__priority announcement-v3__priority--<?= htmlspecialchars($level, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($levelLabels[$level], ENT_QUOTES, 'UTF-8') ?></span></div>
        <h1><?= htmlspecialchars((string) $announcement['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <div class="article-v3__meta">
          <span><?= htmlspecialchars((string) (($announcement['author_username'] ?? '') ?: 'Warext'), ENT_QUOTES, 'UTF-8') ?></span>
          <time><?= htmlspecialchars($this->formatDateTime($announcement['published_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></time>
          <span><?= number_format((int) ($announcement['view_count'] ?? 0), 0, ',', '.') ?> görüntülenme</span>
          <a href="#comments"><?= $commentCount ?> yorum</a>
        </div>
      </div>
    </header>

    <?php if ($error !== null): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'danger','title'=>'Yorum gönderilemedi','message'=>(string) $error]) ?><?php endif; ?>
    <article class="article-v3__content announcement-detail-v3__content"><div class="article-v3__body rich-output"><?= $announcement['body_html'] ?></div></article>

    <section id="comments" class="article-v3__panel article-comments announcement-detail-v3__comments">
      <header><div><div class="ui-surface__eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t1c1e05251805', 'TOPLULUK'), ENT_QUOTES, 'UTF-8') ?></div><h2>Yorumlar <span><?= $commentCount ?></span></h2></div></header>
      <?php if ($shellUser !== null): ?>
        <form class="article-comment-form" method="post" action="/duyuru/<?= rawurlencode((string) $announcement['slug']) ?>/yorum">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
          <label>Yorum<textarea name="body_html" rows="5" data-rich-editor required maxlength="10000"></textarea></label>
          <button class="btn btn-primary" type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t5fb9bf07eb2d', 'Yorum Yap'), ENT_QUOTES, 'UTF-8') ?></button>
        </form>
      <?php else: ?>
        <?= $this->render('components.ui.context-callout', ['variant'=>'info','title'=>'Yorumlara katıl','message'=>'Yorum yazmak için giriş yapmalısın.','actionLabel'=>'Giriş Yap','actionUrl'=>'/login']) ?>
      <?php endif; ?>

      <div class="article-comment-list">
        <?php foreach ($comments as $comment): $name = (string) (($comment['display_name'] ?? '') ?: $comment['username']); ?>
          <article class="article-comment">
            <?= $this->render('components.ui.avatar',['name'=>$name,'src'=>$comment['avatar_url']??$avatarFallback,'minecraftUsername'=>$comment['minecraft_username']??($comment['username']??''),'size'=>'sm','shape'=>'square','className'=>'article-avatar']) ?>
            <div><header><strong><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></strong><time><?= htmlspecialchars($this->formatDateTime($comment['created_at']), ENT_QUOTES, 'UTF-8') ?></time></header><div class="rich-output"><?= $comment['body_html'] ?></div></div>
          </article>
        <?php endforeach; ?>
        <?php if ($comments === []): ?><?= $this->render('components.ui.feedback', ['kind'=>'empty','title'=>'Henüz yorum yok','message'=>'İlk yorumu sen bırakabilirsin.']) ?><?php endif; ?>
      </div>
    </section>
  </div>
</section>
