<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
$user = require_login();

$genreId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$genre   = $genreId ? get_genre((int) $genreId) : null;

if (!$genre) {
    set_flash('error', 'That genre could not be found.');
    redirect('genres.php');
}

$titles   = fetch_titles(['genre_id' => (int) $genre['id'], 'order' => 'popular']);
$savedIds = saved_title_ids((int) $user['id']);
$count    = count($titles);

$pageTitle = (string) $genre['name'];
$activeNav = 'genres';
require __DIR__ . '/includes/header.php';
?>

<a class="back-link" href="genres.php"><?= nav_icon('back') ?> All genres</a>

<div class="detail-head">
  <div>
    <p class="eyebrow">Genre</p>
    <h1 class="page-title"><?= e((string) $genre['name']) ?></h1>
    <p class="page-sub"><?= e((string) $genre['tagline']) ?></p>
    <div class="detail-meta">
      <span class="pill"><?= $count ?> title<?= $count === 1 ? '' : 's' ?></span>
      <span class="pill">Popular first</span>
    </div>
  </div>
</div>

<?php if ($count === 0): ?>
  <div class="empty-state">
    <span class="empty-icon"><?= nav_icon('genres') ?></span>
    <h3>Nothing here yet</h3>
    <p>We are still collecting stories for this mood. Try another genre.</p>
    <a class="btn btn-ghost" href="genres.php">Browse genres</a>
  </div>
<?php else: ?>
  <div class="card-grid">
    <?php foreach ($titles as $title): ?>
      <?= grid_card_markup($title, $savedIds) ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
