<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

redirect(current_user() ? 'home.php' : 'login.php');
