<?php
$members = is_array($members ?? null) ? $members : [];
$memberQuery = is_string($memberQuery ?? null) ? $memberQuery : '';
$memberPage = max(1, (int) ($memberPage ?? 1));
$memberTotalPages = max(1, (int) ($memberTotalPages ?? 1));
$memberCount = max(0, (int) ($memberCount ?? 0));
$memberGroup = is_string($memberGroup ?? null) ? $memberGroup : '';
$memberGroups = is_array($memberGroups ?? null) ? $memberGroups : [];
$memberFilters = array_filter(['q' => $memberQuery, 'group' => $memberGroup], static fn (string $value): bool => $value !== '');
$memberFilterQuery = http_build_query($memberFilters);
$startPage = max(1, min($memberTotalPages - 4, $memberPage - 2));
$endPage = min($memberTotalPages, $startPage + 4);
?>
<section class="members-directory">
  <header class="members-directory__hero">
    <div>
      <span class="eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t34d2cc5657bb', 'WAREXT TOPLULUĞU'), ENT_QUOTES, 'UTF-8') ?></span>
      <h1><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t278217253691', 'Üyeleri keşfet'), ENT_QUOTES, 'UTF-8') ?></h1>
      <p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.tbb46fe2bf505', 'Topluluğa katılan oyuncuları bul, profillerini incele ve birlikte oynamaya başla.'), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <div class="members-directory__count" aria-live="polite">
      <strong><?= number_format($memberCount, 0, ',', '.') ?></strong>
      <span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t1053ad872373', 'üye'), ENT_QUOTES, 'UTF-8') ?></span>
    </div>
  </header>

  <?php if ($memberGroups !== []): ?>
    <nav class="members-directory__groups" aria-label="Üye grupları">
      <a class="<?= $memberGroup === '' ? 'is-active' : '' ?>" href="/uyeler<?= $memberQuery !== '' ? '?q=' . rawurlencode($memberQuery) : '' ?>"<?= $memberGroup === '' ? ' aria-current="page"' : '' ?>>Tüm üyeler</a>
      <?php foreach ($memberGroups as $group): ?>
        <?php $groupKey = (string) ($group['role_key'] ?? ''); ?>
        <?php if ($groupKey === '') continue; ?>
        <a class="<?= $memberGroup === $groupKey ? 'is-active' : '' ?>" href="/uyeler?<?= htmlspecialchars(http_build_query(array_filter(['q' => $memberQuery, 'group' => $groupKey], static fn (string $value): bool => $value !== '')), ENT_QUOTES, 'UTF-8') ?>"<?= $memberGroup === $groupKey ? ' aria-current="page"' : '' ?>><?= htmlspecialchars((string) ($group['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?><span><?= number_format((int) ($group['member_count'] ?? 0), 0, ',', '.') ?></span></a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>

  <form class="members-directory__search" method="get" action="/uyeler" role="search">
    <label for="members-query">Üye ara</label>
    <?php if ($memberGroup !== ''): ?><input type="hidden" name="group" value="<?= htmlspecialchars($memberGroup, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
    <div class="members-directory__search-row">
      <input id="members-query" type="search" name="q" maxlength="80" value="<?= htmlspecialchars($memberQuery, ENT_QUOTES, 'UTF-8') ?>" placeholder="Minecraft kullanıcı adı">
      <button class="ui-button ui-button--primary" type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t17233932ffda', 'Ara'), ENT_QUOTES, 'UTF-8') ?></button>
    </div>
  </form>

  <?php if ($members === []): ?>
    <section class="members-directory__empty" aria-live="polite">
      <?= $this->render('components.ui.icon', ['name' => 'users']) ?>
      <h2><?= $memberQuery === '' ? 'Henüz listelenecek üye yok' : 'Eşleşen üye bulunamadı' ?></h2>
      <p><?= $memberQuery === '' ? 'Yeni üyeler herkese açık profillerini etkinleştirdikçe burada görünür.' : 'Başka bir oyuncu adıyla aramayı dene.' ?></p>
    </section>
  <?php else: ?>
    <div class="members-directory__grid">
      <?php foreach ($members as $member): ?>
        <?php
          $username = (string) ($member['username'] ?? '');
          $displayName = $username;
        ?>
        <article class="members-directory-card">
          <a class="members-directory-card__identity" href="/oyuncu/<?= rawurlencode($username) ?>">
            <?= $this->render('components.ui.avatar', [
                'name' => $displayName,
                'src' => (string) ($member['avatar_url'] ?? ''),
                'minecraftUsername' => $username,
                'size' => 'lg',
                'shape' => 'square',
            ]) ?>
            <span>
              <strong><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></strong>
              <small>@<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></small>
            </span>
          </a><?php $roleNames = array_filter(array_map('trim', explode('||', (string) ($member['role_names'] ?? '')))); ?>
          <?php if ($roleNames !== []): ?>
            <div class="members-directory-card__roles" aria-label="Üye grupları">
              <?php foreach (array_slice($roleNames, 0, 3) as $roleName): ?><span><?= htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?>
            </div>
          <?php endif; ?>
          <div class="members-directory-card__footer">
            <span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t3a803068c25d', 'Katılım tarihi'), ENT_QUOTES, 'UTF-8') ?></span>
            <time datetime="<?= htmlspecialchars($this->dateTimeAttribute($member['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($this->formatDateTime($member['created_at'] ?? '', true), ENT_QUOTES, 'UTF-8') ?></time>
          </div>
          <a class="members-directory-card__profile" href="/oyuncu/<?= rawurlencode($username) ?>">Profili görüntüle <span aria-hidden="true">→</span></a>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if ($memberTotalPages > 1): ?>
      <nav class="members-directory__pagination" aria-label="Üye sayfaları">
        <?php if ($memberPage > 1): ?><a href="/uyeler?<?= $memberFilterQuery !== '' ? htmlspecialchars($memberFilterQuery, ENT_QUOTES, 'UTF-8') . '&amp;' : '' ?>page=<?= $memberPage - 1 ?>" rel="prev">Önceki</a><?php endif; ?>
        <?php for ($pageNumber = $startPage; $pageNumber <= $endPage; $pageNumber++): ?>
          <a href="/uyeler?<?= $memberFilterQuery !== '' ? htmlspecialchars($memberFilterQuery, ENT_QUOTES, 'UTF-8') . '&amp;' : '' ?>page=<?= $pageNumber ?>"<?= $pageNumber === $memberPage ? ' aria-current="page"' : '' ?>><?= $pageNumber ?></a>
        <?php endfor; ?>
        <?php if ($memberPage < $memberTotalPages): ?><a href="/uyeler?<?= $memberFilterQuery !== '' ? htmlspecialchars($memberFilterQuery, ENT_QUOTES, 'UTF-8') . '&amp;' : '' ?>page=<?= $memberPage + 1 ?>" rel="next">Sonraki</a><?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
