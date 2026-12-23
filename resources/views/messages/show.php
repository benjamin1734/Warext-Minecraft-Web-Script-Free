<?php
$conversation = is_array($conversation ?? null) ? $conversation : [];
$messages = is_array($messages ?? null) ? $messages : [];
?>
<section class="content-shell member-messages-v3 member-messages-v3--thread">
  <?= $this->render('components.ui.breadcrumbs', ['items' => [['label' => 'Ana Sayfa', 'href' => '/'], ['label' => 'Mesajlar', 'href' => '/mesajlar'], ['label' => (string) ($conversation['partner_name'] ?? 'Konuşma')]]]) ?>
  <header class="member-messages-v3__hero">
    <div><span>ÖZEL KONUŞMA</span><h1><?= htmlspecialchars((string) ($conversation['partner_name'] ?? 'Üye'), ENT_QUOTES, 'UTF-8') ?></h1><p>@<?= htmlspecialchars((string) ($conversation['partner_username'] ?? ''), ENT_QUOTES, 'UTF-8') ?> ile mesajlaşma</p></div>
    <a class="btn" href="/mesajlar">Gelen kutusuna dön</a>
  </header>
  <div class="ui-container member-messages-v3__content">
    <?php if (is_string($error ?? null)): ?><div class="member-messages-v3__error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <div class="member-messages-v3__thread" aria-label="Mesaj geçmişi">
      <?php if ($messages === []): ?>
        <p class="member-messages-v3__thread-empty">Bu konuşmada henüz mesaj yok.</p>
      <?php else: foreach ($messages as $message): $own = (int) ($message['sender_user_id'] ?? 0) === (int) $currentUserId; ?>
        <article class="member-message<?= $own ? ' member-message--own' : '' ?>">
          <?php if (!$own): ?><?= $this->render('components.ui.avatar', ['name' => (string) ($message['display_name'] ?? $message['username'] ?? 'Üye'), 'src' => $message['avatar_url'] ?? '', 'minecraftUsername' => $message['minecraft_username'] ?? ($message['username'] ?? ''), 'className' => 'member-message__avatar']) ?><?php endif; ?>
          <div class="member-message__body"><strong><?= htmlspecialchars((string) ($message['display_name'] ?? $message['username'] ?? 'Üye'), ENT_QUOTES, 'UTF-8') ?></strong><p><?= nl2br(htmlspecialchars((string) ($message['body'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></p><time><?= htmlspecialchars($this->formatDateTime($message['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></time></div>
        </article>
      <?php endforeach; endif; ?>
    </div>
    <form class="member-messages-v3__reply" method="post" action="/mesajlar/<?= rawurlencode((string) $conversation['public_id']) ?>/gonder">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
      <label for="message-reply">Mesajın</label>
      <textarea id="message-reply" name="body" rows="3" maxlength="3000" placeholder="Mesajını yaz..." required></textarea>
      <div><small>En fazla 3.000 karakter</small><button class="btn btn-primary" type="submit">Gönder <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></button></div>
    </form>
  </div>
</section>
