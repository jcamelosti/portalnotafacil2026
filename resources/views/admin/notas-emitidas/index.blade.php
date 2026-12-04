<x-area-admin-layout title="Notas Emitidas">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <h1 class="text-2xl font-bold text-gray-800">Notas emitidas</h1>
            <p class="mt-1 text-sm text-gray-500">NFS-e emitidas pelas empresas do portal.</p>
        </div>
        <div class="flex flex-wrap items-center">
            <a href="{{ route('admin.erros-sistema') }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Erros de emissão
            </a>
            <a href="{{ route('admin.validacoes-xml-sistema') }}"
               class="inline-flex items-center px-4 py-2 mb-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Validações
            </a>
        </div>
    </div>

    @include('components.mensagens')

    {{-- Indicadores (conjunto filtrado) --}}
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="p-3 mr-4 rounded-full bg-blue-100 text-blue-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-600">Notas</p>
                <p class="text-lg font-semibold text-gray-700">{{ number_format($resumo->total, 0, ',', '.') }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="p-3 mr-4 rounded-full bg-green-100 text-green-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-600">Valor emitido</p>
                <p class="text-lg font-semibold text-gray-700">R$ {{ number_format($resumo->valor_normais, 2, ',', '.') }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="p-3 mr-4 rounded-full bg-red-100 text-red-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-600">Canceladas</p>
                <p class="text-lg font-semibold text-gray-700">{{ number_format($resumo->canceladas, 0, ',', '.') }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="p-3 mr-4 rounded-full bg-purple-100 text-purple-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-600">Empresas emissoras</p>
                <p class="text-lg font-semibold text-gray-700">{{ number_format($resumo->empresas, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    {{-- Filtros --}}
    <div class="bg-white rounded-lg shadow-xs px-5 py-4">
        {!! Form::open(['route' => 'admin.notas.index', 'method' => 'GET']) !!}
            <div class="grid md:grid-cols-12 gap-4 items-end">
                <label class="block text-sm md:col-span-4">
                    <span class="font-medium text-gray-700">Empresa</span>
                    {!! Form::select('empresa_id', $empresasList, $pesquisa['empresa_id'] ?? null, ['id' => 'empresa_filtro', 'class' => 'block w-full mt-1 text-sm form-select']) !!}
                </label>
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Situação</span>
                    {!! Form::select('situacao', ['' => 'Todas', 'normal' => 'Normais', 'cancelada' => 'Canceladas'], $pesquisa['situacao'] ?? '', ['class' => 'block w-full mt-1 text-sm form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue']) !!}
                </label>
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Emitidas de</span>
                    <input type="date" name="data_inicial" value="{{ $pesquisa['data_inicial'] ?? '' }}"
                           class="block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue">
                </label>
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">até</span>
                    <input type="date" name="data_final" value="{{ $pesquisa['data_final'] ?? '' }}"
                           class="block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue">
                </label>
                <div class="flex md:col-span-2">
                    <button type="submit" class="flex-1 inline-flex items-center justify-center px-4 py-2 rounded-lg bg-gray-800 text-sm font-semibold text-white hover:bg-gray-700">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        Filtrar
                    </button>
                    @if (array_filter($pesquisa ?? [], fn ($v) => $v !== null && $v !== ''))
                        <a href="{{ route('admin.notas.index') }}" class="ml-2 inline-flex items-center px-3 py-2 rounded-lg border border-gray-300 bg-white text-sm text-gray-700 hover:bg-gray-50">Limpar</a>
                    @endif
                </div>
            </div>
        {!! Form::close() !!}
    </div>

    {{-- Listagem --}}
    <div class="bg-white rounded-lg shadow-xs">
        <div class="px-5 py-3 border-b border-gray-100">
            <h2 class="text-sm font-semibold text-gray-700">{{ $notas->total() }} nota(s) encontrada(s)</h2>
        </div>

        @if ($notas->count())
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Nota</th>
                            <th class="px-5 py-3">Prestador</th>
                            <th class="px-5 py-3">Tomador</th>
                            <th class="px-5 py-3 text-right">Valor</th>
                            <th class="px-5 py-3">Situação</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($notas as $nota)
                            @php $cancelada = (int) $nota->cancelada === 1; @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <p class="font-semibold text-gray-800">{{ $nota->num_nfse ?: '-' }}</p>
                                    <p class="text-xs text-gray-500">{{ optional($nota->created_at)->format('d/m/Y H:i') }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($nota->empresa)
                                        <a href="{{ route('admin.empresas.edit', $nota->empresa_id) }}" class="block font-medium text-gray-800 truncate hover:text-blue-600" style="max-width: 16rem;" title="{{ $nota->empresa->razao_social }}">
                                            {{ $nota->empresa->razao_social ?: $nota->empresa->nome_fantasia }}
                                        </a>
                                        <p class="text-xs text-gray-500">{{ $nota->empresa->cpf_cnpj_fmt }}</p>
                                    @else
                                        <span class="text-xs text-gray-500">Empresa #{{ $nota->empresa_id }} não encontrada</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($nota->tomador)
                                        <span class="block truncate" style="max-width: 16rem;" title="{{ $nota->tomador->razao_social }}">{{ $nota->tomador->razao_social }}</span>
                                        <p class="text-xs text-gray-500">{{ $nota->tomador->cpf_cnpj_fmt }}</p>
                                    @else
                                        <span class="text-xs text-gray-500">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right font-semibold {{ $cancelada ? 'text-gray-400 line-through' : 'text-gray-800' }}">
                                    R$ {{ number_format((float) $nota->valor, 2, ',', '.') }}
                                </td>
                                <td class="px-5 py-3">
                                    @if ($cancelada)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-red-500"></span>Cancelada
                                        </span>
                                        @if ($nota->data_cancelamento)
                                            <p class="mt-1 text-xs text-gray-500">em {{ $nota->data_cancelamento->format('d/m/Y') }}</p>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Normal
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a target="_blank" rel="noopener" href="{{ route('nfse.danfse.pdf', $nota->id) }}"
                                       class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                                        DANFSe
                                    </a>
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
                <p class="mt-1 text-sm text-gray-500">Ajuste os filtros ou limpe a pesquisa.</p>
            </div>
        @endif
    </div>
</div>

@include('empresas._tom-select', ['seletores' => ['#empresa_filtro']])
</x-area-admin-layout>
