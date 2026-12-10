<?php
declare(strict_types=1);

$forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
$isHttps = $forwardedProto === 'https'
    || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['SERVER_PORT'] ?? '') === '443');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $isHttps,
    ]);
    session_start();
}

require_once __DIR__ . '/../config/db.php';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(?string $token): bool
{
    return is_string($token)
        && $token !== ''
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function current_user(): ?array
{
    global $pdo;
    static $loaded = false;
    static $user = null;

    if ($loaded) {
        return $user;
    }
    $loaded = true;

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id, name, email, created_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $found = $stmt->fetch();

    if (!$found) {
        unset($_SESSION['user_id']);
        return null;
    }

    $user = $found;
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('login.php');
    }
    return $user;
}

function require_guest(): void
{
    if (current_user()) {
        redirect('home.php');
    }
}

function watchlist_stats(int $userId): array
{
    global $pdo;

    $stats = ['all' => 0, 'pending' => 0, 'watched' => 0, 'reminded' => 0];
    $stmt = $pdo->prepare('SELECT status, COUNT(*) AS total FROM watchlist WHERE user_id = ? GROUP BY status');
    $stmt->execute([$userId]);

    foreach ($stmt->fetchAll() as $row) {
        $status = $row['status'];
        $count = (int) $row['total'];
        if (isset($stats[$status])) {
            $stats[$status] = $count;
        }
        if ($status !== 'reminded') {
            $stats['all'] += $count;
        }
    }

    return $stats;
}

