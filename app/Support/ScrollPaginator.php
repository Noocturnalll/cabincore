<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

class ScrollPaginator
{
    public const MAX_ROWS = 25000;

    /**
     * Build a cumulative scroll-loaded paginator from an Eloquent or query builder.
     *
     * Always fetches rows 1..min(MAX_ROWS, batches * perPage) so vertical scrolling
     * accumulates previously loaded records without page tabs.
     *
     * @param  array<int, string>  $columns
     */
    public static function fromBuilder(
        EloquentBuilder|QueryBuilder $query,
        int $perPage = 25,
        array $columns = ['*'],
        string $pageName = 'page',
        int $maxRows = self::MAX_ROWS
    ): LengthAwarePaginator {
        $batches = max(1, (int) Paginator::resolveCurrentPage($pageName));
        $basePerPage = max(1, $perPage);
        $effectivePerPage = min($maxRows, $batches * $basePerPage);

        $total = $query instanceof EloquentBuilder
            ? $query->toBase()->getCountForPagination()
            : $query->getCountForPagination();

        if ($total > 0) {
            $results = $query->forPage(1, $effectivePerPage)->get($columns);
        } else {
            $results = $query instanceof EloquentBuilder
                ? $query->getModel()->newCollection()
                : collect();
        }

        return new LengthAwarePaginator(
            $results,
            $total,
            $effectivePerPage,
            1,
            [
                'path' => Paginator::resolveCurrentPath(),
                'pageName' => $pageName,
            ]
        );
    }

    /**
     * Build a cumulative scroll-loaded paginator from an in-memory collection.
     *
     * @param  Collection<int, mixed>  $items
     */
    public static function fromCollection(
        Collection $items,
        int $perPage = 25,
        string $pageName = 'page',
        ?int $batches = null,
        int $maxRows = self::MAX_ROWS
    ): LengthAwarePaginator {
        $resolvedBatches = max(1, $batches ?? (int) Paginator::resolveCurrentPage($pageName));
        $basePerPage = max(1, $perPage);
        $effectivePerPage = min($maxRows, $resolvedBatches * $basePerPage);

        return new LengthAwarePaginator(
            $items->take($effectivePerPage)->values(),
            $items->count(),
            $effectivePerPage,
            1,
            [
                'path' => Paginator::resolveCurrentPath(),
                'pageName' => $pageName,
            ]
        );
    }
}
