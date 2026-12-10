import DataTable from 'datatables.net-dt';
import 'datatables.net-responsive-dt';

const language = {
    emptyTable: 'No hay registros disponibles',
    info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
    infoEmpty: 'Mostrando 0 a 0 de 0 registros',
    infoFiltered: '(filtrado de _MAX_ registros)',
    lengthMenu: 'Mostrar _MENU_ registros',
    loadingRecords: 'Cargando...',
    processing: 'Procesando...',
    search: 'Buscar:',
    zeroRecords: 'No se encontraron registros',
    paginate: { first: 'Primero', last: 'Último', next: 'Siguiente', previous: 'Anterior' },
};

document.addEventListener('DOMContentLoaded', () => {
    const dataTables = Array.from(document.querySelectorAll('table[data-datatable]'));
    const filterForms = Array.from(document.querySelectorAll('form[data-datatable-filters]'));

    const tablesForFilters = (filters) => {
        const filterKey = filters.dataset.datatableFilters;
        return dataTables.filter((table) => {
            const tableKey = table.dataset.filterTarget;
            return filterKey ? tableKey === filterKey : !tableKey;
        });
    };

    filterForms.forEach((filters) => {
        filters.addEventListener('submit', (event) => {
            event.preventDefault();
            tablesForFilters(filters).forEach((table) => table.dataTableInstance?.ajax.reload());
        });

        filters.querySelectorAll('[data-datatable-clear]').forEach((button) => {
            button.addEventListener('click', () => {
                filters.querySelectorAll('input:not([type="hidden"])').forEach((input) => { input.value = ''; });
                filters.querySelectorAll('select').forEach((select) => { select.selectedIndex = 0; });
                tablesForFilters(filters).forEach((table) => table.dataTableInstance?.ajax.reload());
            });
        });
    });

    dataTables.forEach((table) => {
        if (DataTable.isDataTable(table)) return;

        const headers = Array.from(table.tHead?.rows[0]?.cells ?? []);
        const headerCount = headers.length;
        const body = table.tBodies[0];
        if (!headerCount || !body) return;
        const ajaxUrl = table.dataset.ajaxUrl;
        const filterKey = table.dataset.filterTarget;
        const filters = filterForms.find((form) => form.dataset.datatableFilters
            ? form.dataset.datatableFilters === filterKey
            : !filterKey);
        if (ajaxUrl) body.replaceChildren();
        [...body.rows].forEach((row) => { if (row.cells.length !== headerCount) row.remove(); });

        const columns = headers.map((header, index) => ({ data: index, defaultContent: '' }));

        const instance = new DataTable(table, {
            responsive: true,
            processing: Boolean(ajaxUrl),
            serverSide: Boolean(ajaxUrl),
            ...(ajaxUrl ? {
                ajax: {
                    url: ajaxUrl,
                    type: 'GET',
                    data: (request) => {
                        if (!filters) return;
                        new FormData(filters).forEach((value, key) => { request[key] = value; });
                    },
                },
            } : {}),
            columns,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            layout: {
                topStart: null,
                topEnd: null,
                bottomStart: null,
                bottomEnd: 'paging',
            },
            pagingType: 'numbers',
            order: [],
            language,
            columnDefs: [{ targets: -1, orderable: false, searchable: false }],
        });
        table.dataTableInstance = instance;
    });
});
