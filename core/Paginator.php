<?php

namespace Core;

use IteratorAggregate;
use ArrayIterator;
use Countable;
use Traversable;

class Paginator implements IteratorAggregate, Countable
{
    public function __construct(
        private array $items,
        private int $total,
        private int $perPage,
        private int $currentPage,
        private array $query = []
    ) {
        $this->perPage = max(1, $this->perPage);
        $this->currentPage = max(1, $this->currentPage);
    }

    public function items(): array { return $this->items; }
    public function total(): int { return $this->total; }
    public function perPage(): int { return $this->perPage; }
    public function currentPage(): int { return $this->currentPage; }
    public function lastPage(): int { return max(1, (int) ceil($this->total / $this->perPage)); }
    public function count(): int { return count($this->items); }
    public function isEmpty(): bool { return empty($this->items); }
    public function hasPages(): bool { return $this->lastPage() > 1; }
    public function onFirstPage(): bool { return $this->currentPage <= 1; }
    public function hasMorePages(): bool { return $this->currentPage < $this->lastPage(); }

    public function firstItem(): ?int
    {
        return !empty($this->items) ? (($this->currentPage - 1) * $this->perPage) + 1 : null;
    }

    public function lastItem(): ?int
    {
        return !empty($this->items) ? $this->firstItem() + count($this->items) - 1 : null;
    }

    public function url(int $page): string
    {
        $query = $this->query;
        $query['page'] = max(1, $page);
        $path = Request::capture()->path();
        return url($path) . '?' . http_build_query($query);
    }

    public function previousPageUrl(): ?string
    {
        return $this->currentPage > 1 ? $this->url($this->currentPage - 1) : null;
    }

    public function nextPageUrl(): ?string
    {
        return $this->hasMorePages() ? $this->url($this->currentPage + 1) : null;
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }

    public function links(): string
    {
        if (!$this->hasPages()) {
            return '';
        }

        $first = $this->firstItem() ?? 0;
        $last = $this->lastItem() ?? 0;
        $total = $this->total;
        $current = $this->currentPage;
        $lastPage = $this->lastPage();

        $html = '<nav role="navigation" aria-label="Pagination Navigation" class="flex items-center justify-between">';
        // Mobile
        $html .= '<div class="flex justify-between flex-1 sm:hidden">';
        if ($this->onFirstPage()) {
            $html .= '<span class="relative inline-flex items-center px-4 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 cursor-default leading-5 rounded-md">&laquo; Sebelumnya</span>';
        } else {
            $html .= '<a href="' . e($this->previousPageUrl()) . '" class="relative inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 leading-5 rounded-md hover:text-gray-500">&laquo; Sebelumnya</a>';
        }
        if ($this->hasMorePages()) {
            $html .= '<a href="' . e($this->nextPageUrl()) . '" class="relative inline-flex items-center px-4 py-2 ml-3 text-sm font-medium text-gray-700 bg-white border border-gray-300 leading-5 rounded-md hover:text-gray-500">Berikutnya &raquo;</a>';
        } else {
            $html .= '<span class="relative inline-flex items-center px-4 py-2 ml-3 text-sm font-medium text-gray-500 bg-white border border-gray-300 cursor-default leading-5 rounded-md">Berikutnya &raquo;</span>';
        }
        $html .= '</div>';

        // Desktop
        $html .= '<div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">';
        $html .= '<div><p class="text-xs text-gray-600 leading-5">Menampilkan <span class="font-semibold">' . $first . '</span> sampai <span class="font-semibold">' . $last . '</span> dari <span class="font-semibold">' . $total . '</span> hasil</p></div>';
        $html .= '<div><span class="relative z-0 inline-flex shadow-sm rounded-md">';

        if ($this->onFirstPage()) {
            $html .= '<span class="relative inline-flex items-center px-2.5 py-1.5 text-xs font-medium text-gray-400 bg-white border border-gray-300 cursor-default rounded-l-md">&lsaquo;</span>';
        } else {
            $html .= '<a href="' . e($this->previousPageUrl()) . '" class="relative inline-flex items-center px-2.5 py-1.5 text-xs font-medium text-gray-600 bg-white border border-gray-300 rounded-l-md hover:bg-gray-50">&lsaquo;</a>';
        }

        $start = max(1, $current - 2);
        $end = min($lastPage, $current + 2);
        for ($p = $start; $p <= $end; $p++) {
            if ($p === $current) {
                $html .= '<span class="relative inline-flex items-center px-3 py-1.5 -ml-px text-xs font-bold text-white bg-[#005BB5] border border-[#005BB5] cursor-default">' . $p . '</span>';
            } else {
                $html .= '<a href="' . e($this->url($p)) . '" class="relative inline-flex items-center px-3 py-1.5 -ml-px text-xs font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50">' . $p . '</a>';
            }
        }

        if ($this->hasMorePages()) {
            $html .= '<a href="' . e($this->nextPageUrl()) . '" class="relative inline-flex items-center px-2.5 py-1.5 -ml-px text-xs font-medium text-gray-600 bg-white border border-gray-300 rounded-r-md hover:bg-gray-50">&rsaquo;</a>';
        } else {
            $html .= '<span class="relative inline-flex items-center px-2.5 py-1.5 -ml-px text-xs font-medium text-gray-400 bg-white border border-gray-300 cursor-default rounded-r-md">&rsaquo;</span>';
        }

        $html .= '</span></div></div></nav>';
        return $html;
    }
}
