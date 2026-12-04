<x-area-admin-layout title="Atividades da Empresa">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <a href="{{ $empresaId ? route('admin.empresas.edit', $empresaId) : route('admin.empresas.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                Voltar para a empresa
            </a>
            <h1 class="mt-2 text-2xl font-bold text-gray-800">Atividades no município</h1>
            <p class="mt-1 text-sm text-gray-500">
                @if ($empresa)
                    Códigos de tributação municipal (LC 116) de <span class="font-semibold text-gray-700">{{ $empresa->razao_social ?: $empresa->nome_fantasia }}</span> · {{ $empresa->cpf_cnpj_fmt }}
                @else
                    Empresa não encontrada.
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center">
            @if ($empresaId)
                <a href="{{ route('admin.empresa-cnaes.index', ['empresa-id' => $empresaId]) }}"
                   class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    CNAEs
                </a>
                <a href="{{ route('admin.codtrimun-codtribnac.index', $empresaId) }}"
                   class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Correlação de códigos
                </a>
            @endif
            <a href="{{ route('admin.empresa-atividades.create', ['empresa-id' => $empresaId]) }}"
               class="inline-flex items-center px-4 py-2 mb-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                Nova atividade
            </a>
        </div>
    </div>

    @include('components.mensagens')

    <div class="bg-white rounded-lg shadow-xs">
        @if ($atividades->count())
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Código</th>
                            <th class="px-5 py-3">Descrição</th>
                            <th class="px-5 py-3">Vigência</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($atividades as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold bg-yellow-100 text-yellow-800">{{ $item->codigo_atividade }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="block truncate" style="max-width: 32rem;" title="{{ trim($item->descricao_atividade) }}">{{ trim($item->descricao_atividade) }}</span>
                                </td>
                                <td class="px-5 py-3 text-xs text-gray-600">
                                    @if ($item->vigencia_inicial || $item->vigencia_final)
                                        {{ $item->vigencia_inicial ? \Carbon\Carbon::parse($item->vigencia_inicial)->format('d/m/Y') : '...' }}
                                        até
                                        {{ $item->vigencia_final ? \Carbon\Carbon::parse($item->vigencia_final)->format('d/m/Y') : 'atual' }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('admin.empresa-atividades.edit', $item->id) }}"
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
            @if ($atividades->hasPages())
                <div class="px-5 py-3 border-t">
                    {!! $atividades->links('pagination') !!}
                </div>
            @endif
        @else
            <div class="flex flex-col items-center justify-center py-16 px-4 text-center">
                <div class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><rect width="20" height="14" x="2" y="7" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                </div>
                <h3 class="text-base font-semibold text-gray-800">Nenhuma atividade cadastrada</h3>
                <p class="mt-1 max-w-md text-sm text-gray-500">As atividades da LC 116 são sincronizadas a partir dos CNAEs ao salvar a empresa. Você também pode cadastrá-las manualmente.</p>
                <a href="{{ route('admin.empresa-atividades.create', ['empresa-id' => $empresaId]) }}"
                   class="inline-flex items-center px-4 py-2 mt-5 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                    Nova atividade
                </a>
            </div>
        @endif
    </div>
</div>
</x-area-admin-layout>
