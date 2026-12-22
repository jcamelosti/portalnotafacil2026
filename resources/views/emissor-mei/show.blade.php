<x-area-empresa-layout title="Visualizar Serviço">
@php
    $emitida = !empty($servico->chave_nfse);
    $cliente = !is_null($servico->tomador_id) ? $servico->tomador : $servico->empresa_cliente;
    $nbs = $servico->nbs;
@endphp

<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- CABEÇALHO --}}
    <div>
        <a href="{{ route('servicos-mei.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para serviços
        </a>

        <div class="flex flex-col md:flex-row md:items-center md:justify-between mt-2">
            <div class="flex items-center">
                <h1 class="text-2xl font-bold text-gray-800">Serviço #{{ str_pad($servico->id, 5, '0', STR_PAD_LEFT) }}</h1>
                @if ($emitida)
                    <span class="ml-3 inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                        <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>NFS-e emitida
                    </span>
                @else
                    <span class="ml-3 inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-700">
                        <span class="w-2 h-2 mr-1 rounded-full bg-orange-500"></span>Pendente de emissão
                    </span>
                @endif
            </div>

            {{-- AÇÕES --}}
            <div class="flex flex-wrap items-center mt-4 md:mt-0">
                <a href="{{ route('servicos-mei.editar', $servico->id) }}"
                   class="inline-flex items-center px-4 py-2 mr-2 mb-2 md:mb-0 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                    Editar
                </a>
                <a href="{{ route('servicos-mei.duplicar', $servico) }}"
                   class="inline-flex items-center px-4 py-2 mr-2 mb-2 md:mb-0 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                    Duplicar
                </a>

                @if ($emitida)
                    <a href="{{ route('servicos-mei.danfe', $servico->id) }}" target="_blank" rel="noopener"
                       class="inline-flex items-center px-4 py-2 mb-2 md:mb-0 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                        Baixar DANFSe
                    </a>
                @else
                    <form action="{{ route('servicos-mei.transmitir', $servico->id) }}" method="POST"
                          x-data="{ enviando: false }" @submit="enviando = true" class="mb-2 md:mb-0">
                        @csrf
                        <button type="submit" :disabled="enviando"
                                class="inline-flex items-center px-4 py-2 rounded-lg bg-green-600 text-sm font-semibold text-white shadow-md hover:bg-green-700">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/></svg>
                            <span x-show="!enviando">Transmitir NFS-e</span>
                            <span x-show="enviando" style="display: none;">Transmitindo...</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    @include('components.mensagens')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- COLUNA PRINCIPAL --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- TOMADOR --}}
            <div class="bg-white rounded-lg shadow-xs">
                <div class="px-5 py-3 border-b border-gray-100">
                    <h2 class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Tomador do serviço</h2>
                </div>
                <div class="flex items-center px-5 py-4">
                    <div class="flex-shrink-0 flex items-center justify-center w-10 h-10 mr-4 rounded-full bg-blue-100 text-blue-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/><path d="M15 9h2a2 2 0 0 1 2 2v10"/><path d="M8 7h2"/><path d="M8 11h2"/><path d="M8 15h2"/></svg>
                    </div>
                    <div>
                        <p class="text-base font-semibold text-gray-800">{{ optional($cliente)->razao_social ?? 'Tomador não encontrado' }}</p>
                        <p class="text-sm text-gray-500">{{ optional($cliente)->cpf_cnpj_fmt ?? '—' }}</p>
                    </div>
                </div>
            </div>

            {{-- SERVIÇO --}}
            <div class="bg-white rounded-lg shadow-xs">
                <div class="px-5 py-3 border-b border-gray-100">
                    <h2 class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Serviço prestado</h2>
                </div>
                <div class="px-5 py-4 space-y-4 text-sm">
                    <div>
                        <p class="text-gray-500">Código de tributação nacional</p>
                        <p class="font-semibold text-gray-800">{{ optional($servico->codigoTributacao)->descricao ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">NBS</p>
                        <p class="font-semibold text-gray-800">{{ $nbs ? trim($nbs->codigo . ' - ' . $nbs->descricao) : '—' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Descrição</p>
                        <div class="mt-1 px-4 py-3 rounded-lg bg-gray-50 border border-gray-100 text-gray-800 leading-relaxed">
                            {!! nl2br(e($servico->descricao)) !!}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- COLUNA LATERAL --}}
        <div class="space-y-5">

            {{-- VALOR --}}
            <div class="bg-white rounded-lg shadow-xs px-5 py-5">
                <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Valor do serviço</p>
                <p class="mt-1 text-3xl font-bold text-gray-800">R$ {{ $servico->valor_servico_fmt }}</p>
            </div>

            {{-- NFS-e --}}
            <div class="bg-white rounded-lg shadow-xs">
                <div class="px-5 py-3 border-b border-gray-100">
                    <h2 class="text-xs font-semibold tracking-wide text-gray-500 uppercase">NFS-e</h2>
                </div>
                <div class="px-5 py-4 text-sm">
                    @if ($emitida)
                        @if ($servico->data_emissao)
                            <p class="text-gray-500">Emitida em</p>
                            <p class="font-semibold text-gray-800">{{ \Carbon\Carbon::parse($servico->data_emissao)->format('d/m/Y') }}</p>
                        @endif
                        <p class="mt-3 text-gray-500">Chave de acesso</p>
                        <p class="font-mono text-xs text-gray-800 break-all">{{ $servico->chave_nfse }}</p>
                    @else
                        <p class="text-gray-600">A NFS-e ainda não foi transmitida. Confira os dados e use <strong>Transmitir NFS-e</strong>.</p>
                    @endif
                </div>
            </div>

            {{-- DETALHES --}}
            <div class="bg-white rounded-lg shadow-xs">
                <div class="px-5 py-3 border-b border-gray-100">
                    <h2 class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Detalhes</h2>
                </div>
                <dl class="px-5 py-4 space-y-3 text-sm">
                    <div>
                        <dt class="text-gray-500">Local da prestação</dt>
                        <dd class="font-semibold text-gray-800">{{ optional($servico->municipio)->municipio ?? 'Não informado' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Cadastrado em</dt>
                        <dd class="font-semibold text-gray-800">{{ $servico->created_at?->format('d/m/Y H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Atualizado em</dt>
                        <dd class="font-semibold text-gray-800">{{ $servico->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</div>
</x-area-empresa-layout>
