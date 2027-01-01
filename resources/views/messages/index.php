<?php
$conversations = is_array($conversations ?? null) ? $conversations : [];
$error = is_string($error ?? null) ? $error : null;
$escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="content-shell member-messages-v3">
  <?= $this->render('components.ui.breadcrumbs', ['items' => [['label' => 'Ana Sayfa', 'href' => '/'], ['label' => 'Mesajlar']]]) ?>
  <header class="member-messages-v3__hero">
    <div><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t1c1e05251805', 'TOPLULUK'), ENT_QUOTES, 'UTF-8') ?></span><h1><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.tf882c465c847', 'Mesajlar'), ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t5f9b6ae59e24', 'Üyelerle yaptığın özel konuşmalar.'), ENT_QUOTES, 'UTF-8') ?></p></div>
  </header>
  <div class="ui-container member-messages-v3__content">
    <?php if ($error !== null): ?><div class="member-messages-v3__error" role="alert"><?= $escape($error) ?></div><?php endif; ?>
    <form class="member-messages-v3__new" method="post" action="/mesajlar/yeni">
      <input type="hidden" name="_csrf" value="<?= $escape($csrf ?? '') ?>">
      <div class="member-messages-v3__new-heading"><div><strong>Yeni konuşma</strong><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.tf3ed4658702c', 'Bir üyeye mesaj gönder'), ENT_QUOTES, 'UTF-8') ?></span></div></div>
      <div class="member-messages-v3__new-fields">
        <label><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.t50ba9df0032c', 'Kullanıcı adı'), ENT_QUOTES, 'UTF-8') ?></span><input name="recipient_username" maxlength="64" autocomplete="off" placeholder="Örn. OyuncuAdi" required></label>
        <label class="member-messages-v3__new-body"><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.t020e90a0f3bd', 'Mesajın'), ENT_QUOTES, 'UTF-8') ?></span><textarea name="body" rows="2" maxlength="3000" placeholder="Mesajını yaz..." required></textarea></label>
        <button class="btn btn-primary" type="submit">Gönder <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></button>
      </div>
    </form>

    <div class="member-messages-v3__toolbar"><div><strong>Gelen kutusu</strong><span><?= count($conversations) ?> konuşma</span></div></div>
    <?php if ($conversations === []): ?>
      <section class="member-messages-v3__empty" aria-labelledby="messages-empty-title">
        <span class="member-messages-v3__icon" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => 'mail']) ?></span>
        <h2 id="messages-empty-title"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t80754abed902', 'Gelen kutun boş'), ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t7d157ba3c7b6', 'Üstteki formdan bir üyeye ilk mesajını gönderebilirsin. Yanıtlar bu listede görünür.'), ENT_QUOTES, 'UTF-8') ?></p>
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
