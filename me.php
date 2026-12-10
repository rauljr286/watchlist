<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
$user = require_login();

$stats     = watchlist_stats((int) $user['id']);
$shareUrl  = app_base_url();
$memberOn  = date('F Y', strtotime((string) $user['created_at']));

$pageTitle = 'Me';
$activeNav = 'me';
require __DIR__ . '/includes/header.php';
?>

<div class="me-head">
  <p class="eyebrow">Profile</p>
  <h1 class="page-title">Your watch life.</h1>
  <p class="page-sub">A quick look at everything you have saved.</p>
</div>

<div class="profile-card">
  <span class="profile-avatar"><?= e(user_initials((string) $user['name'])) ?></span>
  <div class="profile-info">
    <h2><?= e((string) $user['name']) ?></h2>
    <p class="profile-email"><?= e((string) $user['email']) ?></p>
    <p class="profile-since">Member since <?= e($memberOn) ?></p>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <p class="stat-value"><?= (int) $stats['all'] ?></p>
    <p class="stat-label">In your list</p>
  </div>
  <div class="stat-card">
    <p class="stat-value"><?= (int) $stats['pending'] ?></p>
    <p class="stat-label">Pending</p>
  </div>
  <div class="stat-card">
    <p class="stat-value"><?= (int) $stats['watched'] ?></p>
    <p class="stat-label">Watched</p>
  </div>
</div>

<div class="action-list">
  <button type="button" class="action-row" data-open="shareSheet">
    <span class="action-icon"><?= nav_icon('share') ?></span>
    <span class="action-text">
      Share App
      <span>Invite a friend to start a list</span>
    </span>
    <span class="action-chevron"><?= nav_icon('arrow') ?></span>
  </button>

  <a class="action-row" href="about.php">
    <span class="action-icon"><?= nav_icon('info') ?></span>
    <span class="action-text">
      About Us
      <span>What Watch List is all about</span>
    </span>
    <span class="action-chevron"><?= nav_icon('arrow') ?></span>
  </a>

  <a class="action-row" href="logout.php">
    <span class="action-icon"><?= nav_icon('logout') ?></span>
    <span class="action-text">
      Logout
      <span>Sign out of this device</span>
    </span>
    <span class="action-chevron"><?= nav_icon('arrow') ?></span>
  </a>

  <button type="button" class="action-row danger" data-open="deactivateModal">
    <span class="action-icon"><?= nav_icon('trash') ?></span>
    <span class="action-text">
      Deactivate Account
      <span>Delete your account and saved titles</span>
    </span>
    <span class="action-chevron"><?= nav_icon('arrow') ?></span>
  </button>
</div>

<div class="overlay center" id="shareSheet" data-share-url="<?= e($shareUrl) ?>" hidden>
  <div class="sheet" role="dialog" aria-modal="true" aria-labelledby="shareTitle">
    <div class="sheet-handle"></div>
    <div class="sheet-head">
      <div>
        <h2 id="shareTitle">Share App</h2>
        <p>Send Watch List 2.0 to someone with good taste.</p>
      </div>
      <button type="button" class="sheet-close" data-close aria-label="Close">&times;</button>
    </div>
    <div class="share-grid">
      <button type="button" class="share-option" data-share="facebook">
        <span class="share-badge share-facebook">f</span>
        <span><strong>Facebook</strong><small>Share to your feed</small></span>
      </button>
      <button type="button" class="share-option" data-share="messenger">
        <span class="share-badge share-messenger">M</span>
        <span><strong>Messenger</strong><small>Copy and send a chat</small></span>
      </button>
      <button type="button" class="share-option" data-share="instagram">
        <span class="share-badge share-instagram">I</span>
        <span><strong>Instagram</strong><small>Copy and share in a story</small></span>
      </button>
      <button type="button" class="share-option" data-share="whatsapp">
        <span class="share-badge share-whatsapp">W</span>
        <span><strong>WhatsApp</strong><small>Send a quick message</small></span>
      </button>
    </div>
  </div>
</div>

<div class="overlay center" id="deactivateModal" hidden>
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="deactivateTitle">
    <span class="modal-icon"><?= nav_icon('trash') ?></span>
    <h2 id="deactivateTitle">Deactivate account?</h2>
    <p>
      This permanently deletes your account and every title saved to it.
      Type <strong>DEACTIVATE</strong> below to confirm.
    </p>
    <form method="post" action="deactivate.php">
      <?= csrf_field() ?>
      <div class="field" style="margin-top: 16px;">
        <label for="deactivateConfirm">Type DEACTIVATE</label>
        <input type="text" id="deactivateConfirm" name="confirm" autocomplete="off" spellcheck="false" placeholder="DEACTIVATE">
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-ghost" data-close>Keep my account</button>
        <button type="submit" class="btn btn-danger" id="deactivateSubmit" disabled>Deactivate</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
