<x-area-cliente-layout title="Emissão/Consulta de Notas">
{{--
    Seleção da empresa emissora (EmpresasController@selecionarEmpresa).
    Cada linha envia POST com empresa_id para a mesma rota; o controller valida acesso
    (próprias ou compartilhadas autorizadas) e licença ativa, como antes.
--}}
@php
    $hoje = \Carbon\Carbon::today();
    $userId = auth()->id();
    $estaAtiva = fn ($e) => $e->validade_licenca && \Carbon\Carbon::parse($e->validade_licenca)->gte($hoje);
    $ativas = $empresas->filter($estaAtiva)->count();
    // Selecionáveis (licença ativa) primeiro; dentro de cada grupo, a ordem alfabética do controller
    $empresas = $empresas->sortBy(fn ($e) => $estaAtiva($e) ? 0 : 1, SORT_REGULAR)->values();
@endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <h1 class="text-2xl font-bold text-gray-800">Selecionar empresa emissora</h1>
            <p class="mt-1 text-sm text-gray-500">Escolha a empresa para emitir e consultar notas fiscais de serviço.</p>
        </div>
        <div class="flex flex-wrap items-center">
            <a href="{{ route('empresas.index') }}"
               class="inline-flex items-center px-4 py-2 mb-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/></svg>
                Minhas empresas
            </a>
        </div>
    </div>

    @include('components.mensagens')

    {{-- Pesquisa --}}
    <div class="bg-white rounded-lg shadow-xs p-4">
        <label class="block text-sm font-medium text-gray-700" for="busca_empresa">Buscar empresa</label>
        <input type="search" id="busca_empresa" autocomplete="off" autofocus
               placeholder="Digite o CNPJ/CPF ou a razão social"
               class="block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue">
    </div>

    {{-- Listagem --}}
    <div class="bg-white rounded-lg shadow-xs overflow-hidden">
        <div class="px-5 py-3 border-b text-sm text-gray-500">
            {{ $empresas->count() }} {{ $empresas->count() === 1 ? 'empresa' : 'empresas' }}
            · {{ $ativas }} com licença ativa
        </div>
        <div class="w-full overflow-x-auto">
            <table class="w-full whitespace-no-wrap">
                <thead>
                    <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                        <th class="px-5 py-3">Empresa</th>
                        <th class="px-5 py-3">Vínculo</th>
                        <th class="px-5 py-3">Licença</th>
                        <th class="px-5 py-3 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y text-sm text-gray-700" id="lista_empresas">
                    @foreach ($empresas as $item)
                        @php
                            $validade = $item->validade_licenca ? \Carbon\Carbon::parse($item->validade_licenca) : null;
                            $licencaAtiva = $validade && $validade->gte($hoje);
                            $propria = (int) $item->user_id === (int) $userId;
                            $nome = $item->razao_social ?: $item->nome_fantasia;
                            $busca = mb_strtolower($nome . ' ' . $item->nome_fantasia . ' ' . $item->cpf_cnpj . ' ' . preg_replace('/\D/', '', (string) $item->cpf_cnpj));
                        @endphp
                        <tr class="hover:bg-gray-50" data-busca="{{ $busca }}">
                            <td class="px-5 py-3">
                                <div class="flex items-center">
                                    <span class="flex-shrink-0 flex items-center justify-center w-10 h-10 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">
                                        {{ mb_strtoupper(mb_substr($nome ?: '?', 0, 1)) }}
                                    </span>
                                    <div>
                                        <span class="block font-semibold text-gray-800 truncate" style="max-width: 24rem;" title="{{ $nome }}">{{ $nome }}</span>
                                        <span class="block text-xs text-gray-500">{{ $item->cpf_cnpj_fmt }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                @if ($propria)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">Própria</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">Compartilhada</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                @if ($licencaAtiva)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                        <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Ativa
                                    </span>
                                    <span class="block mt-1 text-xs text-gray-500">até {{ $validade->format('d/m/Y') }}</span>
                                @elseif ($validade)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                        <span class="w-2 h-2 mr-1 rounded-full bg-red-500"></span>Vencida
                                    </span>
                                    <span class="block mt-1 text-xs text-gray-500">em {{ $validade->format('d/m/Y') }}</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                        <span class="w-2 h-2 mr-1 rounded-full bg-red-500"></span>Sem licença
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end">
                                    @if ($licencaAtiva)
                                        {!! Form::open(['route' => 'empresas.selecionar-empresa', 'method' => 'POST']) !!}
                                            <input type="hidden" name="empresa_id" value="{{ $item->id }}">
                                            <button type="submit"
                                                    class="inline-flex items-center px-4 py-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                                                Selecionar
                                                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                            </button>
                                        {!! Form::close() !!}
                                    @elseif ($propria)
                                        <a href="{{ route('licenca.renovacao', ['id' => $item->id]) }}"
                                           class="inline-flex items-center px-4 py-2 rounded-lg border border-red-600 bg-white text-sm font-semibold text-red-600 hover:bg-red-600 hover:text-white transition">
                                            Renovar licença
                                        </a>
                                    @else
                                        <span class="text-xs text-gray-500" style="cursor: help;" title="A licença de empresa compartilhada só pode ser renovada pelo responsável.">Licença inativa: fale com o responsável</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    <tr id="sem_resultado" style="display: none;">
                        <td colspan="4" class="px-5 py-10 text-center text-sm text-gray-500">Nenhuma empresa corresponde à busca.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

@section('jquery')
<script>
    // Filtro local da lista (sem requisição): compara com data-busca de cada linha.
    (function () {
        var campo = document.getElementById('busca_empresa');
        var linhas = document.querySelectorAll('#lista_empresas tr[data-busca]');
        var vazio = document.getElementById('sem_resultado');
        if (!campo) return;
        campo.addEventListener('input', function () {
            var termo = campo.value.trim().toLowerCase();
            var termoNum = termo.replace(/\D/g, '');
            var visiveis = 0;
            linhas.forEach(function (tr) {
                var alvo = tr.getAttribute('data-busca');
                var ok = !termo || alvo.indexOf(termo) !== -1 || (termoNum.length > 2 && alvo.indexOf(termoNum) !== -1);
                tr.style.display = ok ? '' : 'none';
                if (ok) visiveis++;
            });
            vazio.style.display = visiveis ? 'none' : '';
        });
    })();
</script>
@endsection
</x-area-cliente-layout>
