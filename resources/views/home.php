<?php
$homepageSections = is_array($homepageSections ?? null) ? array_values($homepageSections) : [];
$useDefaultNetworkRail = (string) ($theme['key'] ?? '') === 'default';
$useDefaultCompositionZones = $useDefaultNetworkRail;
$networkRailKeys = ['server_status', 'server_ip', 'discord'];
$sectionCount = count($homepageSections);
$showcaseIndexes = [];
$deferredNetworkRail = [];
if ($useDefaultCompositionZones) {
    foreach ($homepageSections as $candidateIndex => $candidateSection) {
        if (!is_array($candidateSection)) continue;
        $candidateKey = (string) ($candidateSection['key'] ?? '');
        if (in_array($candidateKey, ['campaigns', 'featured_news', 'forum_recent'], true)) {
            $showcaseIndexes[] = $candidateIndex;
        }
    }
}
$heroHasServerWidget = false;
if ($useDefaultNetworkRail) {
    foreach ($homepageSections as $candidateSection) {
        if (!is_array($candidateSection) || (string)($candidateSection['key'] ?? '') !== 'hero') continue;
        $candidateConfig = is_array($candidateSection['config'] ?? null) ? $candidateSection['config'] : [];
        $candidateData = is_array($candidateSection['data'] ?? null) ? $candidateSection['data'] : [];
        $candidateServer = is_array($candidateData['server'] ?? null) ? $candidateData['server'] : [];
        $heroHasServerWidget = ($candidateConfig['server_widget'] ?? false) === true
            && !empty($candidateServer['address']);
        break;
    }
}
$deferredAnnouncement = null;
$announcementShownInShowcase = false;
if ($useDefaultCompositionZones) {
    foreach ($homepageSections as $announcementSection) {
        if (is_array($announcementSection) && (string) ($announcementSection['key'] ?? '') === 'announcement') {
            $deferredAnnouncement = $announcementSection;
            break;
        }
    }
}
?>
<div class="homepage-builder-output homepage-v3">
<?php for ($index = 0; $index < $sectionCount; $index++):
    $section = $homepageSections[$index] ?? null;
    if (!is_array($section)) continue;
    $key = is_string($section['key'] ?? null) ? (string) $section['key'] : '';
    if (preg_match('/^[a-z][a-z0-9_]{1,60}$/', $key) !== 1) continue;

    // Keep the designed hero as the first member-facing section; the current
    // announcement remains visible directly after it.
    if ($useDefaultCompositionZones && $key === 'announcement') continue;

    // The default homepage presents its live community counts in the hero and
    // reserves the first section after it for the editorial showcase.
    if ($useDefaultCompositionZones && in_array($key, ['entry_journeys', 'statistics'], true)) {
        continue;
    }

    if ($useDefaultNetworkRail && $heroHasServerWidget && in_array($key, $networkRailKeys, true)):
        $cursor = $index;
        while ($cursor < $sectionCount) {
            $candidate = $homepageSections[$cursor] ?? null;
            if (!is_array($candidate) || !in_array((string) ($candidate['key'] ?? ''), $networkRailKeys, true)) {
                break;
            }
            $cursor++;
        }
        $index = $cursor - 1;
        continue;
    endif;

    if ($useDefaultNetworkRail && in_array($key, $networkRailKeys, true)):
        $cluster = [];
        $cursor = $index;
        while ($cursor < $sectionCount) {
            $candidate = $homepageSections[$cursor] ?? null;
            if (!is_array($candidate)) break;
            $candidateKey = is_string($candidate['key'] ?? null) ? (string) $candidate['key'] : '';
            if (!in_array($candidateKey, $networkRailKeys, true)) break;
            if (!($heroHasServerWidget && $candidateKey === 'server_status')) {
                $cluster[] = $candidate;
            }
            $cursor++;
        }
        if ($cluster !== []):
            $deferredNetworkRail = $cluster;
            $index = $cursor - 1;
            continue;
        endif;
    endif;

    if ($useDefaultCompositionZones && $key === 'featured_products'):
        $nextSection = $homepageSections[$index + 1] ?? null;
        $nextKey = is_array($nextSection) && is_string($nextSection['key'] ?? null) ? (string) $nextSection['key'] : '';
        if ($nextKey === 'store_categories'):
