<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$user = current_user();
if (!$user) {
    redirect('login.php');
}

$stats      = watchlist_stats((int) $user['id']);
$activeNav  = $activeNav ?? '';
$pageTitle  = $pageTitle ?? 'Home';
$isSearch   = !empty($isSearchPage);
$searchText = $isSearch ? (string) ($searchQuery ?? '') : '';
$flash      = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?> &middot; Watch List 2.0</title>
  <?= theme_boot_script() ?>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <a class="brand" href="home.php" aria-label="Watch List home">
      <span class="brand-mark">W</span>
      <span class="brand-text">WATCH LIST</span>
    </a>

    <nav class="nav" aria-label="Main">
      <a class="nav-link<?= $activeNav === 'home' ? ' active' : '' ?>" href="home.php">
        <span class="nav-icon"><?= nav_icon('home') ?></span>
        <span>Home</span>
      </a>
      <a class="nav-link<?= $activeNav === 'genres' ? ' active' : '' ?>" href="genres.php">
        <span class="nav-icon"><?= nav_icon('genres') ?></span>
        <span>Genres</span>
      </a>
      <a class="nav-link<?= $activeNav === 'watchlist' ? ' active' : '' ?>" href="watchlist.php">
        <span class="nav-icon"><?= nav_icon('watchlist') ?></span>
        <span>My Watchlist</span>
        <span class="nav-badge" data-watchlist-badge><?= (int) $stats['all'] ?></span>
      </a>
      <a class="nav-link<?= $activeNav === 'me' ? ' active' : '' ?>" href="me.php">
        <span class="nav-icon"><?= nav_icon('me') ?></span>
        <span>Me</span>
      </a>
    </nav>

    <div class="sidebar-user">
      <span class="avatar"><?= e(user_initials((string) $user['name'])) ?></span>
      <span class="sidebar-user-meta">
        <strong><?= e((string) $user['name']) ?></strong>
        <span><?= e((string) $user['email']) ?></span>
      </span>
      <a class="icon-btn" href="logout.php" title="Log out" aria-label="Log out">
        <?= nav_icon('logout') ?>
      </a>
    </div>
  </aside>

  <div class="main">
    <div class="topbar">
      <form class="searchbar" action="search.php" method="get" role="search" <?= $isSearch ? 'data-live-search="1"' : '' ?>>
        <span class="searchbar-icon"><?= nav_icon('search') ?></span>
        <input
          type="search"
          name="q"
          id="topSearch"
          placeholder="Search movies and series"
          value="<?= e($searchText) ?>"
          autocomplete="off"
          aria-label="Search movies and series"
        >
        <button type="button" class="search-clear" id="searchClear" aria-label="Clear search" <?= $searchText === '' ? 'hidden' : '' ?>>&times;</button>
      </form>

      <?= theme_toggle() ?>
    </div>

    <main class="page">
      <?php if ($flash): ?>
        <div class="flash flash-<?= e((string) $flash['type']) ?>" role="status">
          <?= e((string) $flash['message']) ?>
        </div>
      <?php endif; ?>
