<x-area-empresa-layout title="Emitir NFS-e">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    <div>
        <h1 class="text-2xl font-bold text-gray-800">Emitir NFS-e</h1>
        <p class="mt-1 text-sm text-gray-500">Selecione o tomador do serviço para iniciar a emissão.</p>
    </div>

    @include('components.mensagens')

    <div class="max-w-2xl bg-white rounded-lg shadow-xs">
        {!! Form::open(['route' => 'tomadores.selecionar-tomador', 'method' => 'POST', 'x-data' => '{ enviando: false }', 'x-on:submit' => 'enviando = true']) !!}
            <div class="px-5 py-5">
                <label class="block text-sm" for="tomador_emissao">
                    <span class="font-medium text-gray-700">Tomador <span class="text-red-600">*</span></span>
                </label>
                <select id="tomador_emissao" name="tomador_id" required placeholder="Digite o CNPJ/CPF ou a razão social" class="mt-1 w-full text-sm"></select>
                <p class="mt-2 text-xs text-gray-500">Digite ao menos uma letra ou número para buscar.</p>

                <button type="submit" :disabled="enviando"
                        class="w-full mt-5 inline-flex items-center justify-center px-5 py-3 rounded-lg bg-blue-600 text-white text-sm font-semibold shadow-md hover:bg-blue-700">
                    <span x-show="!enviando">Continuar para emissão</span>
                    <span x-show="enviando" style="display: none;">Carregando...</span>
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </button>
            </div>

            <div class="px-5 py-4 bg-gray-50 border-t border-gray-100 rounded-b-lg text-sm text-gray-600">
                O tomador ainda não está cadastrado?
                <a href="{{ route('tomadores.adicionar') }}" class="font-semibold text-blue-700 hover:underline">Cadastrar tomador</a>
            </div>
        {!! Form::close() !!}
    </div>
</div>

@section('jquery')
<link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
<script>
    (function () {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        new TomSelect('#tomador_emissao', {
            loadThrottle: 300,
            valueField: 'id',
            labelField: 'razao_social',
            searchField: ['razao_social', 'cpf_cnpj'],
            preload: false,
            load: function (query, callback) {
                if (!query.length) return callback();
                fetch(`{{ route('tomadores.buscar') }}?q=${encodeURIComponent(query)}`, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                })
                    .then(response => response.json())
                    .then(json => callback(json))
                    .catch(() => callback());
            },
            render: {
                option: function (item, escape) {
                    return `<div>
                        <div class="font-medium">${escape(item.razao_social)}</div>
                        ${item.cpf_cnpj ? `<div class="text-xs text-gray-500">${escape(item.cpf_cnpj)}</div>` : ''}
                    </div>`;
                },
                item: function (item, escape) {
                    return `<div>${escape(item.razao_social)}${item.cpf_cnpj ? ' - ' + escape(item.cpf_cnpj) : ''}</div>`;
                },
                no_results: function () {
                    return '<div class="no-results">Nenhum tomador encontrado</div>';
                }
            }
        });
    })();
</script>
<style>
    .ts-wrapper { margin-top: .25rem; }
    .ts-wrapper .ts-control { border-radius: .375rem; padding: .6rem .75rem; border-color: #d2d6dc; min-height: 44px; }
    .ts-wrapper.focus .ts-control { border-color: #76a9fa; box-shadow: 0 0 0 3px rgba(118, 169, 250, .45); }
</style>
@endsection
</x-area-empresa-layout>