?>
  <section class="home-stage home-stage--commerce-zone">
    <div class="container home-commerce-zone">
      <div class="home-commerce-zone__products">
        <?= $this->render('homepage.sections.featured-products', array_merge(get_defined_vars(), ['section' => $section])) ?>
      </div>
      <div class="home-commerce-zone__categories">
        <?= $this->render('homepage.sections.store-categories', array_merge(get_defined_vars(), ['section' => $nextSection])) ?>
      </div>
    </div>
  </section>
<?php
            $index++;
            continue;
        endif;
    endif;

    if ($useDefaultCompositionZones && in_array($key, ['campaigns', 'featured_news', 'forum_recent'], true)):
        if ($index !== ($showcaseIndexes[0] ?? -1)) continue;
?>
  <section class="home-stage home-stage--showcase" aria-label="Öne çıkan topluluk içerikleri">
    <div class="container home-showcase-grid">
      <?php
      foreach (['campaigns', 'featured_news', 'forum_recent'] as $showcaseKey):
          $showcaseRenderSection = null;
          foreach ($homepageSections as $showcaseSection) {
              if (is_array($showcaseSection) && (string) ($showcaseSection['key'] ?? '') === $showcaseKey) {
                  $showcaseRenderSection = $showcaseSection;
                  break;
              }
          }
          if (!is_array($showcaseRenderSection)) {
              if ($showcaseKey !== 'campaigns') {
                  continue;
              }
              $showcaseRenderSection = ['key' => 'campaigns', 'config' => [], 'data' => ['campaigns' => []]];
          }

          $showcaseData = is_array($showcaseRenderSection['data'] ?? null) ? $showcaseRenderSection['data'] : [];
          if ($showcaseKey === 'campaigns' && (array) ($showcaseData['campaigns'] ?? []) === []) {
              $showcaseConfig = is_array($showcaseRenderSection['config'] ?? null) ? $showcaseRenderSection['config'] : [];
              $announcementData = is_array($deferredAnnouncement['data']['announcement'] ?? null)
                  ? $deferredAnnouncement['data']['announcement']
                  : null;
              $announcementTitle = trim((string) ($announcementData['title'] ?? ''));
              $announcementCopy = trim((string) ($announcementData['plain_text'] ?? ''));
              $announcementEyebrow = trim((string) ($showcaseConfig['showcase_label'] ?? ''));
              if ($announcementEyebrow === '') {
                  $announcementEyebrow = preg_match('/etkinlik/i', $announcementTitle . ' ' . $announcementCopy) === 1
                      ? 'Aktif Etkinlik'
                      : 'Son Duyuru';
              }
              if ($announcementData === null) {
                  $announcementEyebrow = 'Topluluk';
                  $announcementTitle = 'Topluluğun gündemini takip et';
                  $announcementCopy = 'Yeni duyuru ve etkinlikler burada yayınlanır.';
              } else {
                  if ($announcementTitle === '') $announcementTitle = 'Topluluktaki yenilikleri keşfet';
                  if ($announcementCopy === '') $announcementCopy = 'Etkinlikler, duyurular ve sunucu haberleri';
              }
              $showcaseStatus = trim((string) ($showcaseConfig['showcase_status'] ?? ''));
              $showcaseImage = trim((string) ($showcaseConfig['showcase_image_url'] ?? ''));
              if ($showcaseImage === '') $showcaseImage = '/assets/illustrations/active-event-mining-v1.webp';
              $showcaseCta = trim((string) ($showcaseConfig['showcase_cta_label'] ?? ''));
              if ($showcaseCta === '') $showcaseCta = 'Duyuruyu Gör';
              $showcaseUrl = trim((string) ($showcaseConfig['showcase_url'] ?? ''));
              if ($showcaseUrl === '') $showcaseUrl = '/duyurular';
              $announcementShownInShowcase = $announcementData !== null;
              echo '<div class="home-showcase-card home-showcase-card--campaigns">';
              echo '<section class="home-section home-activity-feature"><div class="container">';
              echo '<header class="home-section-heading"><div class="home-section-heading__copy"><div class="ui-surface__eyebrow">Topluluk</div><h2>' . htmlspecialchars($announcementEyebrow, ENT_QUOTES, 'UTF-8') . '</h2></div>';
              if ($showcaseStatus !== '') echo '<span class="home-activity-status">' . htmlspecialchars($showcaseStatus, ENT_QUOTES, 'UTF-8') . '</span>';
              echo '</header>';
              echo '<a class="home-activity-card" href="' . htmlspecialchars($showcaseUrl, ENT_QUOTES, 'UTF-8') . '"><img src="' . htmlspecialchars($showcaseImage, ENT_QUOTES, 'UTF-8') . '" alt="" loading="eager" fetchpriority="high" decoding="sync"><span class="home-activity-card__shade" aria-hidden="true"></span><span class="home-activity-card__copy"><strong>' . htmlspecialchars($announcementTitle, ENT_QUOTES, 'UTF-8') . '</strong><span>' . htmlspecialchars($announcementCopy, ENT_QUOTES, 'UTF-8') . '</span><b>' . htmlspecialchars($showcaseCta, ENT_QUOTES, 'UTF-8') . ' <span aria-hidden="true">→</span></b></span></a>';
              echo '</div></section></div>';
              continue;
          }
          if ($showcaseKey === 'featured_news') {
              $showcasePosts = is_array($showcaseData['posts'] ?? null) ? $showcaseData['posts'] : [];
              $showcaseData['posts'] = array_slice($showcasePosts, 0, 1);
              $showcaseRenderSection['data'] = $showcaseData;
              $showcaseRenderSection['config'] = array_merge(
                  is_array($showcaseRenderSection['config'] ?? null) ? $showcaseRenderSection['config'] : [],
                  ['title' => 'Son Haberler']
              );
          } elseif ($showcaseKey === 'campaigns') {
              $showcaseRows = is_array($showcaseData['campaigns'] ?? null) ? $showcaseData['campaigns'] : [];
              $showcaseData['campaigns'] = array_slice($showcaseRows, 0, 2);
              $showcaseRenderSection['data'] = $showcaseData;
              $showcaseRenderSection['config'] = array_merge(
                  is_array($showcaseRenderSection['config'] ?? null) ? $showcaseRenderSection['config'] : [],
                  ['title' => 'Aktif Kampanyalar']
              );
          } else {
              $showcaseRenderSection['config'] = array_merge(
                  is_array($showcaseRenderSection['config'] ?? null) ? $showcaseRenderSection['config'] : [],
                  ['title' => 'Son Forum Konuları']
              );
          }

          $showcaseCardClass = 'home-showcase-card home-showcase-card--' . htmlspecialchars(str_replace('_', '-', $showcaseKey), ENT_QUOTES, 'UTF-8');
          $showcaseCardAttributes = $showcaseKey === 'forum_recent'
              ? ' data-topic-count="' . count((array) ($showcaseData['topics'] ?? [])) . '"'
              : '';
          echo '<div class="' . $showcaseCardClass . '"' . $showcaseCardAttributes . '>';
          echo $this->render('homepage.sections.' . str_replace('_', '-', $showcaseKey), array_merge(get_defined_vars(), ['section' => $showcaseRenderSection]));
          echo '</div>';
      endforeach;
      ?>
    </div>
  </section>
