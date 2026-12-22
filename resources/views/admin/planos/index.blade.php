<x-area-admin-layout title="Planos">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <h1 class="text-2xl font-bold text-gray-800">Planos</h1>
            <p class="mt-1 text-sm text-gray-500">Planos de licença, suas variações de período e valor e as empresas vinculadas.</p>
        </div>
        <div class="flex flex-wrap items-center">
            <a href="{{ route('admin.planos.create') }}"
               class="inline-flex items-center px-4 py-2 mb-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                Adicionar plano
            </a>
        </div>
    </div>

    @include('components.mensagens')

    {{-- Indicadores (todos os planos) --}}
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-blue-100 text-blue-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2 2 7l10 5 10-5-10-5z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Planos</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->planos }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-purple-100 text-purple-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Variações</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->variacoes }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-green-100 text-green-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Empresas com plano</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->empresas }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-red-100 text-red-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Sem variação visível</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->sem_variacao_visivel }}</p>
            </div>
        </div>
    </div>

    {{-- Listagem --}}
    <div class="bg-white rounded-lg shadow-xs">
        @if ($planos->count())
            <div class="px-5 py-3 border-b text-sm text-gray-500">
                {{ $planos->total() }} {{ $planos->total() === 1 ? 'plano encontrado' : 'planos encontrados' }}
            </div>
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Plano</th>
                            <th class="px-5 py-3">Variações</th>
                            <th class="px-5 py-3">Faixa de valores</th>
                            <th class="px-5 py-3">Empresas</th>
                            <th class="px-5 py-3">Funcionalidades</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($planos as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <div class="flex items-center">
                                        <span class="flex-shrink-0 flex items-center justify-center w-10 h-10 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">
                                            {{ mb_strtoupper(mb_substr($item->plano_nome ?: '?', 0, 1)) }}
                                        </span>
                                        <div>
                                            <a href="{{ route('admin.planos.edit', $item) }}" class="block font-semibold text-gray-800 hover:text-blue-700 truncate" style="max-width: 22rem;" title="{{ $item->plano_nome }}">
                                                {{ $item->plano_nome }}
                                            </a>
                                            <span class="block text-xs text-gray-500">#{{ $item->id }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($item->variacoes_count)
                                        <span class="text-gray-800">{{ $item->variacoes_count }}</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-red-500"></span>Nenhuma
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-gray-600">
                                    @if ($item->variacoes_count)
                                        R$ {{ number_format($item->variacoes_min_valor, 2, ',', '.') }}
                                        @if ($item->variacoes_max_valor != $item->variacoes_min_valor)
                                            <span class="block text-xs text-gray-500">até R$ {{ number_format($item->variacoes_max_valor, 2, ',', '.') }}</span>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($item->empresas_count)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>{{ $item->empresas_count }} {{ $item->empresas_count == 1 ? 'empresa' : 'empresas' }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-gray-400"></span>Sem empresas
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($item->emitir_nfse)
                                        <span class="inline-flex items-center px-2 py-1 mr-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">NFS-e</span>
                                    @endif
                                    @if ($item->consulta_dfe)
                                        <span class="inline-flex items-center px-2 py-1 mr-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">DF-e</span>
                                    @endif
                                    @if ($item->exibir_site)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">Site</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    {{-- flex: alinha os botões (inline-flex com e sem ícone desalinham pela baseline) --}}
                                    <div class="flex items-center justify-end">
                                        <a href="{{ route('admin.planos.edit', $item) }}"
                                           class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            Editar
                                        </a>
                                        <a href="{{ route('admin.planos.variacoes.create', $item) }}"
                                           class="inline-flex items-center px-3 py-1 ml-1 rounded-md bg-green-600 text-xs font-semibold text-white hover:bg-green-700">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                            Nova variação
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($planos->hasPages())
                <div class="px-5 py-3 border-t">
                    {!! $planos->links('pagination') !!}
                </div>
            @endif
        @else
            <div class="flex flex-col items-center justify-center py-16 px-4 text-center">
                <div class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2 2 7l10 5 10-5-10-5z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/></svg>
                </div>
                <h3 class="text-base font-semibold text-gray-800">Nenhum plano encontrado</h3>
                <p class="mt-1 max-w-md text-sm text-gray-500">Nenhum plano cadastrado até o momento.</p>
                <a href="{{ route('admin.planos.create') }}"
                   class="inline-flex items-center px-4 py-2 mt-5 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                    Adicionar plano
                </a>
            </div>
        @endif
    </div>
</div>
</x-area-admin-layout>
