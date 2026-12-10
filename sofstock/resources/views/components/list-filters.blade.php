@props([
    'action',
    'filters' => [],
    'searchPlaceholder' => 'Buscar...',
    'hasFilters' => false,
    'resultCount' => null,
    'filterTarget' => null,
    'compact' => false,
])

<form method="GET" action="{{ $action }}" @if($filterTarget) data-datatable-filters="{{ $filterTarget }}" @else data-datatable-filters @endif {{ $attributes->class(['list-filter-form', $compact ? 'mb-4 rounded-xl p-3' : 'mb-6 rounded-2xl p-4 sm:p-5', 'border border-slate-200 bg-white shadow-sm']) }}>
    <div class="list-filter-layout">
        @if ($searchPlaceholder)
            <div class="list-filter-search">
                <label for="buscar" class="sr-only">Buscar</label>
                <input
                    id="buscar"
                    name="buscar"
                    type="search"
                    value="{{ $filters['buscar'] ?? '' }}"
                    placeholder="{{ $searchPlaceholder }}"
                    class="w-full"
                >
                @error('buscar')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        @endif

        <div class="list-filter-fields">
            {{ $slot }}
        </div>

        <div class="list-filter-actions">
            <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-slate-800 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                Filtrar
            </button>
            <button type="button" data-datatable-clear class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2" aria-label="Limpiar filtros">
                Limpiar
            </button>
        </div>
    </div>

    @if ($hasFilters && $resultCount !== null)
        <p class="mt-3 text-sm text-slate-500">{{ $resultCount }} registro(s) encontrado(s)</p>
    @endif
</form>
