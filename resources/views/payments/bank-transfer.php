<?php
$iban = strtoupper((string) preg_replace('/\s+/', '', (string) ($bankTransfer['iban'] ?? '')));
$formattedIban = trim(chunk_split($iban, 4, ' '));
$amountMinor = (int) ($transaction['amount_minor'] ?? 0);
?>
<section class="content-shell public-document-v3">
  <article class="container public-document-v3__shell">
    <header class="public-document-v3__head">
      <span class="eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t3b3c3ae0c88b', 'HAVALE / EFT'), ENT_QUOTES, 'UTF-8') ?></span>
      <div><h1><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t4b7c27bc30aa', 'Ödeme bilgileri'), ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.te864e6be640c', 'Transferi yaptıktan sonra siparişin yönetici tarafından kontrol edilip onaylanır.'), ENT_QUOTES, 'UTF-8') ?></p></div>
    </header>
    <div class="public-document-v3__content">
      <dl>
        <dt>Banka</dt><dd><?= htmlspecialchars((string) ($bankTransfer['bank_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>Hesap sahibi</dt><dd><?= htmlspecialchars((string) ($bankTransfer['account_holder'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>IBAN</dt><dd><strong><?= htmlspecialchars($formattedIban, ENT_QUOTES, 'UTF-8') ?></strong></dd>
        <dt>Gönderilecek tutar</dt><dd><strong><?= number_format($amountMinor / 100, 2, ',', '.') ?> <?= htmlspecialchars((string) ($transaction['currency'] ?? 'TRY'), ENT_QUOTES, 'UTF-8') ?></strong></dd>
        <dt>Açıklama / referans</dt><dd><code><?= htmlspecialchars((string) ($transaction['public_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></dd>
      </dl>
      <?php if (trim((string) ($bankTransfer['instructions'] ?? '')) !== ''): ?><p><?= nl2br(htmlspecialchars((string) $bankTransfer['instructions'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
      <p>Ödemenin hesaba geçtiği doğrulanana kadar sipariş beklemede kalır. Sipariş durumunu hesabından takip edebilirsin.</p>
    </div>
    <footer class="public-document-v3__footer"><a class="btn btn-primary" href="/siparisler"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.tb6b7dec1dfdc', 'Siparişlerim'), ENT_QUOTES, 'UTF-8') ?></a><a class="btn" href="/"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.tf463b54275f3', 'Ana sayfa'), ENT_QUOTES, 'UTF-8') ?></a></footer>
  </article>
</section>
