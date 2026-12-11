<x-area-admin-layout title="Tributação IBS/CBS">
@php
    $filtroAtivo = collect($filtros)->filter(fn ($valor) => $valor !== '')->isNotEmpty();
    $nomeEmpresa = $empresa->razao_social ?: $empresa->nome_fantasia;
@endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <a href="{{ route('admin.empresas.edit', $empresa->id) }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                Voltar para a empresa
            </a>
            <h1 class="mt-2 text-2xl font-bold text-gray-800">Tributação IBS/CBS</h1>
            <p class="mt-1 text-sm text-gray-500">
                CST, classificação tributária, NBS e indicador de operação usados nas notas de
                <span class="font-semibold text-gray-700">{{ $nomeEmpresa }}</span>
                · {{ $empresa->cpf_cnpj_fmt }}
            </p>
        </div>
        <div class="flex flex-wrap items-center">
            <a href="{{ route('admin.empresa-nbs.index', $empresa) }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/></svg>
                Cadastro de NBS
            </a>
            <a href="{{ route('admin.empresas.tributacoes.create', $empresa) }}"
               class="inline-flex items-center px-4 py-2 mb-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                Adicionar tributação
            </a>
        </div>
    </div>

    @include('components.mensagens')

    {{-- Indicadores (todas as tributações da empresa) --}}
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-blue-100 text-blue-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 2v20l3-2 3 2 3-2 3 2 3-2 1 .7V2l-1 .7-3-2-3 2-3-2-3 2-3-2z"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="M8 16h5"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Cadastradas</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->total }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-green-100 text-green-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Ativas</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->ativas }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-indigo-100 text-indigo-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Vigentes hoje</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->vigentes }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-red-100 text-red-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Inativas</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->inativas }}</p>
            </div>
        </div>
    </div>

    {{-- Pesquisa --}}
    <div class="bg-white rounded-lg shadow-xs">
        {!! Form::open(['route' => ['admin.empresas.tributacoes.index', $empresa], 'method' => 'GET', 'class' => 'p-4 grid md:grid-cols-12 gap-4 items-end']) !!}
            <div class="md:col-span-6">
                <label class="block text-sm font-medium text-gray-700" for="cst_filtro">CST IBS/CBS</label>
                {!! Form::select('cst_ibs_cbs_id', ['' => 'Todos'] + $cstList, $filtros['cst_ibs_cbs_id'], ['id' => 'cst_filtro', 'class' => 'block w-full mt-1 text-sm form-select']) !!}
            </div>
            <div class="md:col-span-3">
                <label class="block text-sm font-medium text-gray-700" for="status_filtro">Status</label>
                {!! Form::select('status', ['' => 'Todos', 'vigente' => 'Vigente hoje', '1' => 'Ativa', '0' => 'Inativa'], $filtros['status'], ['id' => 'status_filtro', 'class' => 'block w-full mt-1 text-sm form-select']) !!}
            </div>
            <div class="flex md:col-span-3">
                <button type="submit"
                        class="inline-flex items-center justify-center flex-1 px-4 py-2 rounded-lg bg-gray-800 text-sm font-semibold text-white hover:bg-gray-900">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    Pesquisar
                </button>
                @if ($filtroAtivo)
                    <a href="{{ route('admin.empresas.tributacoes.index', $empresa) }}"
                       class="inline-flex items-center justify-center px-4 py-2 ml-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        Limpar
                    </a>
                @endif
            </div>
        {!! Form::close() !!}
    </div>

    {{-- Listagem --}}
    <div class="bg-white rounded-lg shadow-xs overflow-hidden">
        @if ($tributacoes->count())
            <div class="px-5 py-3 border-b text-sm text-gray-500">
                {{ $tributacoes->total() }} {{ $tributacoes->total() === 1 ? 'tributação encontrada' : 'tributações encontradas' }}
            </div>
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">CST / Classificação</th>
                            <th class="px-5 py-3">Serviço</th>
                            <th class="px-5 py-3">Indicador de operação</th>
                            <th class="px-5 py-3">Vigência</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($tributacoes as $item)
                            @php
                                $cst = $item->cstIbsCbs;
                                $classificacao = $item->classificacaoTributaria;
                                $indicador = $item->indicadorOperacao;
                                $nbs = $item->empresaNbs;
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <div class="flex items-center">
                                        <span class="flex-shrink-0 flex items-center justify-center w-10 h-10 mr-3 rounded-full bg-blue-100 text-blue-700 text-xs font-bold">
                                            {{ optional($cst)->codigo ?? '?' }}
                                        </span>
                                        <div>
                                            <a href="{{ route('admin.empresas.tributacoes.edit', [$empresa, $item]) }}"
                                               class="block font-semibold text-gray-800 hover:text-blue-700 truncate" style="max-width: 20rem;" title="{{ optional($cst)->descricao }}">
                                                {{ optional($cst)->descricao ?? 'CST não encontrado' }}
                                            </a>
                                            <span class="block text-xs text-gray-500 truncate" style="max-width: 20rem;" title="{{ optional($classificacao)->descricao }}">
                                                #{{ $item->id }} · cClassTrib {{ optional($classificacao)->codigo ?? '-' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700" title="{{ optional($nbs)->descricao }}">NBS {{ optional($nbs)->codigo ?? '-' }}</span>
                                    <span class="block mt-1 text-xs text-gray-500">
                                        cTribNac {{ $item->c_trib_nac ?: '-' }} · cTribMun {{ $item->c_trib_mun ?: '-' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-xs">
                                    @if ($indicador)
                                        <span class="block font-semibold text-gray-700">{{ $indicador->codigo }}</span>
                                        <span class="block text-gray-500 truncate" style="max-width: 18rem;" title="{{ $indicador->descricao }}">{{ $indicador->descricao }}</span>
                                    @else
                                        <span class="text-gray-400">Não informado</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-gray-600">
                                    {{ $item->vigencia_inicio ? $item->vigencia_inicio->format('d/m/Y') : 'Sem início' }}
                                    <span class="block">até {{ $item->vigencia_fim ? $item->vigencia_fim->format('d/m/Y') : 'sem fim' }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    @if (!$item->ativo)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-gray-400"></span>Inativa
                                        </span>
                                    @elseif ($item->vigenteEm())
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Vigente
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-yellow-500"></span>Fora da vigência
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end">
                                        <a href="{{ route('admin.empresas.tributacoes.edit', [$empresa, $item]) }}"
                                           class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            Editar
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($tributacoes->hasPages())
                <div class="px-5 py-3 border-t">
                    {!! $tributacoes->links('pagination') !!}
                </div>
            @endif
        @else
            <div class="flex flex-col items-center justify-center py-16 px-4 text-center">
                <div class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 2v20l3-2 3 2 3-2 3 2 3-2 1 .7V2l-1 .7-3-2-3 2-3-2-3 2-3-2z"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="M8 16h5"/></svg>
                </div>
                <h3 class="text-base font-semibold text-gray-800">Nenhuma tributação encontrada</h3>
                <p class="mt-1 max-w-md text-sm text-gray-500">
                    {{ $filtroAtivo ? 'Nenhuma tributação corresponde aos filtros informados.' : 'As tributações são gravadas automaticamente na emissão de notas. Você também pode cadastrá-las manualmente.' }}
                </p>
                @if ($filtroAtivo)
                    <a href="{{ route('admin.empresas.tributacoes.index', $empresa) }}"
                       class="inline-flex items-center px-4 py-2 mt-5 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        Limpar pesquisa
                    </a>
                @else
                    <a href="{{ route('admin.empresas.tributacoes.create', $empresa) }}"
                       class="inline-flex items-center px-4 py-2 mt-5 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                        Adicionar tributação
                    </a>
                @endif
            </div>
        @endif
    </div>
</div>
</x-area-admin-layout>