function saved_title_ids(int $userId): array
{
    global $pdo;

    $stmt = $pdo->prepare("SELECT title_id FROM watchlist WHERE user_id = ? AND status IN ('pending', 'watched')");
    $stmt->execute([$userId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function reminded_title_ids(int $userId): array
{
    global $pdo;

    $stmt = $pdo->prepare("SELECT title_id FROM watchlist WHERE user_id = ? AND status = 'reminded'");
    $stmt->execute([$userId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function poster_initials(string $name): string
{
    $skip  = ['the', 'a', 'an', 'of', 'and', 'part', 'at', 'to', '&'];
    $words = preg_split('/[^A-Za-z0-9]+/', $name, -1, PREG_SPLIT_NO_EMPTY);

    if (!$words) {
        return strtoupper(substr($name, 0, 1));
    }

    $letters = '';
    $firstWord = null;
    foreach ($words as $word) {
        if (in_array(strtolower($word), $skip, true)) {
            continue;
        }
        $firstWord = $word;
        $letters .= strtoupper($word[0]);
        if (strlen($letters) >= 2) {
            break;
        }
    }

    if ($letters === '') {
        $firstWord = $words[0];
        $letters = strtoupper($firstWord[0]);
    }

    if (strlen($letters) === 1 && $firstWord !== null && strlen($firstWord) > 1) {
        $letters .= strtoupper($firstWord[1]);
    }

    return $letters;
}

function poster_colors(int $id): array
{
    $palettes = [
        ['#2B3A67', '#576CA8'],
        ['#7A3B2E', '#C56B4A'],
        ['#233329', '#4F7942'],
        ['#3F2B5C', '#7A5BA8'],
        ['#5C2B2B', '#A85656'],
        ['#1F4E5F', '#3E8EA6'],
        ['#6B4A1F', '#B58A3B'],
        ['#2E2340', '#5A4878'],
        ['#4A2B36', '#8C4A5F'],
        ['#243A2E', '#486B55'],
        ['#3B2F1B', '#7A6636'],
        ['#2A2A2A', '#5A5A5A'],
    ];
    $index = $id % count($palettes);
    return $palettes[$index];
}

function user_initials(string $name): string
{
    $words = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    if (!$words) {
        return 'U';
    }
    $letters = strtoupper($words[0][0]);
    if (count($words) > 1) {
        $letters .= strtoupper($words[count($words) - 1][0]);
    }
    return $letters;
}

function type_label(string $type): string
{
    return $type === 'series' ? 'Series' : 'Movie';
}

function format_rating($rating): string
{
    return number_format((float) $rating, 1);
}

function format_release_date(?string $date): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $timestamp = strtotime($date);
    return $timestamp ? date('M j, Y', $timestamp) : '';
}

function app_base_url(): string
{
    $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $https = $forwardedProto === 'https'
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/watchlist/index.php'));

    if ($dir === '/' || $dir === '.') {
        $dir = '';
    }

    return ($https ? 'https' : 'http') . '://' . $host . rtrim($dir, '/') . '/';
}

function fetch_genre_names(int $titleId): string
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT GROUP_CONCAT(g.name ORDER BY g.name SEPARATOR ", ") AS names
         FROM title_genres tg JOIN genres g ON g.id = tg.genre_id
         WHERE tg.title_id = ?'
    );
    $stmt->execute([$titleId]);
    return (string) ($stmt->fetchColumn() ?: '');
}

function fetch_titles(array $options = []): array
{
    global $pdo;

    $where  = [];
    $params = [];

    if (!empty($options['upcoming'])) {
        $where[] = 't.release_date IS NOT NULL AND t.release_date > CURDATE()';
    } else {
        $where[] = '(t.release_date IS NULL OR t.release_date <= CURDATE())';
    }

    if (!empty($options['type'])) {
        $where[]  = 't.type = ?';
        $params[] = $options['type'];
    }
    if (!empty($options['trending'])) {
        $where[] = 't.is_trending = 1';
    }
    if (!empty($options['genre_id'])) {
        $where[]  = 'EXISTS (SELECT 1 FROM title_genres tgx WHERE tgx.title_id = t.id AND tgx.genre_id = ?)';
        $params[] = (int) $options['genre_id'];
    }
    if (!empty($options['search'])) {
        $term     = strtr((string) $options['search'], ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
        $where[]  = 't.name LIKE ?';
        $params[] = '%' . $term . '%';
    }
    if (!empty($options['exclude_ids'])) {
        $ids = array_map('intval', (array) $options['exclude_ids']);
        if ($ids) {
            $where[] = 't.id NOT IN (' . implode(',', $ids) . ')';
        }
    }

    $sql = 'SELECT t.id, t.name, t.type, t.year, t.release_date, t.rating, t.description, t.is_trending,
                   GROUP_CONCAT(DISTINCT g.name ORDER BY g.name SEPARATOR ", ") AS genres
            FROM titles t
            LEFT JOIN title_genres tg ON tg.title_id = t.id
            LEFT JOIN genres g ON g.id = tg.genre_id';

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' GROUP BY t.id';

    $order = $options['order'] ?? 'rating';
    if ($order === 'year') {
        $sql .= ' ORDER BY t.year DESC, t.rating DESC';
    } elseif ($order === 'added') {
        $sql .= ' ORDER BY t.id DESC';
    } elseif ($order === 'release') {
        $sql .= ' ORDER BY t.release_date ASC, t.rating DESC';
    } else {
        $sql .= ' ORDER BY t.rating DESC, t.year DESC';
    }

    if (!empty($options['limit'])) {
        $sql .= ' LIMIT ' . (int) $options['limit'];
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_genres(): array
{
    global $pdo;
    return $pdo->query('SELECT id, name, tagline FROM genres ORDER BY id ASC')->fetchAll();
}

function get_genre(int $genreId): ?array
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, name, tagline FROM genres WHERE id = ? LIMIT 1');
    $stmt->execute([$genreId]);
    $genre = $stmt->fetch();
    return $genre ?: null;
}

function count_titles(): int
{
    global $pdo;
    return (int) $pdo->query('SELECT COUNT(*) FROM titles WHERE release_date IS NULL OR release_date <= CURDATE()')->fetchColumn();
}

function search_payload(string $query, array $savedIds): array
{
    $query = trim($query);
    if (strlen($query) > 100) {
        $query = substr($query, 0, 100);
    }

    $totalTitles = count_titles();

    if ($query === '') {
        return [
            'q'          => '',
            'count'      => 0,
            'html'       => '',
            'countHtml'  => 'Search across <strong>' . $totalTitles . '</strong> titles.',
            'emptyTitle' => 'Search for a story',
            'emptyText'  => 'Type a title above and results appear as you type.',
            'results'    => [],
        ];
    }

    $results = fetch_titles(['search' => $query, 'order' => 'rating', 'limit' => 50]);
    $count   = count($results);
    $html    = '';
    foreach ($results as $title) {
        $html .= grid_card_markup($title, $savedIds);
    }

    $safeQuery = e($query);

    if ($count > 0) {
        $countHtml  = '<strong>' . $count . '</strong> result' . ($count === 1 ? '' : 's');
        $countHtml .= ' for &ldquo;' . $safeQuery . '&rdquo;';
        $emptyTitle = '';
        $emptyText  = '';
    } else {
        $countHtml  = 'No results for &ldquo;' . $safeQuery . '&rdquo;.';
        $emptyTitle = 'No matches for this search';
        $emptyText  = 'Try a different title, or browse by genre.';
    }

    return [
        'q'          => $query,
        'count'      => $count,
        'html'       => $html,
        'countHtml'  => $countHtml,
        'emptyTitle' => $emptyTitle,
        'emptyText'  => $emptyText,
        'results'    => $results,
    ];
}

function fetch_watchlist(int $userId, ?string $status = null): array
{
    global $pdo;

    $sql = 'SELECT t.id, t.name, t.type, t.year, t.release_date, t.rating, t.description,
                   w.status, w.added_at,
                   GROUP_CONCAT(DISTINCT g.name ORDER BY g.name SEPARATOR ", ") AS genres
            FROM watchlist w
            JOIN titles t ON t.id = w.title_id
            LEFT JOIN title_genres tg ON tg.title_id = t.id
            LEFT JOIN genres g ON g.id = tg.genre_id
            WHERE w.user_id = ?';

    $params = [$userId];
    if ($status === null) {
        $sql .= " AND w.status IN ('pending', 'watched')";
    } else {
        $sql .= ' AND w.status = ?';
        $params[] = $status;
    }

    $sql .= ' GROUP BY w.id, t.id, w.status, w.added_at
              ORDER BY w.added_at DESC, w.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function poster_image_url(int $titleId): ?string
{
    $directory = dirname(__DIR__) . '/assets/posters/';
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $extension) {
        $filename = $titleId . '.' . $extension;
        if (is_file($directory . $filename)) {
            return 'assets/posters/' . $filename;
        }
    }
    return null;
}

function poster_markup(array $title, bool $withBadge = false): string
{
    [$from, $to] = poster_colors((int) $title['id']);
    $initials    = poster_initials((string) $title['name']);
    $image       = poster_image_url((int) $title['id']);

    $html  = '<div class="poster' . ($image ? ' has-image' : '') . '" style="--poster-a:' . e($from) . ';--poster-b:' . e($to) . '">';
    if ($image) {
        $html .= '<img class="poster-img" src="' . e($image) . '" alt="' . e((string) $title['name']) . ' poster" loading="lazy" decoding="async">';
    } else {
        $html .= '<span class="poster-glow" aria-hidden="true"></span>';
        $html .= '<span class="poster-initials" aria-hidden="true">' . e($initials) . '</span>';
    }
    if ($withBadge) {
        $html .= '<span class="rating-badge"><span aria-hidden="true">&#9733;</span> ' . e(format_rating($title['rating'])) . '</span>';
    }
    $html .= '</div>';

    return $html;
}

function add_button_markup(array $title, bool $saved, string $variant = 'wide'): string
{
    $classes = 'add-toggle add-' . $variant . ($saved ? ' is-saved' : '');
    $label   = $saved ? 'Added to list' : 'Add to list';
    $text    = $saved ? 'Added' : 'Add to List';

    $plus  = '<svg class="icon-plus" viewBox="0 0 20 20" aria-hidden="true"><path d="M10 4v12M4 10h12"/></svg>';
    $check = '<svg class="icon-check" viewBox="0 0 20 20" aria-hidden="true"><path d="M4 10.5l4 4L16 6"/></svg>';

    $html  = '<button type="button" class="' . $classes . '" data-add data-title-id="' . (int) $title['id'] . '"';
    $html .= ' data-title-name="' . e((string) $title['name']) . '" data-saved="' . ($saved ? '1' : '0') . '"';
    $html .= ' aria-label="' . e($label) . '" aria-pressed="' . ($saved ? 'true' : 'false') . '">';
    $html .= '<span class="add-icon">' . $plus . $check . '</span>';
    if ($variant === 'wide') {
        $html .= '<span class="add-text" data-add-text>' . e($text) . '</span>';
    }
    $html .= '</button>';

    return $html;
}

function remind_button_markup(array $title, bool $reminded): string
{
    $classes = 'remind-toggle add-toggle add-wide' . ($reminded ? ' is-saved' : '');
    $label   = $reminded ? 'Reminder set' : 'Remind me';
    $text    = $reminded ? 'Reminder Set' : 'Remind Me';

    $bell  = '<svg class="icon-bell" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>';
    $check = '<svg class="icon-check" viewBox="0 0 20 20" aria-hidden="true"><path d="M4 10.5l4 4L16 6"/></svg>';

    $html  = '<button type="button" class="' . $classes . '" data-remind data-title-id="' . (int) $title['id'] . '"';
    $html .= ' data-title-name="' . e((string) $title['name']) . '" data-reminded="' . ($reminded ? '1' : '0') . '"';
    $html .= ' aria-label="' . e($label) . '" aria-pressed="' . ($reminded ? 'true' : 'false') . '">';
    $html .= '<span class="remind-icon">' . $bell . $check . '</span>';
    $html .= '<span class="add-text" data-remind-text>' . e($text) . '</span>';
    $html .= '</button>';

    return $html;
}

function coming_soon_card_markup(array $title, array $remindedIds): string
{
    $reminded = in_array((int) $title['id'], $remindedIds, true);
    $genres   = trim((string) ($title['genres'] ?? ''));
    $release  = format_release_date($title['release_date'] ?? null);

    $html  = '<article class="grid-card upcoming-card" data-title-card="' . (int) $title['id'] . '">';
    $html .= '<div class="grid-poster">';
    $html .= poster_markup($title);
    $html .= '<span class="release-badge">Coming Soon</span>';
    $html .= '</div>';
    $html .= '<div class="grid-card-body">';
    $html .= '<h3 class="card-title">' . e((string) $title['name']) . '</h3>';
    $html .= '<p class="card-meta"><span class="coming-date">' . e($release) . '</span>';
    $html .= ' &middot; ' . e(type_label((string) $title['type'])) . '</p>';
    if ($genres !== '') {
        $html .= '<p class="card-genres">' . e($genres) . '</p>';
    }
    $html .= remind_button_markup($title, $reminded);
    $html .= '</div></article>';

    return $html;
}

function carousel_card_markup(array $title, array $savedIds): string
{
    $saved = in_array((int) $title['id'], $savedIds, true);

    $html  = '<article class="carousel-card">';
    $html .= poster_markup($title, true);
    $html .= '<div class="carousel-card-body">';
    $html .= '<p class="eyebrow">' . e(type_label((string) $title['type'])) . ' &middot; ' . e((string) $title['year']) . '</p>';
    $html .= '<h3 class="card-title">' . e((string) $title['name']) . '</h3>';
    $html .= '<p class="card-desc">' . e((string) $title['description']) . '</p>';
    $html .= add_button_markup($title, $saved, 'wide');
    $html .= '</div></article>';

    return $html;
}

function grid_card_markup(array $title, array $savedIds): string
{
    $saved  = in_array((int) $title['id'], $savedIds, true);
    $genres = trim((string) ($title['genres'] ?? ''));

    $html  = '<article class="grid-card" data-title-card="' . (int) $title['id'] . '">';
    $html .= '<div class="grid-poster">';
    $html .= poster_markup($title);
    $html .= '</div>';
    $html .= '<div class="grid-card-body">';
    $html .= '<h3 class="card-title">' . e((string) $title['name']) . '</h3>';
    $html .= '<p class="card-meta">' . e((string) $title['year']) . ' &middot; ' . e(type_label((string) $title['type']));
    $html .= ' &middot; <span class="meta-rating"><span aria-hidden="true">&#9733;</span> ' . e(format_rating($title['rating'])) . '</span></p>';
    if ($genres !== '') {
        $html .= '<p class="card-genres">' . e($genres) . '</p>';
    }
    $html .= add_button_markup($title, $saved, 'wide');
    $html .= '</div></article>';

    return $html;
}

function genre_palette(string $name): string
{
    $map = [
        'Action'    => 'genre-action',
        'Comedy'    => 'genre-comedy',
        'Horror'    => 'genre-horror',
        'Sci-Fi'    => 'genre-scifi',
        'Drama'     => 'genre-drama',
        'Thriller'  => 'genre-thriller',
        'Romance'   => 'genre-romance',
        'Adventure' => 'genre-adventure',
        'Animation' => 'genre-animation',
        'Crime'     => 'genre-crime',
        'Mystery'   => 'genre-mystery',
        'Fantasy'   => 'genre-fantasy',
    ];
    return $map[$name] ?? 'genre-action';
}

function genre_icon(string $name): string
{
    $icons = [
        'Action'    => '<path d="M13 2.5 4.5 13.5H11l-1 8 8.5-11H12l1-8Z"/>',
        'Comedy'    => '<circle cx="12" cy="12" r="8.5"/><path d="M8.4 14.2a4.2 4.2 0 0 0 7.2 0"/><path d="M9 9.6h.01"/><path d="M15 9.6h.01"/>',
        'Horror'    => '<path d="M6 20.5V11a6 6 0 0 1 12 0v9.5l-2.2-1.6-1.8 1.6-2-1.6-2 1.6-1.8-1.6L6 20.5Z"/><path d="M9.6 10.4h.01"/><path d="M14.4 10.4h.01"/>',
        'Sci-Fi'    => '<path d="M12 3c2.8 1.8 4 4.7 4 8l-2.5 2.5h-3L8 11c0-3.3 1.2-6.2 4-8Z"/><circle cx="12" cy="8.4" r="1.4"/><path d="M8.4 12.7 6 15l.9 2 2-1"/><path d="M15.6 12.7 18 15l-.9 2-2-1"/><path d="M12 16.2V20"/>',
        'Drama'     => '<path d="M5.5 4.5h9A1.5 1.5 0 0 1 16 6c0 6-2.4 9.5-6 9.5S4 12 4 6a1.5 1.5 0 0 1 1.5-1.5Z"/><path d="M7.4 9.4h.01"/><path d="M11.6 9.4h.01"/><path d="M7.7 13.6a3.6 3.6 0 0 0 4.6 0"/>',
        'Thriller'  => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
        'Romance'   => '<path d="M12 20.5S3.5 15 3.5 8.9A4.4 4.4 0 0 1 12 6.6a4.4 4.4 0 0 1 8.5 2.3c0 6.1-8.5 11.6-8.5 11.6Z"/>',
        'Adventure' => '<circle cx="12" cy="12" r="8.5"/><path d="m15.5 8.5-2 5-5 2 2-5 5-2Z"/>',
        'Animation' => '<path d="M12 3.5a8.5 8.5 0 1 0 0 17c1.4 0 2-.9 2-1.9 0-.9-.5-1.3-.5-2.1 0-1 .8-1.7 1.8-1.7h1.3a3.9 3.9 0 0 0 3.9-3.9C20.4 6.7 16.6 3.5 12 3.5Z"/><circle cx="8" cy="9.6" r="1"/><circle cx="12" cy="7.6" r="1"/><circle cx="15.7" cy="9.8" r="1"/>',
        'Crime'     => '<circle cx="7" cy="14" r="3.6"/><circle cx="17" cy="14" r="3.6"/><path d="M9.8 11.4a4.2 4.2 0 0 1 4.4 0"/>',
        'Mystery'   => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 4.5 4.5"/><path d="M8.7 9a2 2 0 0 1 3.8 1c0 1.3-1.4 1.5-1.4 2.6"/><path d="M11 14.5h.01"/>',
        'Fantasy'   => '<path d="M12 3.5c.6 3.9 1.6 4.9 5.5 5.5-3.9.6-4.9 1.6-5.5 5.5-.6-3.9-1.6-4.9-5.5-5.5 3.9-.6 4.9-1.6 5.5-5.5Z"/><path d="M17.6 14.4c.3 1.7.8 2.2 2.4 2.4-1.6.2-2.1.7-2.4 2.4-.3-1.7-.8-2.2-2.4-2.4 1.6-.2 2.1-.7 2.4-2.4Z"/>',
    ];
    $path = $icons[$name] ?? $icons['Action'];

    return '<svg class="genre-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

function genre_placeholder_count(string $name): int
{
    $map = [
        'Action'    => 128,
        'Comedy'    => 96,
        'Horror'    => 84,
        'Sci-Fi'    => 112,
        'Drama'     => 140,
        'Thriller'  => 118,
        'Romance'   => 72,
        'Adventure' => 104,
        'Animation' => 88,
        'Crime'     => 90,
        'Mystery'   => 76,
        'Fantasy'   => 94,
    ];
    return $map[$name] ?? 0;
}

function nav_icon(string $name): string
{
    $icons = [
        'home'      => '<path d="M4 10.5 12 4l8 6.5V20a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1z"/>',
        'genres'    => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
        'watchlist' => '<path d="M6 3.5h12a1 1 0 0 1 1 1v16l-7-4.5-7 4.5v-16a1 1 0 0 1 1-1z"/>',
        'me'        => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>',
        'logout'    => '<path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4"/><path d="M9 8l-4 4 4 4"/><path d="M5 12h11"/>',
        'search'    => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
        'arrow'     => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
        'back'      => '<path d="M19 12H5"/><path d="m11 18-6-6 6-6"/>',
        'trash'     => '<path d="M4 7h16"/><path d="M9 7V4.5h6V7"/><path d="M6.5 7l1 13h9l1-13"/>',
        'check'     => '<path d="M4 12.5l5 5L20 6.5"/>',
        'share'     => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="m8.2 10.8 7.6-3.6M8.2 13.2l7.6 3.6"/>',
        'info'      => '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5"/><path d="M12 8h.01"/>',
        'spark'     => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M5.6 5.6l2.8 2.8M15.6 15.6l2.8 2.8M18.4 5.6l-2.8 2.8M8.4 15.6l-2.8 2.8"/>',
    ];
    $path = $icons[$name] ?? $icons['home'];

    return '<svg class="nav-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

function theme_boot_script(): string
{
    return <<<'HTML'
<script>
  (function () {
    try {
      var stored = localStorage.getItem('watchlist-theme');
      var theme = (stored === 'light' || stored === 'dark')
        ? stored
        : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
      document.documentElement.setAttribute('data-theme', theme);
    } catch (error) {}
  })();
</script>
HTML;
}

function theme_toggle(string $extraClass = ''): string
{
    $class = e(trim('theme-toggle ' . $extraClass));
    $moon = '<svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A8.5 8.5 0 1 1 11.2 3a6.5 6.5 0 0 0 9.8 9.8Z"/></svg>';
    $sun  = '<svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.2v2.4M12 19.4v2.4M2.2 12h2.4M19.4 12h2.4M4.9 4.9l1.7 1.7M17.4 17.4l1.7 1.7M4.9 19.1l1.7-1.7M17.4 6.6l1.7-1.7"/></svg>';

    return '<button type="button" class="' . $class . '" data-theme-toggle aria-label="Toggle dark mode" title="Toggle dark mode" aria-pressed="false">' . $moon . $sun . '</button>';
}
