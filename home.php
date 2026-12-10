<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
$user = require_login();

$tabs = [
    'for-you'     => ['label' => 'For you', 'heading' => 'Trending Now', 'sub' => 'A little of everything everyone is watching right now.'],
    'movies'      => ['label' => 'Movies', 'heading' => 'Trending Movies', 'sub' => 'Films worth clearing your evening for.'],
    'series'      => ['label' => 'TV series', 'heading' => 'Trending Series', 'sub' => 'Shows to start tonight and finish too fast.'],
    'coming-soon' => ['label' => 'Coming soon', 'heading' => 'Coming Soon', 'sub' => 'Set a reminder for films that have not hit theaters yet.'],
];

$tab = (string) ($_GET['tab'] ?? 'for-you');
if (!isset($tabs[$tab])) {
    $tab = 'for-you';
}

$type     = null;
$upcoming = $tab === 'coming-soon';
if ($tab === 'movies') {
    $type = 'movie';
} elseif ($tab === 'series') {
    $type = 'series';
}

$options = $upcoming
    ? ['upcoming' => true, 'order' => 'release']
    : ['trending' => true, 'order' => 'rating'];
if ($type !== null) {
    $options['type'] = $type;
}

$titles = fetch_titles($options);

if (!$titles && !$upcoming) {
    $titles = fetch_titles(['type' => $type, 'order' => 'rating']);
}

$savedIds    = saved_title_ids((int) $user['id']);
$remindedIds = $upcoming ? reminded_title_ids((int) $user['id']) : [];
$total       = count($titles);

$pageTitle = 'Home';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>

<div class="tabs" role="tablist" aria-label="Home categories">
  <?php foreach ($tabs as $key => $config): ?>
    <a
      class="tab<?= $tab === $key ? ' active' : '' ?>"
      href="home.php?tab=<?= e($key) ?>"
      role="tab"
      aria-selected="<?= $tab === $key ? 'true' : 'false' ?>"
    ><?= e($config['label']) ?></a>
  <?php endforeach; ?>
</div>

<div class="home-head">
  <div>
    <p class="eyebrow">Discover</p>
    <h1 class="page-title"><?= e($tabs[$tab]['heading']) ?></h1>
    <p class="page-sub"><?= e($tabs[$tab]['sub']) ?></p>
  </div>
  <div class="home-head-right">
    <span class="carousel-counter"><?= e((string) $total) ?> titles</span>
  </div>
</div>

<?php if ($total === 0): ?>
  <div class="empty-state">
    <span class="empty-icon"><?= nav_icon('spark') ?></span>
    <h3><?= $upcoming ? 'No upcoming titles yet' : 'Nothing trending yet' ?></h3>
    <p><?= $upcoming ? 'New release dates are on the way. Check back soon.' : 'New stories are on the way. Check back soon.' ?></p>
  </div>
<?php else: ?>
  <div class="card-grid">
    <?php foreach ($titles as $title): ?>
      <?= $upcoming ? coming_soon_card_markup($title, $remindedIds) : grid_card_markup($title, $savedIds) ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
