<?php
$homepageSections = is_array($homepageSections ?? null) ? array_values($homepageSections) : [];
$heroSection = null;
$leftSections = [];
$mainSections = [];
$rightSections = [];
$leftKeys = ['announcement', 'server_status', 'server_ip', 'discord'];
$rightKeys = ['statistics', 'staff', 'vote_leaderboard', 'player_leaderboard', 'social'];

foreach ($homepageSections as $homeSection) {
    if (!is_array($homeSection)) {
        continue;
    }
    $homeKey = is_string($homeSection['key'] ?? null) ? (string) $homeSection['key'] : '';
    // The shared global carousel is the only homepage hero; suppress the legacy builder hero.
    if ($homeKey === 'hero') {
        continue;
    }
    // Statistics now includes the configured Discord community card below the counters.
    if ($homeKey === 'discord') {
        continue;
    }
    if ($homeKey === 'hero' && $heroSection === null) {
        $heroSection = $homeSection;
        continue;
    }
    if ($homeKey === 'entry_journeys') {
        $mainSections[] = $homeSection;
    } elseif (in_array($homeKey, $leftKeys, true)) {
        $leftSections[] = $homeSection;
    } elseif (in_array($homeKey, $rightKeys, true)) {
        $rightSections[] = $homeSection;
    } else {
        $mainSections[] = $homeSection;
    }
}

$homeViewContext = get_defined_vars();
$renderNamelessSection = function (array $homeSection) use ($homepageSections, $homeViewContext): string {
    $homeKey = (string) ($homeSection['key'] ?? '');
    $safeKey = preg_match('/^[a-z][a-z0-9_]{1,60}$/', $homeKey) === 1 ? $homeKey : '';
    if ($safeKey === '') {
        return '';
    }
    $view = $safeKey === 'entry_journeys'
        ? 'homepage.entry-journeys'
        : 'homepage.sections.' . str_replace('_', '-', $safeKey);
    $classKey = htmlspecialchars(str_replace('_', '-', $safeKey), ENT_QUOTES, 'UTF-8');
    return '<div class="home-stage home-stage--' . $classKey . '">'
        . $this->render($view, array_merge($homeViewContext, [
            'section' => $homeSection,
            'homepageSections' => $homepageSections,
        ]))
        . '</div>';
};

$hasLeft = $leftSections !== [];
$hasRight = $rightSections !== [];
$layoutVariant = $hasLeft && $hasRight ? 'three-column' : ($hasLeft ? 'left-column' : ($hasRight ? 'right-column' : 'single-column'));
?>
<div class="homepage-builder-output nameless-homepage">
  <?php if (is_array($heroSection)): ?>
    <div class="nameless-homepage__masthead">
      <?= $renderNamelessSection($heroSection) ?>
    </div>
  <?php endif; ?>
  <div class="container nameless-home-layout nameless-home-layout--<?= htmlspecialchars($layoutVariant, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($hasLeft): ?>
      <aside class="nameless-home-column nameless-home-column--left" aria-label="Sunucu ve topluluk bilgileri">
        <?php foreach ($leftSections as $homeSection): ?><?= $renderNamelessSection($homeSection) ?><?php endforeach; ?>
      </aside>
    <?php endif; ?>
    <div class="nameless-home-column nameless-home-column--main">
      <?php foreach ($mainSections as $homeSection): ?><?= $renderNamelessSection($homeSection) ?><?php endforeach; ?>
    </div>
    <?php if ($hasRight): ?>
      <aside class="nameless-home-column nameless-home-column--right" aria-label="Topluluk özeti">
        <?php foreach ($rightSections as $homeSection): ?><?= $renderNamelessSection($homeSection) ?><?php endforeach; ?>
      </aside>
    <?php endif; ?>
  </div>
</div>
