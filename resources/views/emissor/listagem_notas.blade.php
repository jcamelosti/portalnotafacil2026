<x-area-empresa-layout title="Notas Emitidas">
@php
    $tomadorSelecionado = request('tomador_id');
    $temTomador = !empty($tomadorSelecionado) && isset($tomadoresList[$tomadorSelecionado]);
    $periodo = \Carbon\Carbon::parse($data['data_inicio'])->format('d/m/Y') . ' a ' . \Carbon\Carbon::parse($data['data_fim'])->format('d/m/Y');
    $ehIssnet = optional($empresa)->sigla_provedor == 'issnet';

    $indicadores = [
        ['label' => 'Notas no período', 'valor' => (int) $resumo->total, 'cor' => 'bg-blue-100 text-blue-600',
         'icone' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6"/><path d="M9 17h4"/>'],
        ['label' => 'Ativas', 'valor' => (int) $resumo->ativas, 'cor' => 'bg-green-100 text-green-600',
         'icone' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4 12 14.01l-3-3"/>'],
        ['label' => 'Valor (ativas)', 'valor' => 'R$ ' . number_format((float) $resumo->valor_ativas, 2, ',', '.'), 'cor' => 'bg-teal-100 text-teal-600',
         'icone' => '<path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>'],
        ['label' => 'Canceladas', 'valor' => (int) $resumo->canceladas, 'cor' => 'bg-red-100 text-red-600',
         'icone' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>'],
    ];
@endphp

<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <h1 class="text-2xl font-bold text-gray-800">Notas Fiscais de Serviço</h1>
            <p class="mt-1 text-sm text-gray-500">Notas emitidas de {{ $periodo }}</p>
        </div>
        <div class="flex flex-wrap items-center">
            @if ($ehIssnet)
                <a href="{{ route('nfse.consultar-servicos-prestados') }}"
                   class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a9 9 0 0 1-15.5 6.2L3 16"/><path d="M3 12a9 9 0 0 1 15.5-6.2L21 8"/><path d="M21 3v5h-5"/><path d="M3 21v-5h5"/></svg>
                    Sincronizar serviços prestados
                </a>
            @else
                <a href="{{ route('servicos-tomados.index') }}"
                   class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    Consultar emitidas/tomadas
                </a>
            @endif
            <a href="{{ route('tomadores.selecionar-tomador') }}"
               class="inline-flex items-center px-4 py-2 mb-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                Emitir NFS-e
            </a>
        </div>
    </div>

    @include('components.mensagens')

    {{-- Indicadores (período filtrado) --}}
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach ($indicadores as $ind)
            <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
                <div class="flex-shrink-0 p-3 mr-4 rounded-full {{ $ind['cor'] }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">{!! $ind['icone'] !!}</svg>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase text-gray-500">{{ $ind['label'] }}</p>
                    <p class="text-xl font-bold text-gray-800">{{ $ind['valor'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Pesquisa --}}
    <div class="bg-white rounded-lg shadow-xs">
        <form method="GET" action="{{ route('nota.index') }}" class="p-4">
            <div class="grid md:grid-cols-12 gap-4 items-end">
                <div class="md:col-span-6">
                    <label class="block text-sm font-medium text-gray-700" for="tomador_filtro">Tomador</label>
                    <select id="tomador_filtro" name="tomador_id" placeholder="Todos os tomadores — busque por CNPJ/CPF ou razão social" class="mt-1 w-full text-sm">
                        @if ($temTomador)
                            <option value="{{ $tomadorSelecionado }}" selected>{{ $tomadoresList[$tomadorSelecionado] }}</option>
                        @endif
                    </select>
                </div>
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">De</span>
                    <input type="date" name="data_inicio" value="{{ $data['data_inicio'] }}"
                           class="block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue">
                </label>
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Até</span>
                    <input type="date" name="data_fim" value="{{ $data['data_fim'] }}"
                           class="block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue">
                </label>
                <div class="flex md:col-span-2">
                    <button type="submit"
                            class="inline-flex items-center justify-center flex-1 px-4 py-2 rounded-lg bg-gray-800 text-sm font-semibold text-white hover:bg-gray-900">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        Pesquisar
                    </button>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between mt-3">
                <p class="text-xs text-gray-500">Período máximo de 30 dias. Sem datas, são exibidos os últimos 30 dias.</p>
                @if (request()->hasAny(['tomador_id', 'data_inicio', 'data_fim']))
                    <a href="{{ route('nota.index') }}"
                       class="inline-flex items-center justify-center px-4 py-1 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        Limpar
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Listagem --}}
    <div class="bg-white rounded-lg shadow-xs overflow-hidden">
        @if ($notas->count())
            <div class="px-5 py-3 border-b text-sm text-gray-500">
                {{ $notas->total() }} {{ $notas->total() === 1 ? 'nota encontrada' : 'notas encontradas' }}
            </div>
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Nº NFS-e</th>
                            <th class="px-5 py-3">Tomador</th>
                            <th class="px-5 py-3">Data</th>
                            <th class="px-5 py-3 text-right">Valor</th>
                            <th class="px-5 py-3">Situação</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($notas as $nota)
                            @php
                                $cancelada = (string) $nota->cancelada !== '0';
                                $provedor = optional($nota->empresa)->sigla_provedor;
                                $nomeTomador = optional($nota->tomador)->razao_social;
                            @endphp
                            <tr class="{{ $cancelada ? 'bg-red-50' : 'hover:bg-gray-50' }}">
                                <td class="px-5 py-3">
                                    <a href="{{ route('notas.show', $nota->id) }}" class="font-semibold text-gray-800 hover:text-blue-700">{{ $nota->num_nfse ?: '—' }}</a>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="block font-semibold text-gray-800 truncate" style="max-width: 16rem;" title="{{ $nomeTomador }}">{{ $nomeTomador ?? '—' }}</span>
                                    <span class="block text-xs text-gray-500">{{ !empty(optional($nota->tomador)->cpf_cnpj) ? $nota->tomador->cpf_cnpj_fmt : '—' }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    {{ $nota->created_at->format('d/m/Y') }}
                                    <span class="block text-xs text-gray-500">{{ $nota->created_at->format('H:i') }}</span>
                                </td>
                                <td class="px-5 py-3 text-right font-semibold {{ $cancelada ? 'text-gray-400 line-through' : 'text-gray-800' }}">
                                    R$ {{ number_format($nota->valor, 2, ',', '.') }}
                                </td>
                                <td class="px-5 py-3">
                                    @if ($cancelada)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-red-500"></span>Cancelada
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Emitida
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end">
                                        <a href="{{ route('notas.show', $nota->id) }}"
                                           class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                            Visualizar
                                        </a>
                                        <a href="{{ route('nfse.danfse.pdf', $nota->id) }}" target="_blank" rel="noopener"
                                           class="inline-flex items-center px-3 py-1 ml-1 rounded-md bg-green-600 text-xs font-semibold text-white hover:bg-green-700">
                                            PDF
                                        </a>
                                        <a href="{{ route('notas.visualizar-xml', $nota->id) }}"
                                           class="inline-flex items-center px-3 py-1 ml-1 rounded-md bg-teal-600 text-xs font-semibold text-white hover:bg-teal-700">
                                            XML
                                        </a>
                                        @if (!empty($nota->dados_emissao))
                                            <a href="{{ route('notas.duplicar', base64_encode($nota->id)) }}"
                                               class="inline-flex items-center px-3 py-1 ml-1 rounded-md bg-blue-600 text-xs font-semibold text-white hover:bg-blue-700">
                                                Duplicar
                                            </a>
                                        @endif

                                        @unless ($cancelada)
                                            @if ($nota->can_cancel && $provedor == 'nacional')
                                                <a href="{{ route('notas.adn-cancelar', $nota->id) }}"
                                                   class="inline-flex items-center px-3 py-1 ml-1 rounded-md border border-red-600 bg-white text-xs font-semibold text-red-600 hover:bg-red-600 hover:text-white transition">
                                                    Cancelar
                                                </a>
                                            @elseif ($nota->can_cancel && $provedor == 'issnet')
                                                <span class="inline-flex items-center px-3 py-1 ml-1 text-xs text-gray-500" style="cursor: help;" title="Esta nota só pode ser cancelada diretamente no portal ISSNET">Cancelar no ISSNET</span>
                                            @else
                                                <span class="inline-flex items-center px-3 py-1 ml-1 text-xs text-gray-500" style="cursor: help;" title="Cancelamento indisponível para esta nota">Sem cancelamento</span>
                                            @endif
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($notas->hasPages())
                <div class="px-5 py-3 border-t">
                    {!! $notas->links('pagination') !!}
                </div>
            @endif
        @else
            <div class="flex flex-col items-center justify-center py-16 px-4 text-center">
                <div class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
                </div>
                <h3 class="text-base font-semibold text-gray-800">Nenhuma nota encontrada</h3>
                <p class="mt-1 max-w-md text-sm text-gray-500">Não há notas emitidas de {{ $periodo }}{{ $temTomador ? ' para o tomador selecionado' : '' }}.</p>
                <a href="{{ route('tomadores.selecionar-tomador') }}"
                   class="inline-flex items-center px-4 py-2 mt-5 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                    Emitir NFS-e
                </a>
            </div>
        @endif
    </div>
</div>

@section('jquery')
<link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
<script>
    (function () {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        new TomSelect('#tomador_filtro', {
            loadThrottle: 300,
            valueField: 'id',
            labelField: 'razao_social',
            searchField: ['razao_social', 'cpf_cnpj'],
            preload: false,
            plugins: ['clear_button'],
            load: function (query, callback) {
                if (!query.length) return callback();
                fetch(`/c/area-cliente/consultar/tomadores/buscar?q=${encodeURIComponent(query)}`, {
                    method: 'GET',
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
                // Opção pré-selecionada (filtro ativo) já vem como "CNPJ - Razão"
                item: function (item, escape) {
                    return `<div>${escape(item.razao_social)}${item.cpf_cnpj ? ' - ' + escape(item.cpf_cnpj) : ''}</div>`;
                }
            }
        });
    })();
</script>
<style>
    .ts-wrapper .ts-control { border-radius: .375rem; padding: .5rem .75rem; border-color: #d2d6dc; min-height: 38px; }
    .ts-wrapper.focus .ts-control { border-color: #76a9fa; box-shadow: 0 0 0 3px rgba(118, 169, 250, .45); }
</style>
@endsection
</x-area-empresa-layout>
