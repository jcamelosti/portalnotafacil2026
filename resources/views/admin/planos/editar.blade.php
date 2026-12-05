<x-area-admin-layout title="Edição de Plano">
@php
    $variacoesVisiveis = $variacoes->where('exibir_site', 1)->count();
@endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">
    {{-- Cabeçalho --}}
    <div>
        <a href="{{ route('admin.planos.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para planos
        </a>
        <div class="flex flex-wrap items-center mt-2">
            <h1 class="text-2xl font-bold text-gray-800 mr-3">{{ $plano->plano_nome }}</h1>
            @if ($plano->emitir_nfse)
                <span class="inline-flex items-center px-2 py-1 mr-2 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">NFS-e</span>
            @endif
            @if ($plano->consulta_dfe)
                <span class="inline-flex items-center px-2 py-1 mr-2 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">DF-e</span>
            @endif
            @if ($plano->exibir_site)
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">Site</span>
            @endif
        </div>
        <p class="mt-1 text-sm text-gray-500">
            #{{ $plano->id }} · {{ $variacoes->count() }} {{ $variacoes->count() == 1 ? 'variação' : 'variações' }} ({{ $variacoesVisiveis }} visíveis)
            · {{ $empresasAtivas }} {{ $empresasAtivas == 1 ? 'empresa ativa' : 'empresas ativas' }}
        </p>
    </div>

    {{-- Atalhos --}}
    <div class="bg-white rounded-lg shadow-xs px-5 py-4">
        <p class="mb-3 text-xs font-semibold uppercase text-gray-500">Cadastros do plano</p>
        <div class="flex flex-wrap items-center">
            <a href="#variacoes"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>
                Variações
            </a>
            <a href="{{ route('admin.planos.variacoes.create', $plano) }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                Nova variação
            </a>
            <a href="{{ route('admin.licencas.index', ['plano_id' => $plano->id]) }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                Licenças deste plano
            </a>
        </div>
    </div>

    {{-- Pendência: plano em uso sem variação visível --}}
    @if ($empresasAtivas > 0 && $variacoesVisiveis == 0)
        <div class="flex items-start p-4 bg-yellow-50 border-l-4 border-yellow-500 rounded-lg shadow-xs" role="alert">
            <svg class="flex-shrink-0 w-5 h-5 mt-1 mr-3 text-yellow-600" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
            <div>
                <p class="font-semibold text-yellow-900">Plano sem opção de renovação</p>
                <p class="mt-1 text-sm text-yellow-800">Há empresas ativas neste plano e nenhuma variação visível: a renovação de licença dessas empresas não terá opções. Cadastre ou exiba uma variação.</p>
            </div>
        </div>
    @endif

    {!! Form::model($plano, ['route' => ['admin.planos.update', $plano], 'class' => 'w-full']) !!}
        @method('PUT')
        @include('admin.planos._form')
    {!! Form::close() !!}

    {{-- Variações (fora do form do plano: cada exclusão tem o seu próprio form) --}}
    <section id="variacoes" class="bg-white rounded-lg shadow-xs">
        <header class="flex flex-wrap items-center justify-between px-5 py-4 border-b border-gray-100">
            <div class="flex items-center mr-4">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">3</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Variações do plano</h2>
                    <p class="text-xs text-gray-500">Períodos de vigência e valores oferecidos na renovação da licença</p>
                </div>
            </div>
            <a href="{{ route('admin.planos.variacoes.create', $plano) }}"
               class="inline-flex items-center px-4 py-2 my-1 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                Nova variação
            </a>
        </header>


        @if ($variacoes->count())
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Descrição</th>
                            <th class="px-5 py-3">Vigência</th>
                            <th class="px-5 py-3 text-right">Valor</th>
                            <th class="px-5 py-3 text-right">Equivale/mês</th>
                            <th class="px-5 py-3">Renovação</th>
                            <th class="px-5 py-3 text-right">Faturas</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($variacoes as $item)
                            @php $meses = max(1, (int) round($item->fator_vigencia / 30)); @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3 font-semibold text-gray-800">{{ $item->descricao }}</td>
                                <td class="px-5 py-3">
                                    {{ $item->fator_vigencia }} dias
                                    @unless (array_key_exists($item->fator_vigencia, \App\Models\PlanoVariacao::VIGENCIAS_PADRAO))
                                        <span class="inline-flex items-center px-2 py-1 ml-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">personalizada</span>
                                    @endunless
                                </td>
                                <td class="px-5 py-3 text-right font-semibold">R$ {{ number_format($item->valor, 2, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right text-gray-600">R$ {{ number_format($item->valor / $meses, 2, ',', '.') }}</td>
                                <td class="px-5 py-3">
                                    @if ($item->exibir_site)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Visível
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-gray-400"></span>Oculta
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right text-gray-600">{{ $item->fatura_itens_count }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end">
                                        <a href="{{ route('admin.planos.variacoes.edit', [$plano, $item]) }}"
                                           class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            Editar
                                        </a>
                                        {!! Form::open(['route' => ['admin.planos.variacoes.destroy', $plano, $item], 'method' => 'DELETE', 'class' => 'ml-2',
                                            'onsubmit' => "return confirm('Excluir a variação " . addslashes($item->descricao) . "? Faturas antigas continuarão exibindo-a.');"]) !!}
                                            <button type="submit" title="Excluir variação"
                                                    class="inline-flex items-center px-2 py-1 rounded-md border border-red-300 bg-white text-xs font-semibold text-red-600 hover:bg-red-50">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                            </button>
                                        {!! Form::close() !!}
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="px-5 py-3 border-t text-xs text-gray-500">
                Na renovação, o cliente vê apenas as variações visíveis, da menor para a maior vigência; a de menor vigência é a base do cálculo de desconto e economia.
                Alterar valores não afeta faturas já emitidas.
            </p>
        @else
            <div class="flex flex-col items-center justify-center py-16 px-4 text-center">
                <div class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>
                </div>
                <h3 class="text-base font-semibold text-gray-800">Nenhuma variação cadastrada</h3>
                <p class="mt-1 max-w-md text-sm text-gray-500">Cadastre ao menos uma variação (ex.: Mensal, 30 dias) para que o plano possa ser renovado.</p>
                <a href="{{ route('admin.planos.variacoes.create', $plano) }}"
                   class="inline-flex items-center px-4 py-2 mt-5 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                    Nova variação
                </a>
            </div>
        @endif
    </section>

    {{-- Zona de perigo --}}
    <div class="flex flex-wrap items-center justify-between p-5 bg-white border border-red-200 rounded-lg shadow-xs">
        <div class="mb-3 mr-4">
            <p class="font-semibold text-red-700">Zona de perigo</p>
            @if ($totalEmpresasVinculadas > 0)
                <p class="mt-1 text-sm text-gray-600">Este plano não pode ser excluído: há {{ $totalEmpresasVinculadas }} empresa(s) vinculada(s), incluindo excluídas. Altere o plano dessas empresas antes.</p>
            @else
                <p class="mt-1 text-sm text-gray-600">Excluir o plano também exclui as suas variações. Faturas e histórico de licenças continuam exibindo o nome.</p>
            @endif
        </div>
        @if ($totalEmpresasVinculadas == 0)
            {!! Form::open(['route' => ['admin.planos.destroy', $plano], 'method' => 'DELETE', 'class' => 'mb-3',
                'onsubmit' => "return confirm('Excluir o plano e todas as suas variações?');"]) !!}
                <button type="submit"
                        class="inline-flex items-center px-4 py-2 rounded-lg border border-red-600 bg-white text-sm font-semibold text-red-600 hover:bg-red-600 hover:text-white transition">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                    Excluir plano
                </button>
            {!! Form::close() !!}
        @endif
    </div>
</div>
</x-area-admin-layout>
