<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
$user = require_login();

$allowedTabs = ['all', 'pending', 'watched', 'reminded'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tab = (string) ($_POST['tab'] ?? 'all');
    if (!in_array($tab, $allowedTabs, true)) {
        $tab = 'all';
    }

    $redirect = 'watchlist.php' . ($tab === 'all' ? '' : '?tab=' . $tab);

    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect($redirect);
    }

    $action  = (string) ($_POST['action'] ?? '');
    $titleId = filter_var($_POST['title_id'] ?? null, FILTER_VALIDATE_INT);

    if (!$titleId) {
        set_flash('error', 'That title could not be found.');
        redirect($redirect);
    }

    if ($action === 'status') {
        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, ['pending', 'watched'], true)) {
            set_flash('error', 'That status is not valid.');
            redirect($redirect);
        }

        $stmt = $pdo->prepare('UPDATE watchlist SET status = ? WHERE user_id = ? AND title_id = ?');
        $stmt->execute([$status, (int) $user['id'], (int) $titleId]);

        if ($stmt->rowCount() > 0) {
            set_flash('success', $status === 'watched' ? 'Marked as watched.' : 'Moved back to pending.');
        } else {
            set_flash('error', 'That title is not in your watchlist.');
        }
        redirect($redirect);
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM watchlist WHERE user_id = ? AND title_id = ?');
        $stmt->execute([(int) $user['id'], (int) $titleId]);
        set_flash('success', $tab === 'reminded' ? 'Reminder removed.' : 'Removed from your watchlist.');
        redirect($redirect);
    }

    set_flash('error', 'Unknown action.');
    redirect($redirect);
}

$tab = (string) ($_GET['tab'] ?? 'all');
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'all';
}

$stats = watchlist_stats((int) $user['id']);
$items = fetch_watchlist((int) $user['id'], $tab === 'all' ? null : $tab);

$tabLabels = [
    'all'      => 'All',
    'pending'  => 'Pending',
    'watched'  => 'Watched',
    'reminded' => 'Reminders',
];

$statusClasses = [
    'pending'  => 'status-pending',
    'watched'  => 'status-watched',
    'reminded' => 'status-reminder',
];

$statusLabels = [
    'pending'  => 'Pending',
    'watched'  => 'Watched',
    'reminded' => 'Reminder',
];

$emptyCopy = [
    'all' => [
        'title' => 'Your list is waiting',
        'text'  => 'Save a movie or series and it will live here, ready for your next night in.',
        'cta'   => 'Browse trending titles',
        'href'  => 'home.php',
    ],
    'pending' => [
        'title' => 'Nothing pending',
        'text'  => 'Everything you saved is already watched. Time to add something new.',
        'cta'   => 'Browse trending titles',
        'href'  => 'home.php',
    ],
    'watched' => [
        'title' => 'No watched titles yet',
        'text'  => 'Mark something watched and it will show up here as part of your story.',
        'cta'   => 'See what is pending',
        'href'  => 'watchlist.php?tab=pending',
    ],
    'reminded' => [
        'title' => 'No reminders yet',
        'text'  => 'Set reminders for upcoming movies and they will wait here until release day.',
        'cta'   => 'Browse coming soon',
        'href'  => 'home.php?tab=coming-soon',
    ],
];

$pageTitle = 'My Watchlist';
$activeNav = 'watchlist';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <p class="eyebrow">Your library</p>
    <h1 class="page-title">My Watchlist</h1>
    <p class="page-sub">Everything you have saved, all in one quiet place.</p>
  </div>
</div>

<div class="tabs" role="tablist" aria-label="Watchlist filters">
  <?php foreach ($tabLabels as $key => $label): ?>
    <a
      class="tab<?= $tab === $key ? ' active' : '' ?>"
      href="watchlist.php<?= $key === 'all' ? '' : '?tab=' . e($key) ?>"
      role="tab"
      aria-selected="<?= $tab === $key ? 'true' : 'false' ?>"
    ><?= e($label) ?><span class="tab-count"><?= (int) $stats[$key] ?></span></a>
  <?php endforeach; ?>
</div>

<?php if (!$items): ?>
  <div class="empty-state">
    <span class="empty-icon"><?= nav_icon($tab === 'watched' ? 'check' : ($tab === 'reminded' ? 'spark' : 'watchlist')) ?></span>
    <h3><?= e($emptyCopy[$tab]['title']) ?></h3>
    <p><?= e($emptyCopy[$tab]['text']) ?></p>
    <a class="btn btn-primary" href="<?= e($emptyCopy[$tab]['href']) ?>"><?= e($emptyCopy[$tab]['cta']) ?></a>
  </div>
<?php else: ?>
  <div class="watchlist-grid">
    <?php foreach ($items as $item): ?>
      <?php
      $isReminder   = $item['status'] === 'reminded';
      $confirmRemove = $isReminder
          ? 'Remove the reminder for "' . $item['name'] . '"?'
          : 'Remove "' . $item['name'] . '" from your watchlist?';
      $removeAction  = $isReminder ? 'Remove reminder' : 'Remove from watchlist';
      ?>
      <article class="watchlist-card">
        <div class="watchlist-poster">
          <?= poster_markup($item) ?>
        </div>
        <div class="watchlist-body">
          <span class="status-pill <?= e($statusClasses[$item['status']] ?? 'status-pending') ?>">
            <?= e($statusLabels[$item['status']] ?? 'Pending') ?>
          </span>
          <h3 class="card-title"><?= e((string) $item['name']) ?></h3>
          <p class="card-meta">
            <?php if ($isReminder): ?>
              <span class="coming-date">Coming <?= e(format_release_date($item['release_date'] ?? null)) ?></span>
              &middot; <?= e(type_label((string) $item['type'])) ?>
            <?php else: ?>
              <?= e((string) $item['year']) ?> &middot; <?= e(type_label((string) $item['type'])) ?>
              &middot; <span class="meta-rating"><span aria-hidden="true">&#9733;</span> <?= e(format_rating($item['rating'])) ?></span>
            <?php endif; ?>
          </p>
          <?php if (($item['genres'] ?? '') !== ''): ?>
            <p class="card-genres"><?= e((string) $item['genres']) ?></p>
          <?php endif; ?>
          <div class="watchlist-actions">
            <?php if ($item['status'] === 'pending'): ?>
              <form method="post" action="watchlist.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="status">
                <input type="hidden" name="status" value="watched">
                <input type="hidden" name="title_id" value="<?= (int) $item['id'] ?>">
                <input type="hidden" name="tab" value="<?= e($tab) ?>">
                <button type="submit" class="btn btn-soft">Mark watched</button>
              </form>
            <?php elseif ($item['status'] === 'watched'): ?>
              <button type="button" class="btn btn-soft" disabled>Watched</button>
            <?php else: ?>
              <button type="button" class="btn btn-soft" disabled>Reminder set</button>
            <?php endif; ?>

            <form
              method="post"
              action="watchlist.php"
              data-confirm="<?= e($confirmRemove) ?>"
            >
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="title_id" value="<?= (int) $item['id'] ?>">
              <input type="hidden" name="tab" value="<?= e($tab) ?>">
              <button type="submit" class="icon-danger" title="<?= e($removeAction) ?>" aria-label="<?= e($removeAction . ' for ' . (string) $item['name']) ?>">
                <?= nav_icon('trash') ?>
              </button>
            </form>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
