<?php
declare(strict_types=1);

function paginationPages(int $totalRows, int $pageSize): int
{
    if ($pageSize < 1) {
        throw new InvalidArgumentException('Page size must be greater than zero.');
    }

    return (int) ceil(max(0, $totalRows) / $pageSize);
}
