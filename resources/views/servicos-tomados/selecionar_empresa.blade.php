<x-area-cliente-layout title="Consulta de Notas Tomadas">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    <div>
        <a href="{{ route('dashboard') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar ao painel
        </a>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">Consulta de notas tomadas e prestadas</h1>
        <p class="mt-1 text-sm text-gray-500">Selecione a empresa para consultar as NFS-e obtidas no Ambiente Nacional (DF-e).</p>
    </div>

    @include('components.mensagens')

    <div class="max-w-2xl bg-white rounded-lg shadow-xs">
        {!! Form::open(['route' => 'servicos-tomados.selecionar-empresa', 'method' => 'POST', 'x-data' => '{ enviando: false }', 'x-on:submit' => 'enviando = true']) !!}
            <div class="px-5 py-5">
                <label class="block text-sm" for="empresa_consulta">
                    <span class="font-medium text-gray-700">Empresa <span class="text-red-600">*</span></span>
                </label>
                {!! Form::select('empresa_id', $empresasList, null, [
                    'id' => 'empresa_consulta',
                    'required',
                    'class' => 'block w-full mt-1 text-sm form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue',
                ]) !!}
                <p class="mt-2 text-xs text-gray-500">Somente empresas com licença ativa podem consultar notas.</p>

                <button type="submit" x-bind:disabled="enviando"
                        class="w-full mt-5 inline-flex items-center justify-center px-5 py-3 rounded-lg bg-blue-600 text-white text-sm font-semibold shadow-md hover:bg-blue-700">
                    <span x-show="!enviando">Consultar notas</span>
                    <span x-show="enviando" style="display: none;">Carregando...</span>
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </button>
            </div>
        {!! Form::close() !!}
    </div>
</div>

@section('jquery')
<link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
<script>
    new TomSelect('#empresa_consulta', {
        allowEmptyOption: false,
        placeholder: 'Digite o CNPJ ou a razão social',
        render: {
            no_results: function () {
                return '<div class="no-results">Nenhuma empresa encontrada</div>';
            }
        }
    });
</script>
<style>
    .ts-wrapper { margin-top: .25rem; }
    .ts-wrapper .ts-control { border-radius: .375rem; padding: .6rem .75rem; border-color: #d2d6dc; min-height: 44px; }
    .ts-wrapper.focus .ts-control { border-color: #76a9fa; box-shadow: 0 0 0 3px rgba(118, 169, 250, .45); }
</style>
@endsection
</x-area-cliente-layout>
