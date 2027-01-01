<?php
$balance = \Warext\MinecraftWeb\Services\Wallet\WalletAmount::format((int) $wallet['balance_minor'], (string) $wallet['currency']);
$typeLabels = [
    'credit' => 'Bakiye ekleme',
    'deposit' => 'Bakiye yükleme',
    'adjustment' => 'Bakiye düzeltmesi',
    'admin_adjustment' => 'Bakiye düzeltmesi',
    'purchase' => 'Satın alım',
    'refund' => 'İade',
];
$formatWalletReason = static function (mixed $value): string {
    $reason = trim((string) $value);
    foreach ([
        'Wallet order payment.' => 'Cüzdan bakiyesiyle sipariş ödemesi',
    ] as $english => $turkish) {
        if (str_starts_with($reason, $english)) {
            return $turkish . substr($reason, strlen($english));
        }
    }

    return $reason;
};
$incomingCount = 0;
$outgoingCount = 0;
foreach ($transactions as $transaction) {
    if ((int) $transaction['amount_minor'] >= 0) {
        $incomingCount++;
    } else {
        $outgoingCount++;
    }
}
?>
<section class="content-shell economy-v3 wallet-v3">
  <div class="container economy-v3__shell">
    <header class="economy-v3__hero">
      <div><div class="eyebrow">HESABIM</div><h1><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.tecbe201df7b6', 'Cüzdanım'), ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.tb6fac1b392f8', 'Bakiye durumunu ve tüm cüzdan hareketlerini kolayca takip et.'), ENT_QUOTES, 'UTF-8') ?></p></div>
    </header>

    <?php if (!empty($walletMessage)): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'success','title'=>'Cüzdan işlemi tamamlandı','message'=>(string)$walletMessage]) ?><?php endif; ?>
    <?php if ($topupError !== null): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'danger','title'=>'Cüzdan işlemi tamamlanamadı','message'=>(string)$topupError]) ?><?php endif; ?>

    <div class="wallet-v3__overview">
      <section class="wallet-v3__balance" aria-label="Cüzdan bakiyesi">
        <span class="wallet-v3__icon" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => 'wallet']) ?></span>
        <div><small>Kullanılabilir bakiye</small><strong><?= htmlspecialchars($balance, ENT_QUOTES, 'UTF-8') ?></strong><span><?= htmlspecialchars(strtoupper((string) $wallet['currency']), ENT_QUOTES, 'UTF-8') ?> cinsinden güncel bakiyen</span></div>
      </section>
      <section class="wallet-v3__topup" aria-labelledby="wallet-topup-title">
        <div class="wallet-v3__topup-copy"><div class="eyebrow">CÜZDANINA EKLE</div><h2 id="wallet-topup-title"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t723c657d36cb', 'Bakiye yükle'), ENT_QUOTES, 'UTF-8') ?></h2><p><?= $topupEnabled ? 'Güvenli çevrimiçi ödeme ile cüzdanına bakiye ekle.' : 'Bakiye yükleme, ödeme ayarları tamamlandığında burada açılacak.' ?></p></div>
        <?php $siteImages=is_array($theme['manifest']['site_images']??null)?$theme['manifest']['site_images']:[]; ?><span class="wallet-v3__topup-art" aria-hidden="true"><img src="<?= htmlspecialchars((string)($siteImages['wallet_topup']??'/assets/illustrations/wallet-coins.svg'),ENT_QUOTES,'UTF-8') ?>" alt="" loading="eager" decoding="async" width="180" height="135"></span>
        <?php if ($topupError !== null): ?><p class="notice error wallet-v3__topup-error" role="alert"><?= htmlspecialchars((string) $topupError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <?php if ($topupEnabled): ?>
          <details class="wallet-v3__topup-disclosure"<?= $topupError !== null ? ' open' : '' ?>>
            <summary class="btn btn-primary">Bakiye yükle <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></summary>
            <form class="wallet-v3__topup-form" method="post" action="/cuzdan/yukle">
              <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
              <fieldset><legend>Yükleme tutarı</legend>
                <?php foreach (\Warext\MinecraftWeb\Services\Wallet\WalletTopupService::AMOUNTS as $amountMinor): $amountLabel = number_format($amountMinor / 100, 0, ',', '.') . ' ₺'; ?>
                  <label><input type="radio" name="amount_minor" value="<?= $amountMinor ?>"<?= $amountMinor === 100000 ? ' checked' : '' ?>><span><?= htmlspecialchars($amountLabel, ENT_QUOTES, 'UTF-8') ?></span></label>
                <?php endforeach; ?>
              </fieldset>
              <button class="btn btn-primary" type="submit">Ödemeye geç <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></button>
            </form>
          </details>
        <?php else: ?>
          <div class="wallet-v3__topup-disabled" id="wallet-topup-unavailable" role="status" aria-live="polite">
            <span class="wallet-v3__topup-pending"><span class="wallet-v3__unavailable-icon" aria-hidden="true">i</span><span><strong>Ödeme kurulumu bekleniyor</strong><small id="wallet-topup-unavailable-message">Yönetici çevrimiçi ödeme ayarlarını tamamladığında bakiye yükleme açılacak.</small></span></span>
          </div>
        <?php endif; ?>
      </section>
    </div>



    <section class="economy-v3__panel wallet-v3__history">
      <div class="economy-v3__section-head"><div><div class="eyebrow">HESAP HAREKETLERİ</div><h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t20eb9befcde1', 'Cüzdan geçmişi'), ENT_QUOTES, 'UTF-8') ?></h2></div><span><?= count($transactions) ?> hareket</span></div>
      <?php if ($transactions === []): ?>
        <?= $this->render('components.ui.feedback', ['kind' => 'empty', 'title' => 'Henüz cüzdan hareketi yok', 'message' => 'Bakiye yükleme, alışveriş veya bakiye düzeltmesi olduğunda burada görünecek.']) ?>
      <?php else: ?>
        <nav class="member-filter-tabs wallet-v3__filters" aria-label="Cüzdan hareketlerini filtrele" data-member-filter="wallet-transactions">
          <button type="button" class="is-active" aria-pressed="true" data-filter-value="all">Tümü <span><?= count($transactions) ?></span></button>
          <button type="button" aria-pressed="false" data-filter-value="in">Eklenen <span><?= $incomingCount ?></span></button>
          <button type="button" aria-pressed="false" data-filter-value="out">Harcanan <span><?= $outgoingCount ?></span></button>
        </nav>
        <div class="member-data-table-wrap wallet-v3__table-wrap">
          <table class="member-data-table wallet-v3__table">
            <thead><tr><th>İşlem No</th><th>Tarih</th><th>Açıklama</th><th>Tutar</th><th>Bakiye</th><th>Durum</th></tr></thead>
            <tbody>
            <?php foreach ($transactions as $transaction):
                $amount = (int) $transaction['amount_minor'];
                $incoming = $amount >= 0;
                $type = (string) $transaction['transaction_type'];
                $reason = $formatWalletReason($transaction['reason'] ?? '');
                $direction = $incoming ? 'in' : 'out';
            ?>
              <tr data-filter-item="wallet-transactions" data-filter-status="<?= $direction ?>">
                <td data-label="İşlem No"><strong class="wallet-v3__transaction-id">#TX-<?= str_pad((string) (int) $transaction['id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
                <td data-label="Tarih"><time datetime="<?= htmlspecialchars($this->dateTimeAttribute($transaction['created_at']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($this->formatDateTime($transaction['created_at']), ENT_QUOTES, 'UTF-8') ?></time></td>
                <td data-label="Açıklama"><span class="wallet-v3__entry"><span class="wallet-v3__transaction-icon" data-direction="<?= $direction ?>" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => $incoming ? 'arrow-down' : 'arrow-up']) ?></span><span><strong><?= htmlspecialchars($typeLabels[$type] ?? 'Diğer işlem', ENT_QUOTES, 'UTF-8') ?></strong><?php if ($reason !== ''): ?><small><?= htmlspecialchars($reason, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?></span></span></td>
                <td data-label="Tutar"><strong class="wallet-v3__amount" data-direction="<?= $direction ?>"><?= $incoming ? '+' : '−' ?><?= htmlspecialchars(\Warext\MinecraftWeb\Services\Wallet\WalletAmount::format(abs($amount), (string) $transaction['currency']), ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td data-label="Bakiye"><strong><?= htmlspecialchars(\Warext\MinecraftWeb\Services\Wallet\WalletAmount::format((int) $transaction['balance_after_minor'], (string) $transaction['currency']), ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td data-label="Durum"><span class="commerce-status" data-status="completed"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t7c6f3f5f37bc', 'Tamamlandı'), ENT_QUOTES, 'UTF-8') ?></span></td>
              </tr>
            <?php endforeach; ?>
              <tr data-filter-empty="wallet-transactions" hidden><td colspan="6"><span class="wallet-v3__filtered-empty"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t05b6749ae072', 'Bu filtrede cüzdan hareketi bulunmuyor.'), ENT_QUOTES, 'UTF-8') ?></span></td></tr>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>
</section>

