<?php

namespace App\Livewire\Admin\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/** A searched list, one page at a time. The browser only steps back and forth. */
trait PagesResults
{
    #[FlatInput]
    public string $search = '';

    #[Locked]
    public int $page = 1;

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function nextPage(): void
    {
        // pageOf() brings a page past the end back to the last one.
        $this->page++;
    }

    protected function needle(): string
    {
        return trim(mb_substr($this->search, 0, 100));
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<covariant TModel>  $query
     * @return array{rows: Collection<int, TModel>, pager: array{page: int, pages: int, found: int}}
     */
    protected function pageOf(Builder $query, int $perPage = 20): array
    {
        $found = (clone $query)->toBase()->getCountForPagination();
        $pages = max(1, (int) ceil($found / $perPage));
        $this->page = min(max(1, $this->page), $pages);

        return [
            'rows' => $query->forPage($this->page, $perPage)->get(),
            'pager' => ['page' => $this->page, 'pages' => $pages, 'found' => $found],
        ];
    }
}
