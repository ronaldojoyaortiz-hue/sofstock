<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DataTableResponse
{
    /**
     * Build the standard DataTables server-side response without loading the
     * complete result set into PHP memory.
     *
     * @param array<int, string> $searchColumns
     * @param array<int, string|Closure> $orderColumns
     */
    public static function make(
        Builder $query,
        Request $request,
        array $searchColumns,
        array $orderColumns,
        Closure $serialize,
        ?Closure $customSearch = null
    ): JsonResponse {
        $draw = max(0, (int) $request->input('draw', 0));
        $total = (clone $query)->count();

        $term = trim((string) $request->input('search.value', ''));
        if ($term !== '' && $customSearch !== null) {
            $customSearch($query, $term);
        } elseif ($term !== '' && $searchColumns !== []) {
            $query->where(function (Builder $search) use ($searchColumns, $term): void {
                foreach ($searchColumns as $index => $column) {
                    $method = $index === 0 ? 'where' : 'orWhere';
                    $search->{$method}($column, 'like', '%'.$term.'%');
                }
            });
        }

        $filtered = $term === '' ? $total : (clone $query)->count();

        $orderIndex = (int) $request->input('order.0.column', -1);
        $orderColumn = $orderColumns[$orderIndex] ?? null;
        $direction = strtolower((string) $request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        if ($orderColumn instanceof Closure) {
            $query->reorder();
            $orderColumn($query, $direction);
        } elseif ($orderColumn !== null) {
            $query->reorder()->orderBy($orderColumn, $direction);
        }

        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        $length = $length < 1 ? 10 : min($length, 100);

        $rows = $query->offset($start)->limit($length)->get();

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $rows->map($serialize)->values(),
        ]);
    }
}
