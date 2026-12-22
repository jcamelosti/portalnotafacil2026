@php
    // Compartilhada com o admin: admin.empresas.* inclui esta view com $rp = 'admin.' e o layout do admin.
    $rp = $rp ?? '';
    $layout = $layout ?? 'area-cliente-layout';
@endphp
<x-dynamic-component :component="$layout" title="Correlação Cód. Trib. Municipal x Nacional">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <a href="{{ route($rp.'empresas.edit', $empresa->id) }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                Voltar para a empresa
            </a>
            <h1 class="mt-2 text-2xl font-bold text-gray-800">Correlação de códigos de tributação</h1>
            <p class="mt-1 text-sm text-gray-500">
                Código municipal x código nacional de
                <span class="font-semibold text-gray-700">{{ $empresa->razao_social ?: $empresa->nome_fantasia }}</span>
                · {{ $empresa->cpf_cnpj_fmt }}
            </p>
        </div>
        <div class="flex flex-wrap items-center">
            <a href="{{ route($rp.'empresa-nbs.index', $empresa) }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/></svg>
                Cadastro de NBS
            </a>
            <a href="{{ route($rp.'codtrimun-codtribnac.create', $empresa) }}"
               class="inline-flex items-center px-4 py-2 mb-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                Nova correlação
            </a>
        </div>
    </div>

    @include('components.mensagens')

    <div class="flex items-start p-4 rounded-lg bg-blue-50 text-sm text-blue-800">
        <svg class="flex-shrink-0 w-5 h-5 mr-3 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
        <p>
            Cada atividade do município precisa de um código de tributação nacional (6 dígitos) e da alíquota de ISS para emitir a NFS-e Nacional.
            Ao cadastrar uma correlação, os NBS ligados ao código nacional são incluídos automaticamente no
            <a href="{{ route($rp.'empresa-nbs.index', $empresa) }}" class="font-semibold underline">cadastro de NBS</a>.
        </p>
    </div>

    <div class="bg-white rounded-lg shadow-xs">
        @if ($codTribs->count())
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Cód. trib. municipal</th>
                            <th class="px-5 py-3">Cód. trib. nacional</th>
                            <th class="px-5 py-3 text-right">Alíquota</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($codTribs as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold bg-yellow-100 text-yellow-800">{{ $item->cTribMun }}</span>
                                    <span class="block mt-1 text-xs text-gray-500 truncate" style="max-width: 24rem;" title="{{ trim($item->xTribMun) }}">{{ trim($item->xTribMun) ?: '-' }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold bg-blue-100 text-blue-700">{{ $item->cTribNac }}</span>
                                    <span class="block mt-1 text-xs text-gray-500 truncate" style="max-width: 24rem;" title="{{ trim($item->xTribNac) }}">{{ trim($item->xTribNac) ?: '-' }}</span>
                                </td>
                                <td class="px-5 py-3 text-right font-semibold text-gray-800">{{ number_format((float) $item->aliquota, 2, ',', '.') }}%</td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route($rp.'codtrimun-codtribnac.edit', ['empresa' => $empresa, 'correlacaoTribMunTribNac' => $item]) }}"
                                       class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                        Editar
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($codTribs->hasPages())
                <div class="px-5 py-3 border-t">
                    {!! $codTribs->links('pagination') !!}
                </div>
            @endif
        @else
            <div class="flex flex-col items-center justify-center py-16 px-4 text-center">
                <div class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/></svg>
                </div>
                <h3 class="text-base font-semibold text-gray-800">Nenhuma correlação cadastrada</h3>
                <p class="mt-1 max-w-md text-sm text-gray-500">Cadastre a correlação de cada atividade municipal para a empresa emitir pela NFS-e Nacional.</p>
                <a href="{{ route($rp.'codtrimun-codtribnac.create', $empresa) }}"
                   class="inline-flex items-center px-4 py-2 mt-5 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                    Nova correlação
                </a>
            </div>
        @endif
    </div>
</div>
</x-dynamic-component>
