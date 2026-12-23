<section>
  <h1>Minecraft Teslimat Kuyruğu</h1>
  <p class="muted">Mağaza siparişi teslimatları bu kuyruğa alınır. Minecraft worker görevini düzenli çalıştır; sonucu belirsiz işler yinelenmemesi için yönetici kontrolüne bırakılır.</p>
  <?php if ($message !== null): ?><p class="notice ok"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <?php if ($error !== null): ?><p class="notice error"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

  <div class="card">
    <h2>İş Kuyruğa Ekle</h2>
    <form method="post" action="/admin/minecraft/queue">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
      <label>Sunucu<select name="server_id" required><?php foreach ($servers as $server): ?><option value="<?= (int) $server['id'] ?>"><?= htmlspecialchars((string) $server['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
      <label>Komut<input name="command_text" maxlength="1000" placeholder="give {username} diamond 1" required></label>
      <label>Idempotency Key<input name="idempotency_key" maxlength="190" placeholder="manual-2026-001" required></label>
      <label>Payload JSON<textarea name="payload_json" rows="5" required>{"username":"Steve"}</textarea></label>
      <label>Max deneme<input type="number" name="max_attempts" min="1" max="10" value="3"></label>
      <button class="btn btn-primary" type="submit">Kuyruğa Ekle</button>
    </form>
  </div>

  <form method="post" action="/admin/minecraft/queue/process-next">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
    <button class="btn" type="submit">Hazır İlk İşi İşle</button>
  </form>

  <div class="table-list" style="margin-top:20px">
    <?php foreach ($jobs as $job): ?>
      <div class="table-row">
        <div>
          <strong>#<?= (int) $job['id'] ?> · <?= htmlspecialchars((string) $job['command_text'], ENT_QUOTES, 'UTF-8') ?></strong>
          <div class="muted"><?= htmlspecialchars((string) $job['server_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $job['status'], ENT_QUOTES, 'UTF-8') ?> · deneme <?= (int) $job['attempts'] ?>/<?= (int) $job['max_attempts'] ?></div>
          <?php if ($job['last_error'] !== null): ?><div class="error"><?= htmlspecialchars((string) $job['last_error'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
