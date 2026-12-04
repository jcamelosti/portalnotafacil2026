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

    {{-- CABEÇALHO --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Notas Fiscais de Serviço</h1>
            <p class="mt-1 text-sm text-gray-500">Notas emitidas de {{ $periodo }}</p>
        </div>

        <div class="flex flex-wrap items-center mt-4 md:mt-0">
            @if ($ehIssnet)
                <a href="{{ route('nfse.consultar-servicos-prestados') }}"
                   class="inline-flex items-center px-4 py-2 mr-2 mb-2 md:mb-0 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a9 9 0 0 1-15.5 6.2L3 16"/><path d="M3 12a9 9 0 0 1 15.5-6.2L21 8"/><path d="M21 3v5h-5"/><path d="M3 21v-5h5"/></svg>
                    Sincronizar serviços prestados
                </a>
            @else
                <a href="{{ route('servicos-tomados.index') }}"
                   class="inline-flex items-center px-4 py-2 mr-2 mb-2 md:mb-0 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    Consultar emitidas/tomadas
                </a>
            @endif
            <a href="{{ route('tomadores.selecionar-tomador') }}"
               class="inline-flex items-center px-4 py-2 mb-2 md:mb-0 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Emitir NFS-e
            </a>
        </div>
    </div>

    {{-- INDICADORES --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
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

    @include('components.mensagens')

    {{-- FILTROS --}}
    <div class="bg-white rounded-lg shadow-xs">
        <form method="GET" action="{{ route('nota.index') }}" class="p-4">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <label class="block text-sm md:col-span-6">
                    <span class="text-gray-700">Tomador</span>
                    <select id="tomador_filtro" name="tomador_id" placeholder="Todos os tomadores — busque por CNPJ/CPF ou razão social" class="mt-1 w-full text-sm">
                        @if ($temTomador)
                            <option value="{{ $tomadorSelecionado }}" selected>{{ $tomadoresList[$tomadorSelecionado] }}</option>
                        @endif
                    </select>
                </label>

                <label class="block text-sm md:col-span-2">
                    <span class="text-gray-700">De</span>
                    <input type="date" name="data_inicio" value="{{ $data['data_inicio'] }}"
                           class="block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue">
                </label>

                <label class="block text-sm md:col-span-2">
                    <span class="text-gray-700">Até</span>
                    <input type="date" name="data_fim" value="{{ $data['data_fim'] }}"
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
            <div class="flex flex-wrap items-center justify-between mt-2">
                <p class="text-xs text-gray-400">Período máximo de 30 dias. Sem datas, são exibidos os últimos 30 dias.</p>
                @if (request()->hasAny(['tomador_id', 'data_inicio', 'data_fim']))
                    <a href="{{ route('nota.index') }}" class="text-sm text-gray-500 hover:text-gray-700 hover:underline">Limpar filtros</a>
                @endif
            </div>
        </form>
    </div>

    {{-- LISTAGEM --}}
    <div class="bg-white rounded-lg shadow-xs overflow-hidden">
        @if ($notas->count())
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
                            @endphp
                            <tr class="{{ $cancelada ? 'bg-red-50' : '' }}">
                                <td class="px-5 py-3 font-semibold text-gray-800">{{ $nota->num_nfse ?: '—' }}</td>
                                <td class="px-5 py-3">
                                    <span class="font-semibold" title="{{ optional($nota->tomador)->razao_social }}">{{ Str::limit(optional($nota->tomador)->razao_social ?? '—', 32, '...') }}</span>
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
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('notas.show', $nota->id) }}"
                                       class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50">Visualizar</a>
                                    <a href="{{ route('nfse.danfse.pdf', $nota->id) }}" target="_blank" rel="noopener"
                                       class="inline-flex items-center px-3 py-1 rounded-md bg-green-600 text-xs font-semibold text-white hover:bg-green-700">PDF</a>
                                    <a href="{{ route('notas.visualizar-xml', $nota->id) }}"
                                       class="inline-flex items-center px-3 py-1 rounded-md bg-teal-600 text-xs font-semibold text-white hover:bg-teal-700">XML</a>
                                    @if (!empty($nota->dados_emissao))
                                        <a href="{{ route('notas.duplicar', base64_encode($nota->id)) }}"
                                           class="inline-flex items-center px-3 py-1 rounded-md bg-blue-600 text-xs font-semibold text-white hover:bg-blue-700">Duplicar</a>
                                    @endif

                                    @unless ($cancelada)
                                        @if ($nota->can_cancel && $provedor == 'nacional')
                                            <a href="{{ route('notas.adn-cancelar', $nota->id) }}"
                                               class="inline-flex items-center px-3 py-1 rounded-md border border-red-600 text-xs font-semibold text-red-700 hover:bg-red-50">Cancelar</a>
                                        @elseif ($nota->can_cancel && $provedor == 'issnet')
                                            <span class="inline-flex items-center px-3 py-1 text-xs text-gray-400" style="cursor: help;" title="Esta nota só pode ser cancelada diretamente no portal ISSNET">Cancelar no ISSNET</span>
                                        @else
                                            <span class="inline-flex items-center px-3 py-1 text-xs text-gray-400" style="cursor: help;" title="Cancelamento indisponível para esta nota">Sem cancelamento</span>
                                        @endif
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5">
                {!! $notas->links('pagination') !!}
            </div>
        @else
            <div class="flex flex-col items-center justify-center px-4 py-16 text-center">
                <div class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
                </div>
                <p class="text-base font-semibold text-gray-700">Nenhuma nota encontrada</p>
                <p class="mt-1 text-sm text-gray-500">Não há notas emitidas de {{ $periodo }}{{ $temTomador ? ' para o tomador selecionado' : '' }}.</p>
                <a href="{{ route('tomadores.selecionar-tomador') }}"
                   class="mt-4 inline-flex items-center px-5 py-2 rounded-lg bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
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
