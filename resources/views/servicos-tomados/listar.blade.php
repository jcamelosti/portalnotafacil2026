<x-area-cliente-layout title="Notas Tomadas">
@php
    $nomeEmpresa = optional($empresa)->razao_social ?: optional($empresa)->nome_fantasia;
@endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div>
        <a href="{{ route('servicos-tomados.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para os períodos
        </a>
        <div class="flex flex-wrap items-start justify-between mt-2">
            <div class="mb-3 mr-4">
                <h1 class="text-2xl font-bold text-gray-800">{{ Str::ucfirst($mesAno) }}</h1>
                <p class="mt-1 text-sm text-gray-500">
                    NFS-e tomadas e prestadas de <span class="font-semibold text-gray-700">{{ $nomeEmpresa }}</span>
                </p>
            </div>
            <div class="flex flex-wrap items-center">
                <a href="{{ route('servicos-tomados.selecionar-empresa') }}"
                   class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Trocar empresa
                </a>
                <a href="{{ route('servicos-tomados.sincronizar') }}"
                   class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                    Sincronizar
                </a>
                @if ($resumo->total > 0)
                    <a href="{{ route('servicos-tomados.visualizar-xml-periodo', $periodo) }}"
                       class="inline-flex items-center px-4 py-2 mb-2 rounded-lg bg-green-600 text-sm font-semibold text-white shadow-md hover:bg-green-700">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                        Baixar XMLs do mês
                    </a>
                @endif
            </div>
        </div>
    </div>

    @include('components.mensagens')

    {{-- Indicadores do mês --}}
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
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
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-purple-100 text-purple-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><line x1="12" x2="12" y1="2" y2="22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Valor tomado</p>
                <p class="text-xl font-bold text-gray-800">R$ {{ number_format((float) $resumo->valor_recebidas, 2, ',', '.') }}</p>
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
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-blue-100 text-blue-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><line x1="12" x2="12" y1="2" y2="22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Valor prestado</p>
                <p class="text-xl font-bold text-gray-800">R$ {{ number_format((float) $resumo->valor_emitidas, 2, ',', '.') }}</p>
            </div>
        </div>
    </div>

    {{-- Notas --}}
    <div class="bg-white rounded-lg shadow-xs">
        @if ($documentos->count())
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">NFS-e</th>
                            <th class="px-5 py-3">Tipo</th>
                            <th class="px-5 py-3">Contraparte</th>
                            <th class="px-5 py-3">Situação</th>
                            <th class="px-5 py-3 text-right">Valor</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($documentos as $doc)
                            @php
                                $dados = is_array($doc->dados) ? $doc->dados : [];
                                $tomada = $doc->tipo_nota === 'E';
                                // Na nota tomada, a contraparte é o prestador; na prestada, o tomador.
                                $contraparte = $tomada
                                    ? ($dados['prestador'] ?? [])
                                    : ($dados['tomador'] ?? []);
                                $nomeContraparte = $contraparte['nome'] ?? ($tomada ? $doc->razao_social : null);
                                $docContraparte = $contraparte['cnpj'] ?? ($tomada ? $doc->doc_prestador : null);
                                $situacao = $dados['header']['situacao'] ?? null;
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <span class="block font-semibold text-gray-800">Nº {{ $dados['header']['numero_nfse'] ?? '-' }}</span>
                                    <span class="block text-xs text-gray-500">
                                        {{ optional($doc->data_emissao_nfse)->format('d/m/Y') ?? '-' }}
                                        @if (!empty($dados['header']['municipio']))
                                            · {{ $dados['header']['municipio'] }}
                                        @endif
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($tomada)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-orange-500"></span>Tomada
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Prestada
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="block font-medium text-gray-800 truncate" style="max-width: 22rem;" title="{{ $nomeContraparte }}">{{ $nomeContraparte ?: '-' }}</span>
                                    <span class="block text-xs text-gray-500">
                                        {{ $tomada ? 'Prestador' : 'Tomador' }}@if ($docContraparte) · {{ $docContraparte }}@endif
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-xs text-gray-600">{{ $situacao ?: '-' }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-gray-800">R$ {{ number_format((float) $doc->valor, 2, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('servicos-tomados.visualizar-xml', $doc->id) }}"
                                       class="inline-flex items-center px-3 py-1 rounded-md bg-green-600 text-xs font-semibold text-white hover:bg-green-700">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                                        XML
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
                <h3 class="text-base font-semibold text-gray-800">Nenhuma nota neste mês</h3>
                <p class="mt-1 max-w-md text-sm text-gray-500">Não há NFS-e sincronizadas para esta competência.</p>
                <a href="{{ route('servicos-tomados.index') }}"
                   class="inline-flex items-center px-4 py-2 mt-5 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Voltar para os períodos
                </a>
            </div>
        @endif
    </div>
</div>
</x-area-cliente-layout>
