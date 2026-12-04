{{-- Scripts do formulário de serviço MEI (criar/editar). Incluir dentro de @section('jquery'). --}}
<link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>

<script>
    (function () {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        // Busca remota genérica para o Tom Select
        function buscaRemota(url) {
            return function (query, callback) {
                if (!query.length) return callback();
                fetch(url + encodeURIComponent(query), {
                    method: 'GET',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                })
                    .then(response => response.json())
                    .then(json => callback(json))
                    .catch(() => callback());
            };
        }

        // Tomador do serviço
        if (document.getElementById('tomador_select')) {
            new TomSelect('#tomador_select', {
                loadThrottle: 300,
                valueField: 'id',
                labelField: 'razao_social',
                searchField: ['razao_social', 'cpf_cnpj'],
                preload: false,
                load: buscaRemota('/c/area-cliente/consultar/tomadores/buscar?q='),
                render: {
                    option: function (item, escape) {
                        return `<div>
                            <div class="font-medium">${escape(item.razao_social)}</div>
                            ${item.cpf_cnpj ? `<div class="text-xs text-gray-500">${escape(item.cpf_cnpj)}</div>` : ''}
                        </div>`;
                    },
                    // Opção pré-carregada (edição/erro de validação) já vem como "CNPJ - Razão"
                    item: function (item, escape) {
                        return `<div>${escape(item.razao_social)}${item.cpf_cnpj ? ' - ' + escape(item.cpf_cnpj) : ''}</div>`;
                    },
                    no_results: function () {
                        return '<div class="no-results">Nenhum tomador encontrado</div>';
                    }
                }
            });
        }

        // Empresa cliente (serviços gerados a partir de faturas)
        if (document.getElementById('empresa_cliente_id')) {
            new TomSelect('#empresa_cliente_id', { create: false });
        }

        // Município da prestação
        new TomSelect('#local_prestacao_servico_select', {
            loadThrottle: 300,
            valueField: 'id',
            labelField: 'municipio',
            searchField: ['municipio', 'id'],
            preload: false,
            load: buscaRemota('/listar/cidades?q='),
            render: {
                option: function (item, escape) {
                    return `<div>
                        <div class="font-medium">${escape(item.municipio)}</div>
                        <div class="text-xs text-gray-500">IBGE ${escape(item.id)}</div>
                    </div>`;
                },
                item: function (item, escape) {
                    return `<div>${escape(item.municipio)} <span class="text-xs text-gray-500">(IBGE ${escape(item.id)})</span></div>`;
                },
                no_results: function () {
                    return '<div class="no-results">Nenhum município encontrado</div>';
                }
            }
        });

        // Listas locais (código de tributação e NBS)
        ['#cod_trib_nacional_id', '#nbs_id'].forEach(function (seletor) {
            new TomSelect(seletor, {
                create: false,
                allowEmptyOption: false,
                maxOptions: 300,
                sortField: { field: 'text' }
            });
        });
    })();
</script>

<style>
    /* Harmoniza o Tom Select com os campos form-input do layout (Tailwind 1.x) */
    .ts-wrapper { margin-top: .25rem; }
    .ts-wrapper .ts-control { border-radius: .375rem; padding: .55rem .75rem; border-color: #d2d6dc; min-height: 42px; font-size: .875rem; }
    .ts-wrapper.focus .ts-control { border-color: #76a9fa; box-shadow: 0 0 0 3px rgba(118, 169, 250, .45); }
    .ts-dropdown { font-size: .875rem; border-radius: .375rem; }
    .ts-dropdown .active { background-color: #ebf5ff; color: #1e429f; }
</style>

<script src="{{ asset('js/fn_geral.js') }}"></script>
