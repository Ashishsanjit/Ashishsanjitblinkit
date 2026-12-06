<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/functions.php';

function renderPage(string $title, string $description = ''): void
{
    $pageTitle = $title;
    $pageDescription = $description;
    require __DIR__ . '/header.php';
    ?>
    <main class="page-content">
        <h1><?= escapeHtml($pageTitle) ?></h1>
        <?php if ($pageDescription !== ''): ?>
            <p><?= escapeHtml($pageDescription) ?></p>
        <?php endif; ?>
        <p class="scaffold-notice">This page is scaffolded; its feature is not implemented yet.</p>
    </main>
    <?php
    require __DIR__ . '/footer.php';
}
