<?php
declare(strict_types=1);

namespace App\Core;

/** Calcule la pagination (nombre de pages, décalage SQL OFFSET) de façon sûre. */
final class Paginator
{
    public readonly int $page;
    public readonly int $totalPages;

    public function __construct(public readonly int $total, public readonly int $perPage, int $requestedPage)
    {
        $this->totalPages = max(1, (int) ceil($total / max(1, $perPage)));
        $this->page = min(max(1, $requestedPage), $this->totalPages);
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }
}
