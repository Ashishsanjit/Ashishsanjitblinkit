<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

function requireAuth(): void
{
    if (!isset($_SESSION['user_id'])) {
        redirectTo('/login.php');
    }
}
