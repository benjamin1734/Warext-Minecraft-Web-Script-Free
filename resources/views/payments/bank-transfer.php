<?php
$iban = strtoupper((string) preg_replace('/\s+/', '', (string) ($bankTransfer['iban'] ?? '')));
$formattedIban = trim(chunk_split($iban, 4, ' '));
$amountMinor = (int) ($transaction['amount_minor'] ?? 0);
?>
<section class="content-shell public-document-v3">
  <article class="container public-document-v3__shell">
    <header class="public-document-v3__head">
      <span class="eyebrow">HAVALE / EFT</span>
      <div><h1>Ödeme bilgileri</h1><p>Transferi yaptıktan sonra siparişin yönetici tarafından kontrol edilip onaylanır.</p></div>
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
    <footer class="public-document-v3__footer"><a class="btn btn-primary" href="/siparisler">Siparişlerim</a><a class="btn" href="/">Ana sayfa</a></footer>
  </article>
</section>