<?php if ($deferredNetworkRail !== []): ?>
  <section class="home-stage home-stage--network-rail" aria-label="Sunucu ve topluluk bağlantıları">
    <div class="container home-network-rail" data-items="<?= count($deferredNetworkRail) ?>">
      <?php foreach ($deferredNetworkRail as $railSection):
        $railKey = (string) $railSection['key'];
      ?>
        <div class="home-network-rail__slot home-network-rail__slot--<?= htmlspecialchars(str_replace('_', '-', $railKey), ENT_QUOTES, 'UTF-8') ?>">
          <?= $this->render('homepage.sections.' . str_replace('_', '-', $railKey), array_merge(get_defined_vars(), [
              'section' => $railSection,
              'compactNetworkRail' => true,
          ])) ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php $deferredNetworkRail = []; ?>
<?php endif; ?>
<?php if (is_array($deferredAnnouncement) && !$announcementShownInShowcase): ?>
  <div class="home-stage home-stage--announcement">
    <?= $this->render('homepage.sections.announcement', array_merge(get_defined_vars(), ['section' => $deferredAnnouncement])) ?>
  </div>
<?php endif; ?>
<?php
        foreach ($homepageSections as $journeySection) {
            if (!is_array($journeySection) || (string) ($journeySection['key'] ?? '') !== 'entry_journeys') {
                continue;
            }
            echo $this->render('homepage.entry-journeys', array_merge(get_defined_vars(), ['section' => $journeySection]));
            break;
        }
        continue;
    endif;


    if ($useDefaultCompositionZones && $key === 'forum_recent'):
        $nextSection = $homepageSections[$index + 1] ?? null;
        $nextKey = is_array($nextSection) && is_string($nextSection['key'] ?? null) ? (string) $nextSection['key'] : '';
        if ($nextKey === 'vote_cta'):
