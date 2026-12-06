<?php
declare(strict_types=1);

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/functions.php';
$_SESSION = [];
session_destroy();
header('Location: ' . appUrl('/index.php'), true, 302);
exit;
