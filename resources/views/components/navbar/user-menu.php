<?php
$username = (string) ($shellUser['username'] ?? 'Hesap');
$walletText = is_array($shellWallet ?? null) && is_string($shellWallet['formatted'] ?? null)
    ? (string) $shellWallet['formatted']
    : null;
?>
<details class="header-popover header-user-menu<?= !empty($isAccountActive) ? ' is-active' : '' ?>" data-header-popover>
  <summary class="header-user-trigger" aria-expanded="false">
    <?= $this->render('components.ui.avatar', ['name' => $username, 'src' => $shellUser['avatar_url'] ?? '', 'minecraftUsername' => $username, 'size' => 'sm']) ?>
    <span class="header-user-copy"><strong><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></strong><?php if ($walletText !== null): ?><small><?= htmlspecialchars($walletText, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?></span>
    <?= $this->render('components.ui.icon', ['name' => 'chevron-down']) ?>
  </summary>
  <div class="header-popover-panel user-menu-panel" role="menu">
    <?php foreach ($accountNav as $item): ?><a role="menuitem" href="<?= htmlspecialchars((string) $item['href'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8') ?></a><?php endforeach; ?>
    <?php if (!empty($shellCanAdmin)): ?><a role="menuitem" href="/admin"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t7693f46dc930', 'Yönetim Paneli'), ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?>
    <form method="post" action="/logout">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) ($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>">
      <button type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.t283092d12a56', 'Çıkış Yap'), ENT_QUOTES, 'UTF-8') ?></button>
    </form>
  </div>
</details>
