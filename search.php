<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
$user = require_login();

$query   = (string) ($_GET['q'] ?? '');
$saved   = saved_title_ids((int) $user['id']);
$payload = search_payload($query, $saved);

$isSearchPage = true;
$searchQuery  = (string) $payload['q'];
$pageTitle    = 'Search';
$activeNav    = 'home';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <p class="eyebrow">Search</p>
    <h1 class="page-title">Find your next story.</h1>
    <p class="result-count" data-result-count><?= $payload['countHtml'] ?></p>
  </div>
</div>

<div class="card-grid" data-search-results><?= $payload['html'] ?></div>

<div class="empty-state" data-search-empty<?= $payload['count'] > 0 ? ' hidden' : '' ?>>
  <span class="empty-icon"><?= nav_icon('search') ?></span>
  <h3 data-empty-title><?= e((string) ($payload['emptyTitle'] ?: 'Search for a story')) ?></h3>
  <p data-empty-text><?= e((string) ($payload['emptyText'] ?: 'Type a title above and results appear as you type.')) ?></p>
  <a class="btn btn-ghost" href="genres.php">Browse genres</a>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
