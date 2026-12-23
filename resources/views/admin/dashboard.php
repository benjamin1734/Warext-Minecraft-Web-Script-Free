<?php
$stats = is_array($stats ?? null) ? $stats : [];
$trends = is_array($trends ?? null) ? $trends : [];
$kpis = [
  ['key'=>'users','label'=>'Toplam Kullanıcı','detail'=>'Kayıtlı hesap','icon'=>'users'],
  ['key'=>'active_users','label'=>'Aktif Kullanıcı','detail'=>'Aktif durumdaki hesap','icon'=>'user'],
  ['key'=>'orders','label'=>'Toplam Sipariş','detail'=>'Tüm siparişler','icon'=>'file-text'],
  ['key'=>'pending_orders','label'=>'İşlemde Sipariş','detail'=>'Ödeme veya teslimat bekleyen','icon'=>'inbox'],
  ['key'=>'active_products','label'=>'Aktif Ürün','detail'=>'Yayındaki mağaza ürünleri','icon'=>'package'],
  ['key'=>'queue_due','label'=>'Teslimat Kuyruğu','detail'=>'Kuyrukta veya tekrar denenecek','icon'=>'send'],
  ['key'=>'failed_notifications','label'=>'Başarısız Bildirim','detail'=>'Teslim edilemeyen bildirim','icon'=>'warning'],
];
$trendMax = 1;
foreach ($trends as $trend) {
    if (!is_array($trend)) continue;
    $trendMax = max(
        $trendMax,
        (int)($trend['users']??0),
        (int)($trend['orders']??0),
    );
}
$typeLabels=['user'=>'Kullanıcı','order'=>'Sipariş','product'=>'Ürün','post'=>'Haber','announcement'=>'Duyuru'];
$searchTypes = is_array($searchTypes ?? null) ? $searchTypes : [];
$permissions = is_array($adminPermissions ?? null) ? $adminPermissions : [];
?>
<section class="admin-v3-dashboard">
  <header class="admin-v3-page-head">
    <div><div class="eyebrow">OPERASYON MERKEZİ</div><h1>Genel Bakış</h1><p>Platformun gerçek operasyon metrikleri, 7 günlük hareketi ve son yönetim kayıtları.</p></div>
    <span class="admin-v3-version">v<?= htmlspecialchars((string)$version,ENT_QUOTES,'UTF-8') ?></span>
  </header>

  <section class="admin-v3-kpis" aria-label="Temel performans göstergeleri">
    <?php foreach($kpis as $kpi): $value=(int)($stats[$kpi['key']]??0); ?>
      <article class="admin-v3-kpi">
        <span class="admin-v3-kpi__icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>$kpi['icon']]) ?></span>
        <div><small><?= htmlspecialchars($kpi['label'],ENT_QUOTES,'UTF-8') ?></small><strong><?= number_format($value,0,',','.') ?></strong><span><?= htmlspecialchars($kpi['detail'],ENT_QUOTES,'UTF-8') ?></span></div>
      </article>
    <?php endforeach; ?>
  </section>

  <div class="admin-v3-dashboard__grid">
    <section class="admin-v3-panel admin-v3-chart-panel" aria-labelledby="admin-trend-title">
      <header class="admin-v3-panel__head">
        <div><div class="eyebrow">SON <?= (int)($trendDays??7) ?> GÜN</div><h2 id="admin-trend-title">Platform hareketi</h2><p>Yeni kullanıcı ve siparişlerin günlük sayıları.</p></div>
        <div class="admin-v3-chart-panel__tools"><div class="admin-v3-chart-legend" aria-label="Grafik açıklaması"><span data-series="users">Kullanıcı</span><span data-series="orders">Sipariş</span></div><form method="get" action="/admin" class="admin-v3-chart-period"><input type="hidden" name="q" value="<?= htmlspecialchars((string)$q,ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="type" value="<?= htmlspecialchars((string)$type,ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="status" value="<?= htmlspecialchars((string)$status,ENT_QUOTES,'UTF-8') ?>"><label for="admin-trend-days">Dönem</label><select id="admin-trend-days" name="days"><option value="7"<?= (int)($trendDays??7)===7?' selected':'' ?>>7 gün</option><option value="30"<?= (int)($trendDays??7)===30?' selected':'' ?>>30 gün</option></select><button class="btn" type="submit">Uygula</button></form></div>
      </header>
      <?php if($trends===[]): ?>
        <?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Trend verisi yok','message'=>'Günlük operasyon verisi oluştuğunda grafik burada görünecek.']) ?>
      <?php else: ?>
        <div class="admin-v3-chart" role="img" aria-label="Son 7 günlük kullanıcı, sipariş ve destek hareketleri">
          <?php foreach($trends as $trend):
            if(!is_array($trend)) continue;
            $users=(int)($trend['users']??0);$orders=(int)($trend['orders']??0);
          ?>
            <div class="admin-v3-chart__day">
              <div class="admin-v3-chart__bars">
                <span data-series="users" style="--bar-height:<?= max(3,(int)round(($users/$trendMax)*100)) ?>%" title="<?= $users ?> yeni kullanıcı"><b><?= $users ?></b></span>
                <span data-series="orders" style="--bar-height:<?= max(3,(int)round(($orders/$trendMax)*100)) ?>%" title="<?= $orders ?> sipariş"><b><?= $orders ?></b></span>
              </div>
              <small><?= htmlspecialchars((string)($trend['label']??''),ENT_QUOTES,'UTF-8') ?></small>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="admin-v3-panel admin-v3-health-summary">
      <header class="admin-v3-panel__head"><div><div class="eyebrow">ANLIK DURUM</div><h2>Operasyon kuyruğu</h2></div></header>
      <div class="admin-v3-health-list">
        <?php if (($permissions['delivery.manage'] ?? false) === true): ?><a href="/admin/delivery"><span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'send']) ?></span><div><strong>Teslimat kuyruğu</strong><small>Kuyrukta veya tekrar denenecek iş</small></div><b><?= (int)($stats['queue_due']??0) ?></b></a><?php endif; ?>
        <?php if (($permissions['integrations.manage'] ?? false) === true): ?><a href="/admin/integrations"><span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'warning']) ?></span><div><strong>Bildirim hataları</strong><small>Başarısız outbound teslimat</small></div><b><?= (int)($stats['failed_notifications']??0) ?></b></a><?php endif; ?>
      </div>
    </section>
  </div>

  <section class="admin-v3-panel admin-v3-search">
    <header class="admin-v3-panel__head"><div><div class="eyebrow">GENEL ARAMA</div><h2>Kayıtlarda ara</h2><p>İzinlerin dahilindeki kullanıcı, sipariş, ürün, haber ve duyuruları bul.</p></div></header>
    <form class="admin-v3-search__form" method="get" action="/admin">
      <label>Arama<input name="q" value="<?= htmlspecialchars((string)$q,ENT_QUOTES,'UTF-8') ?>" maxlength="120" placeholder="Kullanıcı, sipariş, ürün veya içerik..."></label>
      <label>Tür<select name="type"><option value="all"<?= $type==='all'?' selected':'' ?>>Tümü</option><?php foreach(['users'=>'Kullanıcılar','orders'=>'Siparişler','products'=>'Ürünler','content'=>'Haber ve duyurular'] as $key=>$label): if(!in_array($key,$searchTypes,true)) continue; ?><option value="<?= $key ?>"<?= $type===$key?' selected':'' ?>><?= $label ?></option><?php endforeach;?></select></label>
      <label>Durum<input name="status" value="<?= htmlspecialchars((string)$status,ENT_QUOTES,'UTF-8') ?>" maxlength="80" placeholder="active, paid, published, waiting_staff..."></label>
      <div class="admin-v3-search__actions"><button class="btn btn-primary" type="submit"><?= $this->render('components.ui.icon',['name'=>'search']) ?> Ara</button><?php if($q!==''):?><a class="btn" href="/admin">Temizle</a><?php endif;?></div>
    </form>

    <?php if($q!==''): ?>
      <div class="admin-v3-search__results">
        <?php if(empty($searchResults)): ?>
          <?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Sonuç bulunamadı','message'=>'Arama ifadesini veya durum filtresini değiştirerek tekrar deneyebilirsin.']) ?>
        <?php else: foreach($searchResults as $item): ?>
          <a href="<?= htmlspecialchars((string)$item['url'],ENT_QUOTES,'UTF-8') ?>"><span class="admin-v3-search__type"><?= htmlspecialchars($typeLabels[(string)$item['type']]??(string)$item['type'],ENT_QUOTES,'UTF-8') ?></span><span><strong><?= htmlspecialchars((string)$item['title'],ENT_QUOTES,'UTF-8') ?></strong><small><?= htmlspecialchars((string)$item['meta'],ENT_QUOTES,'UTF-8') ?></small></span><span class="badge-label"><?= htmlspecialchars((string)$item['status'],ENT_QUOTES,'UTF-8') ?></span><?= $this->render('components.ui.icon',['name'=>'arrow-right']) ?></a>
        <?php endforeach; endif; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="admin-v3-panel admin-v3-activity">
    <header class="admin-v3-panel__head"><div><div class="eyebrow">SON HAREKETLER</div><h2>Audit aktivitesi</h2><p>Yönetim ve güvenlik işlemlerinin en yeni kayıtları.</p></div><a class="btn" href="/admin/audit">Tümünü Gör</a></header>
    <?php if(empty($recentAudit)): ?>
      <?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Audit hareketi yok','message'=>'Yönetim işlemleri yapıldığında burada görünür.']) ?>
    <?php else: ?>
      <div class="admin-v3-activity__list">
        <?php foreach($recentAudit as $row): ?>
          <article><span class="admin-v3-activity__dot" aria-hidden="true"></span><div><strong><?= htmlspecialchars((string)$row['action'],ENT_QUOTES,'UTF-8') ?></strong><span><?= htmlspecialchars((string)($row['actor_username']??'system'),ENT_QUOTES,'UTF-8') ?> · <?= htmlspecialchars((string)($row['target_type']??'-'),ENT_QUOTES,'UTF-8') ?> #<?= htmlspecialchars((string)($row['target_id']??'-'),ENT_QUOTES,'UTF-8') ?></span></div><time><?= htmlspecialchars((string)$row['created_at'],ENT_QUOTES,'UTF-8') ?></time></article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</section>
