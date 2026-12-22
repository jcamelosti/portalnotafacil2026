{{--
    Tom Select com busca local para selects estáticos dos cadastros da empresa.
    Uso: @include('empresas._tom-select', ['seletores' => ['#campo1', '#campo2']])
--}}
<link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
<script>
    (function () {
        @json($seletores ?? []).forEach(function (seletor) {
            if (!document.querySelector(seletor)) return;
            new TomSelect(seletor, {
                create: false,
                maxOptions: 1000,
                render: {
                    no_results: function () { return '<div class="no-results">Nenhum resultado encontrado</div>'; }
                }
            });
        });
    })();
</script>
<style>
    .ts-wrapper { margin-top: .25rem; }
    .ts-wrapper .ts-control { border-radius: .375rem; padding: .55rem .75rem; border-color: #d2d6dc; min-height: 42px; font-size: .875rem; }
    .ts-wrapper.focus .ts-control { border-color: #76a9fa; box-shadow: 0 0 0 3px rgba(118, 169, 250, .45); }
    .ts-dropdown { font-size: .875rem; border-radius: .375rem; }
    .ts-dropdown .active { background-color: #ebf5ff; color: #1e429f; }
</style>
