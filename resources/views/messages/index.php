<?php
$conversations = is_array($conversations ?? null) ? $conversations : [];
$error = is_string($error ?? null) ? $error : null;
$escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="content-shell member-messages-v3">
  <?= $this->render('components.ui.breadcrumbs', ['items' => [['label' => 'Ana Sayfa', 'href' => '/'], ['label' => 'Mesajlar']]]) ?>
  <header class="member-messages-v3__hero">
    <div><span>TOPLULUK</span><h1>Mesajlar</h1><p>Üyelerle yaptığın özel konuşmalar.</p></div>
  </header>
  <div class="ui-container member-messages-v3__content">
    <?php if ($error !== null): ?><div class="member-messages-v3__error" role="alert"><?= $escape($error) ?></div><?php endif; ?>
    <form class="member-messages-v3__new" method="post" action="/mesajlar/yeni">
      <input type="hidden" name="_csrf" value="<?= $escape($csrf ?? '') ?>">
      <div class="member-messages-v3__new-heading"><div><strong>Yeni konuşma</strong><span>Bir üyeye mesaj gönder</span></div></div>
      <div class="member-messages-v3__new-fields">
        <label><span>Kullanıcı adı</span><input name="recipient_username" maxlength="64" autocomplete="off" placeholder="Örn. OyuncuAdi" required></label>
        <label class="member-messages-v3__new-body"><span>Mesajın</span><textarea name="body" rows="2" maxlength="3000" placeholder="Mesajını yaz..." required></textarea></label>
        <button class="btn btn-primary" type="submit">Gönder <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></button>
      </div>
    </form>

    <div class="member-messages-v3__toolbar"><div><strong>Gelen kutusu</strong><span><?= count($conversations) ?> konuşma</span></div></div>
    <?php if ($conversations === []): ?>
      <section class="member-messages-v3__empty" aria-labelledby="messages-empty-title">
        <span class="member-messages-v3__icon" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => 'mail']) ?></span>
        <h2 id="messages-empty-title">Gelen kutun boş</h2>
        <p>Üstteki formdan bir üyeye ilk mesajını gönderebilirsin. Yanıtlar bu listede görünür.</p>
      </section>
    <?php else: ?>
      <div class="member-messages-v3__list">
        <?php foreach ($conversations as $conversation):
          $publicId = (string) ($conversation['public_id'] ?? '');
          $lastBody = (string) ($conversation['last_message_body'] ?? '');
          $isOwn = (int) ($conversation['last_message_sender_id'] ?? 0) === (int) ($currentUserId ?? 0);
        ?>
          <a class="member-messages-v3__item" href="/mesajlar/<?= rawurlencode($publicId) ?>">
            <?= $this->render('components.ui.avatar', ['name' => (string) ($conversation['partner_name'] ?? 'Üye'), 'src' => $conversation['partner_avatar'] ?? '', 'minecraftUsername' => $conversation['partner_minecraft_username'] ?? ($conversation['partner_username'] ?? ''), 'className' => 'member-messages-v3__avatar']) ?>
            <span class="member-messages-v3__item-main"><strong><?= $escape($conversation['partner_name'] ?? 'Üye') ?></strong><small>@<?= $escape($conversation['partner_username'] ?? '') ?></small><span><?= $isOwn ? 'Sen: ' : '' ?><?= $escape($lastBody) ?></span></span>
            <span class="member-messages-v3__item-meta"><?php if (!empty($conversation['last_message_at'])): ?><time><?= $escape($this->formatDateTime($conversation['last_message_at'])) ?></time><?php endif; ?><?php if ((int) ($conversation['unread_count'] ?? 0) > 0): ?><b><?= (int) $conversation['unread_count'] ?></b><?php endif; ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
