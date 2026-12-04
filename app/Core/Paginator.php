<?php

namespace App\Core;

/** One page of results. Iterate it like an array; print links with $paginator->links(). */
class Paginator implements \IteratorAggregate, \Countable
{
    public function __construct(
        public array $items,
        public int $total,
        public int $perPage,
        public int $currentPage,
        public string $pageName = 'page',
    ) {}

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function total(): int
    {
        return $this->total;
    }

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->total / max(1, $this->perPage)));
    }

    public function hasPages(): bool
    {
        return $this->lastPage() > 1;
    }

    public function onFirstPage(): bool
    {
        return $this->currentPage <= 1;
    }

    public function hasMorePages(): bool
    {
        return $this->currentPage < $this->lastPage();
    }

    public function firstItem(): int
    {
        return $this->total ? ($this->currentPage - 1) * $this->perPage + 1 : 0;
    }

    public function lastItem(): int
    {
        return $this->total ? $this->firstItem() + count($this->items) - 1 : 0;
    }

    /** URL of a page, keeping the current filters. */
    public function url(int $page): string
    {
        $query = request()->query;
        $query[$this->pageName] = $page;
        if ($page <= 1) {
            unset($query[$this->pageName]);
        }

        return url(request()->path).($query ? '?'.http_build_query($query) : '');
    }

    public function previousPageUrl(): ?string
    {
        return $this->onFirstPage() ? null : $this->url($this->currentPage - 1);
    }

    public function nextPageUrl(): ?string
    {
        return $this->hasMorePages() ? $this->url($this->currentPage + 1) : null;
    }

    /** Page numbers to show, with "…" gaps: [1, 2, '...', 7, 8, 9, '...', 20]. */
    public function elements(): array
    {
        $last = $this->lastPage();
        if ($last <= 9) {
            return range(1, $last);
        }
        $window = range(max(1, $this->currentPage - 2), min($last, $this->currentPage + 2));
        $pages = array_unique(array_merge([1, 2], $window, [$last - 1, $last]));
        sort($pages);
        $out = [];
        $prev = 0;
        foreach ($pages as $p) {
            if ($p - $prev > 1) {
                $out[] = '...';
            }
            $out[] = $p;
            $prev = $p;
        }

        return $out;
    }

    public function links(): string
    {
        return View::make('components/pagination', ['paginator' => $this]);
    }
}
