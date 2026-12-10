<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
$user = require_login();

$genres = get_genres();

$pageTitle = 'Genres';
$activeNav = 'genres';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <p class="eyebrow">Browse</p>
    <h1 class="page-title">Pick your mood.</h1>
    <p class="page-sub">Find your next story by the feeling you are after.</p>
  </div>
</div>

<div class="genre-grid">
  <?php $index = 0; ?>
  <?php foreach ($genres as $genre): ?>
    <?php
      $palette = genre_palette((string) $genre['name']);
      $count   = genre_placeholder_count((string) $genre['name']);
    ?>
    <a class="genre-card <?= e($palette) ?>" href="genre.php?id=<?= (int) $genre['id'] ?>" style="--i: <?= (int) $index++ ?>">
      <span class="genre-badge"><?= genre_icon((string) $genre['name']) ?></span>
      <div class="genre-card-text">
        <h3><?= e((string) $genre['name']) ?></h3>
        <p class="genre-tagline"><?= e((string) $genre['tagline']) ?></p>
      </div>
      <span class="genre-count"><?= (int) $count ?> titles</span>
      <span class="genre-arrow"><?= nav_icon('arrow') ?></span>
    </a>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
