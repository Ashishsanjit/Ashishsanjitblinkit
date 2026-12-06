<?php
declare(strict_types=1);

function renderAlert(string $message, string $type = 'info'): void
{
    $allowedTypes = ['info', 'success', 'warning', 'error'];
    if (!in_array($type, $allowedTypes, true)) {
        throw new InvalidArgumentException('Unsupported alert type.');
    }

    echo '<div class="alert alert-' . $type . '" role="status">' .
        htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div>';
}
