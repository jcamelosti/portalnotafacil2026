<x-area-empresa-layout title="Notas Emitidas">
@php
    // Mesma regra de antes ($nota->cancelada ==! '0', ou seja, == true)
    $cancelada = $nota->cancelada == true;
    $tomador = $nota->tomador;
    $dataCancelamento = optional($nota->data_cancelamento)->format('d/m/Y');
@endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div>
        <a href="{{ route('nota.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para notas
        </a>
        <div class="flex flex-wrap items-center mt-2">
            <h1 class="text-2xl font-bold text-gray-800 mr-3">NFS-e nº {{ $nota->num_nfse ?? '-' }}</h1>
            @if ($cancelada)
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                    <span class="w-2 h-2 mr-1 rounded-full bg-red-500"></span>Cancelada
                </span>
            @else
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                    <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Emitida
                </span>
            @endif
        </div>
        <p class="mt-1 text-sm text-gray-500">
            Emitida em {{ $nota->created_at?->format('d/m/Y H:i:s') ?? '-' }}
            · Tomador: {{ $tomador->razao_social ?? '-' }}
        </p>
    </div>

    @include('components.mensagens')

    {{-- Nota cancelada --}}
    @if ($cancelada)
        <div class="flex items-start p-4 bg-red-50 border-l-4 border-red-500 rounded-lg shadow-xs" role="alert">
            <svg class="flex-shrink-0 w-5 h-5 mt-1 mr-3 text-red-600" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>
            <div>
                <p class="font-semibold text-red-800">Nota cancelada{{ $dataCancelamento ? ' em ' . $dataCancelamento : '' }}</p>
                <p class="mt-1 text-sm text-red-700">Motivo: {{ $nota->motivo_cancelamento ?? '-' }}</p>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- COLUNA PRINCIPAL --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- 1. DADOS DA NOTA --}}
            <section class="bg-white rounded-lg shadow-xs">
                <header class="flex items-center px-5 py-4 border-b border-gray-100">
                    <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">1</span>
                    <div>
                        <h2 class="text-base font-semibold text-gray-800">Dados da NFS-e</h2>
                        <p class="text-xs text-gray-500">Prestador, tomador e valor da nota</p>
                    </div>
                </header>
                <dl class="px-5 py-4 grid md:grid-cols-2 gap-4">
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">Nº NFS-e</dt>
                        <dd class="mt-1 text-sm font-semibold text-gray-800">{{ $nota->num_nfse ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">Valor</dt>
                        <dd class="mt-1 text-sm font-semibold {{ $cancelada ? 'text-gray-400 line-through' : 'text-gray-800' }}">R$ {{ number_format($nota->valor, 2, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">Empresa (prestador)</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ $nota->empresa->razao_social ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">Tomador</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            {{ $tomador->razao_social ?? '-' }}
                            @if (!empty(optional($tomador)->cpf_cnpj))
                                <span class="block text-xs text-gray-500">{{ $tomador->cpf_cnpj_fmt }}</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- 2. EMISSÃO --}}
            <section class="bg-white rounded-lg shadow-xs">
                <header class="flex items-center px-5 py-4 border-b border-gray-100">
                    <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">2</span>
                    <div>
                        <h2 class="text-base font-semibold text-gray-800">Informações da emissão</h2>
                        <p class="text-xs text-gray-500">Datas e situação da nota</p>
                    </div>
                </header>
                <dl class="px-5 py-4 grid md:grid-cols-3 gap-4">
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">Data de emissão</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ $nota->created_at?->format('d/m/Y H:i:s') ?? '-' }}</dd>
                    </div>
                    @if ($cancelada)
                        <div>
                            <dt class="text-xs font-semibold uppercase text-gray-500">Data de cancelamento</dt>
                            <dd class="mt-1 text-sm text-gray-800">{{ $dataCancelamento ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase text-gray-500">Motivo</dt>
                            <dd class="mt-1 text-sm text-gray-800">{{ $nota->motivo_cancelamento ?? '-' }}</dd>
                        </div>
                    @endif
                </dl>
            </section>
        </div>

        {{-- COLUNA LATERAL --}}
        <div class="space-y-5">
            <div class="bg-white rounded-lg shadow-xs px-5 py-4">
                <p class="text-xs font-semibold uppercase text-gray-500">NFS-e nº</p>
                <p class="mt-1 text-2xl font-bold text-gray-800">{{ $nota->num_nfse ?? '-' }}</p>
            </div>

            <section class="bg-white rounded-lg shadow-xs px-5 py-5">
                <a target="_blank" href="{{ route('nfse.danfse.pdf', $nota->id) }}"
                   class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-green-600 text-white text-sm font-semibold shadow-md hover:bg-green-700 transition">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                    Imprimir DANFSe - NFS-e
                </a>
                <a href="{{ route('notas.visualizar-xml', $nota->id) }}" target="_blank"
                   class="w-full mt-3 inline-flex items-center justify-center px-5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m16 18 6-6-6-6"/><path d="m8 6-6 6 6 6"/></svg>
                    Exportar XML
                </a>
                <p class="mt-4 text-xs text-gray-500 leading-relaxed">
                    O DANFSe abre em uma nova aba. O XML é o arquivo oficial da NFS-e.
                </p>
            </section>
        </div>
    </div>
</div>
</x-area-empresa-layout>
