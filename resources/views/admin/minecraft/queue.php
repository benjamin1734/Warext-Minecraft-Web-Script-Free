<?php $isCreatePage = str_ends_with((string)($currentPath ?? ''), '/new'); ?>
<section class="admin-section admin-minecraft-queue-v3">
  <header class="admin-crud-page__head"><div><div class="eyebrow">MINECRAFT AĞI</div><h1><?= $isCreatePage ? 'Kuyruğa iş ekle' : 'Teslimat kuyruğu' ?></h1><p>Sipariş, oy ve ödül komutlarının durumunu izle. Sonucu belirsiz işler yönetici kontrolünde kalır.</p></div><?php if(!$isCreatePage): ?><a class="btn btn-primary" href="/admin/minecraft/queue/new">İş ekle</a><?php else: ?><a class="btn" href="/admin/minecraft/queue">Kuyruğa dön</a><?php endif; ?></header>
  <?php if ($message !== null): ?><p class="notice ok"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <?php if ($error !== null): ?><p class="notice error"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

  <?php if($isCreatePage): ?><div class="card admin-create-page-card">
    <h2>İş kuyruğa ekle</h2>
    <form method="post" action="/admin/minecraft/queue">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
      <label>Sunucu<select name="server_id" required><?php foreach ($servers as $server): ?><option value="<?= (int) $server['id'] ?>"><?= htmlspecialchars((string) $server['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
      <label>Şablon<select name="template_id" data-queue-template required><?php foreach ($templates as $template): ?><option value="<?= (int) $template['id'] ?>" data-placeholders="<?= htmlspecialchars((string)($template['allowed_placeholders']??''), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $template['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
      <input type="hidden" name="idempotency_key" value="<?= bin2hex(random_bytes(16)) ?>">
      <label>Oyuncu adı<input name="username" maxlength="16" placeholder="Oyuncu adı" required autocomplete="off" pattern="[A-Za-z0-9_]{3,16}"></label>
      <label>Komut alanları <small>Seçilen şablonun kullandığı alanları doldur.</small><span data-queue-placeholder-fields></span></label>
      <input type="hidden" name="payload_json" value="{}" data-queue-payload>
      <label>Max deneme<input type="number" name="max_attempts" min="1" max="10" value="3"></label>
      <button class="btn btn-primary" type="submit">Kuyruğa Ekle</button>
    </form>
  </div><?php else: ?>

  <form method="post" action="/admin/minecraft/queue/process-next">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
    <button class="btn" type="submit">Hazır İlk İşi İşle</button>
  </form>

  <section class="card" style="margin-top:20px"><h2>Kuyruktaki işler <span class="muted">· <?= count($jobs) ?></span></h2><div class="table-list">
    <?php foreach ($jobs as $job): ?>
      <div class="table-row">
        <div>
          <strong>#<?= (int) $job['id'] ?> · <?= htmlspecialchars((string) $job['template_name'], ENT_QUOTES, 'UTF-8') ?></strong>
          <div class="muted"><?= htmlspecialchars((string) $job['server_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $job['status'], ENT_QUOTES, 'UTF-8') ?> · deneme <?= (int) $job['attempts'] ?>/<?= (int) $job['max_attempts'] ?></div>
          <?php if ($job['last_error'] !== null): ?><div class="error"><?= htmlspecialchars((string) $job['last_error'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if ($jobs === []): ?><p class="notice">Kuyrukta bekleyen iş yok.</p><?php endif; ?>
  </div></section><?php endif; ?>
</section>
