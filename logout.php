<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$_SESSION = [];
session_regenerate_id(true);

set_flash('success', 'You have been signed out.');
redirect('login.php');
