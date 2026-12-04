<x-area-admin-layout title="Empresas por Cidade/Estado">
@php
    $hoje = \Carbon\Carbon::now();
    $semEmissao = $resultado->whereNull('ultima_emissao')->sum('total');
@endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <a href="{{ route('admin.empresas.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                Voltar para empresas
            </a>
            <h1 class="mt-2 text-2xl font-bold text-gray-800">Empresas por cidade/estado</h1>
            <p class="mt-1 text-sm text-gray-500">Distribuição das empresas por município, ordenada pela emissão mais recente.</p>
        </div>
    </div>

    {{-- Indicadores --}}
    <div class="grid gap-4 md:grid-cols-3">
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-blue-100 text-blue-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Total de empresas</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $totalGeral }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-green-100 text-green-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Municípios</p>
                <p class="text-xl font-bold text-gray-800">{{ $resultado->count() }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-orange-100 text-orange-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Empresas em municípios sem emissão</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $semEmissao }}</p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-xs">
        @if ($resultado->count())
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Município</th>
                            <th class="px-5 py-3">UF</th>
                            <th class="px-5 py-3 text-right">Empresas</th>
                            <th class="px-5 py-3">Última emissão</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($resultado as $lista)
                            @php $ultima = $lista->ultima_emissao ? \Carbon\Carbon::parse($lista->ultima_emissao) : null; @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3 font-medium text-gray-800">{{ $lista->municipio ?: 'Município não informado' }}</td>
                                <td class="px-5 py-3">
                                    @if ($lista->sigla)
                                        <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold bg-gray-100 text-gray-700">{{ $lista->sigla }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right font-semibold text-gray-800">{{ (int) $lista->total }}</td>
                                <td class="px-5 py-3">
                                    @if ($ultima)
                                        <span class="block text-gray-800">{{ $ultima->format('d/m/Y H:i:s') }}</span>
                                        <span class="block text-xs text-gray-500">{{ $ultima->locale('pt_BR')->diffForHumans($hoje) }}</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-700">Nenhuma emissão</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    @if ($lista->cidade_id)
                                        <a href="{{ route('admin.empresas.index', ['cidade_id' => $lista->cidade_id]) }}"
                                           class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                            Ver empresas
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="text-sm font-semibold text-gray-800 border-t bg-gray-50">
                            <td class="px-5 py-3" colspan="2">Total geral</td>
                            <td class="px-5 py-3 text-right">{{ (int) $totalGeral }}</td>
                            <td class="px-5 py-3" colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @else
            <div class="flex flex-col items-center justify-center py-16 px-4 text-center">
                <h3 class="text-base font-semibold text-gray-800">Nenhuma empresa cadastrada</h3>
            </div>
        @endif
    </div>
</div>
</x-area-admin-layout>
