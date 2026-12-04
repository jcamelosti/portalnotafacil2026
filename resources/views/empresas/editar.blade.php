<x-area-cliente-layout title="Edição de Empresa">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <a href="{{ route('empresas.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                Voltar para empresas
            </a>
            <div class="flex flex-wrap items-center mt-2">
                <h1 class="text-2xl font-bold text-gray-800 mr-3">{{ $empresa->razao_social ?: $empresa->nome_fantasia }}</h1>
                @if ($empresa->is_mei == '1')
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">MEI</span>
                @endif
            </div>
            <p class="mt-1 text-sm text-gray-500">{{ $empresa->cpf_cnpj_fmt }}</p>
        </div>

        {{-- Configurações relacionadas --}}
        <div class="flex flex-wrap items-center">
            <a href="{{ route('codtrimun-codtribnac.index', $empresa) }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/></svg>
                Correlação Cód. Trib. Municipal x Nacional
            </a>
            <a href="{{ route('empresa-nbs.index', $empresa) }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/></svg>
                Cadastro de NBS
            </a>
            @if ($empresa->sigla_provedor == 'issnet')
                <a href="{{ route('empresas.sincDataIssNet', $empresa->id) }}"
                   class="inline-flex items-center px-4 py-2 mb-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                    Sinc. dados cadastrais ISSNet
                </a>
            @endif
        </div>
    </div>

    {{-- Pendências de parametrização --}}
    @if (!empty($pendenciasParametrizacao))
        @php
            $msgSuporte = 'Olá! Cadastrei a empresa ' . $empresa->razao_social
                . ' (CNPJ ' . $empresa->cpf_cnpj . ') no Portal Nota Fácil e preciso de ajuda para configurar a emissão de notas fiscais.';
        @endphp
        <div class="p-4 bg-yellow-50 border-l-4 border-yellow-500 rounded-lg shadow-xs" role="alert">
            <div class="flex flex-wrap items-center justify-between">
                <div class="flex items-start mb-3 mr-4">
                    <svg class="flex-shrink-0 w-5 h-5 mt-1 mr-3 text-yellow-600" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                    <div>
                        <p class="font-semibold text-yellow-900">Esta empresa ainda não está pronta para emitir notas fiscais.</p>
                        <p class="mt-1 text-sm text-yellow-800">Fale com nosso suporte: nós fazemos a parametrização dos dados de emissão para você. Itens pendentes:</p>
                        <ul class="mt-2 text-sm text-yellow-800 list-disc list-inside">
                            @foreach ($pendenciasParametrizacao as $pendencia)
                                <li>{{ $pendencia }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <a href="https://wa.me/{{ config('suporte.whatsapp') }}?text={{ rawurlencode($msgSuporte) }}"
                   target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center justify-center flex-shrink-0 px-4 py-2 rounded-lg bg-green-600 text-sm font-semibold text-white shadow-md hover:bg-green-700">
                    Falar com o suporte no WhatsApp
                </a>
            </div>
        </div>
    @endif

    {!! Form::model($empresa, ['route' => ['empresas.update', $empresa->id], 'name' => 'Form1', 'class' => 'w-full']) !!}
        @method('PUT')
        @include('empresas._form')
    {!! Form::close() !!}
</div>
</x-area-cliente-layout>
