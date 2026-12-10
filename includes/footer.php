<?php
declare(strict_types=1);

$activeNav = $activeNav ?? '';
$stats     = $stats ?? ['all' => 0];
?>
    </main>
  </div>
</div>

<nav class="mobile-nav" aria-label="Mobile">
  <a class="mobile-nav-link<?= $activeNav === 'home' ? ' active' : '' ?>" href="home.php">
    <?= nav_icon('home') ?>
    <span>Home</span>
  </a>
  <a class="mobile-nav-link<?= $activeNav === 'genres' ? ' active' : '' ?>" href="genres.php">
    <?= nav_icon('genres') ?>
    <span>Genres</span>
  </a>
  <a class="mobile-nav-link<?= $activeNav === 'watchlist' ? ' active' : '' ?>" href="watchlist.php">
    <span class="mobile-icon-wrap">
      <?= nav_icon('watchlist') ?>
      <span class="mobile-badge" data-watchlist-badge><?= (int) ($stats['all'] ?? 0) ?></span>
    </span>
    <span>Watchlist</span>
  </a>
  <a class="mobile-nav-link<?= $activeNav === 'me' ? ' active' : '' ?>" href="me.php">
    <?= nav_icon('me') ?>
    <span>Me</span>
  </a>
</nav>

<div class="toast" id="toast" role="status" aria-live="polite" hidden></div>

<script src="assets/js/app.js"></script>
</body>
</html>
