<x-area-empresa-layout title="Notas Fiscais de Serviço (MEI)">
@php
    $totalServicos = (int) ($resumo->total ?? 0);
    $totalEmitidas = (int) ($resumo->emitidas ?? 0);
    $totalPendentes = $totalServicos - $totalEmitidas;
    $tomadorSelecionado = request('tomador_id');
    $temFiltro = request()->filled('tomador_id') || request()->filled('data_inicio') || request()->filled('data_fim') || $situacao !== '';

    $abas = [
        ''          => ['label' => 'Todos',     'qtd' => $totalServicos],
        'emitidas'  => ['label' => 'Emitidas',  'qtd' => $totalEmitidas],
        'pendentes' => ['label' => 'Pendentes', 'qtd' => $totalPendentes],
    ];
@endphp

<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- CABEÇALHO --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Notas Fiscais de Serviço</h1>
            <p class="mt-1 text-sm text-gray-500">Serviços prestados e emissão de NFS-e Nacional (MEI)</p>
        </div>

        <a href="{{ route('servicos-mei.novo') }}"
           class="mt-4 sm:mt-0 inline-flex items-center justify-center px-5 py-3 rounded-lg bg-blue-600 text-white text-sm font-semibold shadow-md hover:bg-blue-700 transition">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Novo serviço
        </a>
    </div>

    {{-- INDICADORES --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-blue-100 text-blue-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6"/><path d="M9 17h4"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Serviços</p>
                <p class="text-xl font-bold text-gray-800">{{ $totalServicos }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-green-100 text-green-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4 12 14.01l-3-3"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">NFS-e emitidas</p>
                <p class="text-xl font-bold text-gray-800">{{ $totalEmitidas }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-orange-100 text-orange-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Pendentes de emissão</p>
                <p class="text-xl font-bold text-gray-800">{{ $totalPendentes }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-teal-100 text-teal-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Valor emitido</p>
                <p class="text-xl font-bold text-gray-800">R$ {{ number_format((float) ($resumo->valor_emitido ?? 0), 2, ',', '.') }}</p>
            </div>
        </div>
    </div>

    @include('components.mensagens')

    {{-- FILTROS --}}
    <div class="bg-white rounded-lg shadow-xs">
        <form method="GET" action="{{ route('servicos-mei.index') }}" class="p-4">
            <input type="hidden" name="situacao" value="{{ $situacao }}">

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <label class="block text-sm md:col-span-6">
                    <span class="text-gray-700">Tomador</span>
                    <select id="empresa_select" name="tomador_id" placeholder="Buscar por CNPJ/CPF ou razão social" class="mt-1 w-full text-sm">
                        @if ($tomadorSelecionado && isset($tomadoresList[$tomadorSelecionado]))
                            <option value="{{ $tomadorSelecionado }}" selected>{{ $tomadoresList[$tomadorSelecionado] }}</option>
                        @endif
                    </select>
                </label>

                <label class="block text-sm md:col-span-2">
                    <span class="text-gray-700">De</span>
                    <input type="date" name="data_inicio" value="{{ request('data_inicio') }}"
                           class="block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue">
                </label>

                <label class="block text-sm md:col-span-2">
                    <span class="text-gray-700">Até</span>
                    <input type="date" name="data_fim" value="{{ request('data_fim') }}"
                           class="block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue">
                </label>

                <div class="flex items-end md:col-span-2">
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center px-4 py-2 rounded-lg bg-gray-800 text-white text-sm font-semibold hover:bg-gray-900 transition">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                        Pesquisar
                    </button>
                </div>
            </div>
            <p class="mt-2 text-xs text-gray-400">O filtro de período considera a data de cadastro e só é aplicado com as duas datas preenchidas.</p>
        </form>

        {{-- ABAS DE SITUAÇÃO --}}
        <div class="flex flex-wrap items-center justify-between px-4 border-t border-gray-200">
            <nav class="flex -mb-px">
                @foreach ($abas as $chave => $aba)
                    <a href="{{ route('servicos-mei.index', array_merge(request()->except(['situacao', 'page']), $chave !== '' ? ['situacao' => $chave] : [])) }}"
                       class="inline-flex items-center px-4 py-3 border-b-2 text-sm font-medium {{ $situacao === $chave ? 'border-blue-600 text-blue-700' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                        {{ $aba['label'] }}
                        <span class="ml-2 px-2 rounded-full text-xs {{ $situacao === $chave ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600' }}">{{ $aba['qtd'] }}</span>
                    </a>
                @endforeach
            </nav>

            @if ($temFiltro)
                <a href="{{ route('servicos-mei.index') }}" class="py-3 text-sm text-gray-500 hover:text-gray-700 hover:underline">Limpar filtros</a>
            @endif
        </div>
    </div>

    {{-- LISTAGEM --}}
    @if ($servicos->count())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @foreach ($servicos as $item)
                @php
                    $emitida = !empty($item->chave_nfse);
                    $cliente = !is_null($item->tomador_id) ? $item->tomador : $item->empresa_cliente;
                @endphp
                <div class="flex flex-col bg-white rounded-lg shadow-xs border-t-4 {{ $emitida ? 'border-green-500' : 'border-orange-400' }} card-servico transition">

                    <div class="flex items-start justify-between px-4 pt-4">
                        <div>
                            <p class="text-xs text-gray-400">Serviço</p>
                            <p class="text-lg font-bold text-gray-800">#{{ str_pad($item->id, 5, '0', STR_PAD_LEFT) }}</p>
                        </div>
                        @if ($emitida)
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Emitida
                            </span>
                        @else
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-700">
                                <span class="w-2 h-2 mr-1 rounded-full bg-orange-500"></span>Pendente
                            </span>
                        @endif
                    </div>

                    <div class="flex-1 px-4 pt-3">
                        <p class="text-sm font-semibold text-gray-800 truncate" title="{{ optional($cliente)->razao_social }}">
                            {{ optional($cliente)->razao_social ?? 'Tomador não encontrado' }}
                        </p>
                        <p class="text-xs text-gray-500">{{ optional($cliente)->cpf_cnpj_fmt ?? '—' }}</p>
                    </div>

                    <div class="flex items-end justify-between px-4 py-3">
                        <div>
                            <p class="text-xs text-gray-400">Cadastro</p>
                            <p class="text-sm text-gray-700">{{ $item->created_at?->format('d/m/Y') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-gray-400">Valor</p>
                            <p class="text-lg font-bold text-gray-800">R$ {{ $item->valor_servico_fmt }}</p>
                        </div>
                    </div>

                    <div class="flex items-center border-t border-gray-100 text-xs font-semibold">
                        <a href="{{ route('servicos-mei.show', $item->id) }}"
                           class="flex-1 inline-flex items-center justify-center py-3 text-blue-700 hover:bg-blue-50 rounded-bl-lg">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            Visualizar
                        </a>
                        @if ($emitida)
                            <a href="{{ route('servicos-mei.danfe', $item->id) }}" target="_blank" rel="noopener"
                               class="flex-1 inline-flex items-center justify-center py-3 border-l border-gray-100 text-green-700 hover:bg-green-50 rounded-br-lg">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                                DANFSe
                            </a>
                        @else
                            <a href="{{ route('servicos-mei.editar', $item->id) }}"
                               class="flex-1 inline-flex items-center justify-center py-3 border-l border-gray-100 text-gray-700 hover:bg-gray-50 rounded-br-lg">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                                Editar
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div>
            {!! $servicos->links('pagination') !!}
        </div>
    @else
        <div class="flex flex-col items-center justify-center px-4 py-16 bg-white rounded-lg shadow-xs text-center">
            <div class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
            </div>
            @if ($temFiltro)
                <p class="text-base font-semibold text-gray-700">Nenhum serviço encontrado</p>
                <p class="mt-1 text-sm text-gray-500">Ajuste os filtros ou limpe a pesquisa.</p>
                <a href="{{ route('servicos-mei.index') }}" class="mt-4 text-sm font-semibold text-blue-700 hover:underline">Limpar filtros</a>
            @else
                <p class="text-base font-semibold text-gray-700">Nenhum serviço cadastrado ainda</p>
                <p class="mt-1 text-sm text-gray-500">Cadastre um serviço prestado para emitir a NFS-e.</p>
                <a href="{{ route('servicos-mei.novo') }}"
                   class="mt-4 inline-flex items-center px-5 py-2 rounded-lg bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
                    Cadastrar primeiro serviço
                </a>
            @endif
        </div>
    @endif
</div>

@section('jquery')
<link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>

<script>
    const csrfToken = document
    .querySelector('meta[name="csrf-token"]')
    .getAttribute('content');

    new TomSelect("#empresa_select",{
        loadThrottle: 300,
        valueField: "id",
        labelField: "razao_social",
        searchField: ["razao_social","cpf_cnpj"],
        allowEmptyOption: true,
        plugins: ['clear_button'],

        preload: false,

        load: function(query, callback) {
            if (!query.length) return callback();
            fetch(`/c/area-cliente/consultar/tomadores/buscar?q=${encodeURIComponent(query)}`, {
                method: "GET",
                headers: {
                    "Accept": "application/json",
                    'X-CSRF-TOKEN': csrfToken
                }
            })
            .then(response => response.json())
            .then(json => callback(json))
            .catch(() => callback());
        },

        render: {
            option: function(item, escape) {
                return `
                    <div>
                        <div class="font-medium">${escape(item.razao_social)}</div>
                        ${item.cpf_cnpj ? `<div class="text-xs text-gray-500">${escape(item.cpf_cnpj)}</div>` : ''}
                    </div>
                `;
            },

            // O item pré-selecionado (vindo do filtro) não tem cpf_cnpj separado: o texto já é "CNPJ - Razão".
            item: function(item, escape) {
                return `<div>${escape(item.razao_social)}${item.cpf_cnpj ? ' - ' + escape(item.cpf_cnpj) : ''}</div>`;
            }
        }
    });
</script>
<style>
    /* hover:shadow-* não existe no Tailwind 1.x pré-compilado */
    .card-servico:hover { box-shadow: 0 10px 15px -3px rgba(0, 0, 0, .1), 0 4px 6px -2px rgba(0, 0, 0, .05); }

    /* Harmoniza o Tom Select com os demais campos do formulário */
    .ts-wrapper .ts-control { border-radius: .375rem; padding: .5rem .75rem; border-color: #d2d6dc; min-height: 38px; }
    .ts-wrapper.focus .ts-control { border-color: #76a9fa; box-shadow: 0 0 0 3px rgba(118, 169, 250, .45); }
</style>
@endsection
</x-area-empresa-layout>
