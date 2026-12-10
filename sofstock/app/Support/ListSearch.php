<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class ListSearch
{
    public static function apply(Builder $query, array $filters, array $fields, string $idColumn = 'id'): void
    {
        $term = trim((string) ($filters['buscar'] ?? ''));

        if ($term === '') {
            return;
        }

        $criterion = $filters['buscar_por'] ?? 'todos';

        // DataTables requires JSON from its Ajax endpoint. A non-numeric ID
        // cannot match, so return an empty result instead of a web redirect.
        if ($criterion === 'id' && ! ctype_digit($term)) {
            $query->whereRaw('1 = 0');

            return;
        }

        if ($criterion === 'id') {
            if (! ctype_digit($term)) {
                throw ValidationException::withMessages([
                    'buscar' => 'Escribe un número válido para buscar por ID.',
                ]);
            }

            $query->where($idColumn, (int) $term);

            return;
        }

        if ($criterion === 'todos') {
            $columns = array_values($fields);
        } elseif (isset($fields[$criterion])) {
            $columns = [$fields[$criterion]];
        } else {
            throw ValidationException::withMessages([
                'buscar_por' => 'Selecciona un criterio de búsqueda válido.',
            ]);
        }

        if ($columns === []) {
            throw ValidationException::withMessages([
                'buscar_por' => 'No hay campos disponibles para ese criterio.',
            ]);
        }

        $terms = $criterion === 'todos'
            ? preg_split('/\s+/', $term, -1, PREG_SPLIT_NO_EMPTY)
            : [$term];

        $query->where(function (Builder $conditions) use ($columns, $criterion, $idColumn, $terms): void {
            foreach ($terms as $searchTerm) {
                $pattern = '%'.$searchTerm.'%';
                $conditions->where(function (Builder $termConditions) use ($columns, $criterion, $idColumn, $pattern, $searchTerm): void {
                    foreach ($columns as $index => $column) {
                        $method = $index === 0 ? 'where' : 'orWhere';
                        $termConditions->{$method}($column, 'like', $pattern);
                    }

                    if ($criterion === 'todos' && ctype_digit($searchTerm)) {
                        $termConditions->orWhere($idColumn, (int) $searchTerm);
                    }
                });
            }
        });
    }
}