?>
  <section class="home-stage home-stage--community-zone">
    <div class="container home-community-zone">
      <div class="home-community-zone__forum">
        <?= $this->render('homepage.sections.forum-recent', array_merge(get_defined_vars(), ['section' => $section])) ?>
      </div>
      <aside class="home-community-zone__vote">
        <?= $this->render('homepage.sections.vote-cta', array_merge(get_defined_vars(), ['section' => $nextSection])) ?>
      </aside>
    </div>
  </section>
<?php
            $index++;
            continue;
        endif;
    endif;

    if ($useDefaultCompositionZones && $key === 'faq'):
        $nextSection = $homepageSections[$index + 1] ?? null;
        $nextKey = is_array($nextSection) && is_string($nextSection['key'] ?? null) ? (string) $nextSection['key'] : '';
        if ($nextKey === 'support'):
?>
  <section class="home-stage home-stage--help-zone">
    <div class="container home-help-zone">
      <div class="home-help-zone__faq">
        <?= $this->render('homepage.sections.faq', array_merge(get_defined_vars(), ['section' => $section])) ?>
      </div>
      <div class="home-help-zone__support">
        <?= $this->render('homepage.sections.support', array_merge(get_defined_vars(), ['section' => $nextSection])) ?>
      </div>
    </div>
  </section>
<?php
            $index++;
            continue;
        endif;
    endif;

    if ($useDefaultCompositionZones && $key === 'statistics'):
        $nextSection = $homepageSections[$index + 1] ?? null;
        $nextKey = is_array($nextSection) && is_string($nextSection['key'] ?? null) ? (string) $nextSection['key'] : '';
        if ($nextKey === 'footer_cta'):
?>
  <section class="home-stage home-stage--closing-zone">
    <div class="container home-closing-zone">
      <div class="home-closing-zone__stats">
        <?= $this->render('homepage.sections.statistics', array_merge(get_defined_vars(), ['section' => $section])) ?>
      </div>
      <div class="home-closing-zone__cta">
        <?= $this->render('homepage.sections.footer-cta', array_merge(get_defined_vars(), ['section' => $nextSection])) ?>
      </div>
    </div>
  </section>
<?php
            $index++;
            continue;
        endif;
    endif;
?>
  <div class="home-stage home-stage--<?= htmlspecialchars(str_replace('_', '-', $key), ENT_QUOTES, 'UTF-8') ?>">
    <?= $this->render('homepage.sections.' . str_replace('_', '-', $key), array_merge(get_defined_vars(), ['section' => $section])) ?>
  </div>
<?php endfor; ?>
<?php if ($deferredNetworkRail !== []): ?>
  <section class="home-stage home-stage--network-rail" aria-label="Sunucu ve topluluk bağlantıları">
    <div class="container home-network-rail" data-items="<?= count($deferredNetworkRail) ?>">
      <?php foreach ($deferredNetworkRail as $railSection):
        $railKey = (string) $railSection['key'];
      ?>
        <div class="home-network-rail__slot home-network-rail__slot--<?= htmlspecialchars(str_replace('_', '-', $railKey), ENT_QUOTES, 'UTF-8') ?>">
          <?= $this->render('homepage.sections.' . str_replace('_', '-', $railKey), array_merge(get_defined_vars(), [
              'section' => $railSection,
              'compactNetworkRail' => true,
          ])) ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>
</div>
