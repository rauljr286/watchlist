<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = '/' . ltrim(str_replace('\\', '/', rawurldecode($path)), '/');
$pathLower = strtolower($path);

$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$isTunneled = strpos($host, 'ngrok') !== false
    || !empty($_SERVER['HTTP_X_FORWARDED_FOR'])
    || !empty($_SERVER['HTTP_X_FORWARDED_PROTO'])
    || !empty($_SERVER['HTTP_X_FORWARDED_HOST']);

function deny_public_file(): bool
{
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not found';
    return true;
}

if ($pathLower === '/router.php') {
    return deny_public_file();
}

if ($isTunneled) {
    $blocked = [
        '/seed.php',
        '/readme.md',
        '/database.sql',
        '/serve-public.ps1',
        '/stop-public.ps1',
        '/.htaccess',
        '/composer.json',
        '/composer.lock',
    ];

    if (in_array($pathLower, $blocked, true)) {
        return deny_public_file();
    }

    if (preg_match('#^/(config|includes)/#i', $path)) {
        return deny_public_file();
    }

    if (preg_match('#(^|/)\.#', $path)) {
        return deny_public_file();
    }

    if (preg_match('/\.(md|sql|ps1|log|yml|yaml|ini|env|bak|txt|zip)$/i', $path)) {
        return deny_public_file();
    }
}

return false;
