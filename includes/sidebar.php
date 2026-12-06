<?php
declare(strict_types=1);

function renderSidebar(array $links): void
{
    echo '<aside class="sidebar"><nav aria-label="Section navigation"><ul>';
    foreach ($links as $label => $url) {
        echo '<li><a href="' . htmlspecialchars((string) $url, ENT_QUOTES, 'UTF-8') . '">' .
            htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') . '</a></li>';
    }
    echo '</ul></nav></aside>';
}
