<x-area-cliente-layout title="Notas Tomadas">
@php
    $nomeEmpresa = optional($empresa)->razao_social ?: optional($empresa)->nome_fantasia;
    $filtroAtivo = request()->filled('data_inicio') || request()->filled('data_fim');
@endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <h1 class="text-2xl font-bold text-gray-800">Notas tomadas e prestadas</h1>
            <p class="mt-1 text-sm text-gray-500">
                NFS-e obtidas no Ambiente Nacional (DF-e) para
                <span class="font-semibold text-gray-700">{{ $nomeEmpresa }}</span>
            </p>
        </div>
        <div class="flex flex-wrap items-center">
            <a href="{{ route('servicos-tomados.selecionar-empresa') }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m16 3 4 4-4 4"/><path d="M20 7H4"/><path d="m8 21-4-4 4-4"/><path d="M4 17h16"/></svg>
                Trocar empresa
            </a>
            <a href="{{ route('servicos-tomados.sincronizar') }}"
               x-data="{ enviando: false }" x-on:click="enviando = true"
               class="inline-flex items-center px-4 py-2 mb-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                <span x-show="!enviando">Sincronizar notas</span>
                <span x-show="enviando" style="display: none;">Enviando para a fila...</span>
            </a>
        </div>
    </div>

    @include('components.mensagens')

    {{-- Indicadores do intervalo filtrado --}}
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-blue-100 text-blue-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Total de NFS-e</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->total }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-orange-100 text-orange-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Tomadas</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->recebidas }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-green-100 text-green-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Prestadas</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->emitidas }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-purple-100 text-purple-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><line x1="12" x2="12" y1="2" y2="22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Valor tomado</p>
                <p class="text-xl font-bold text-gray-800">R$ {{ number_format((float) $resumo->valor_recebidas, 2, ',', '.') }}</p>
            </div>
        </div>
    </div>

    {{-- Filtro --}}
    <div class="bg-white rounded-lg shadow-xs">
        <form method="GET" action="{{ route('servicos-tomados.index') }}" class="p-4 grid md:grid-cols-12 gap-4 items-end">
            <label class="block text-sm md:col-span-4">
                <span class="font-medium text-gray-700">Emissão de</span>
                <input type="date" name="data_inicio" value="{{ $data['data_inicio'] }}"
                       class="block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue">
            </label>
            <label class="block text-sm md:col-span-4">
                <span class="font-medium text-gray-700">Até</span>
                <input type="date" name="data_fim" value="{{ $data['data_fim'] }}"
                       class="block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue">
            </label>
            <div class="flex md:col-span-4">
                <button type="submit"
                        class="inline-flex items-center justify-center flex-1 px-4 py-2 rounded-lg bg-gray-800 text-sm font-semibold text-white hover:bg-gray-900">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    Filtrar
                </button>
                @if ($filtroAtivo)
                    <a href="{{ route('servicos-tomados.index') }}"
                       class="inline-flex items-center justify-center px-4 py-2 ml-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        Limpar
                    </a>
                @endif
            </div>
        </form>
        @unless ($filtroAtivo)
            <p class="px-4 pb-4 -mt-2 text-xs text-gray-500">Exibindo os últimos 30 dias.</p>
        @endunless
    </div>

    {{-- Períodos --}}
    <div class="bg-white rounded-lg shadow-xs">
        @if ($documentos->count())
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Competência</th>
                            <th class="px-5 py-3 text-center">NFS-e</th>
                            <th class="px-5 py-3">Tomadas</th>
                            <th class="px-5 py-3">Prestadas</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($documentos as $doc)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <a href="{{ route('servicos-tomados.listar-documentos-periodo', $doc->periodo) }}" class="flex items-center">
                                        <span class="flex-shrink-0 p-2 mr-3 rounded-full bg-blue-100 text-blue-600">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>
                                        </span>
                                        <span>
                                            <span class="block font-semibold text-gray-800">{{ Str::ucfirst($doc->mes_ano) }}</span>
                                            <span class="block text-xs text-gray-500">{{ $doc->periodo }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="px-5 py-3 text-center">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">{{ (int) $doc->total }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="font-semibold text-gray-800">{{ (int) $doc->recebidas }}</span>
                                    <span class="block text-xs text-gray-500">R$ {{ number_format((float) $doc->valor_recebidas, 2, ',', '.') }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="font-semibold text-gray-800">{{ (int) $doc->emitidas }}</span>
                                    <span class="block text-xs text-gray-500">R$ {{ number_format((float) $doc->valor_emitidas, 2, ',', '.') }}</span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('servicos-tomados.listar-documentos-periodo', $doc->periodo) }}"
                                       class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        Ver notas
                                    </a>
                                    <a href="{{ route('servicos-tomados.visualizar-xml-periodo', $doc->periodo) }}"
                                       title="Baixa um .zip com os XMLs do mês, separados em RECEBIDAS e EMITIDAS"
                                       class="inline-flex items-center px-3 py-1 ml-1 rounded-md bg-green-600 text-xs font-semibold text-white hover:bg-green-700">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                                        Baixar XMLs
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($documentos->hasPages())
                <div class="px-5 py-3 border-t">
                    {!! $documentos->links('pagination') !!}
                </div>
            @endif
        @else
            <div class="flex flex-col items-center justify-center py-16 px-4 text-center">
                <div class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 15h6"/></svg>
                </div>
                <h3 class="text-base font-semibold text-gray-800">Nenhuma nota encontrada no período</h3>
                <p class="mt-1 max-w-md text-sm text-gray-500">
                    Ajuste o intervalo de datas ou sincronize para buscar as NFS-e mais recentes no Ambiente Nacional.
                    A consulta roda em segundo plano e pode levar alguns minutos.
                </p>
                <a href="{{ route('servicos-tomados.sincronizar') }}"
                   class="inline-flex items-center px-4 py-2 mt-5 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                    Sincronizar notas
                </a>
            </div>
        @endif
    </div>
</div>
</x-area-cliente-layout>
