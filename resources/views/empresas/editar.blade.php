<x-area-cliente-layout title="Edição de Empresa">
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Edição de Empresa') }}
        </h2>
    </x-slot>

    <!-- FULL WIDTH -->
    <div class="w-full px-4 py-6 sm:px-6 lg:px-8">

        @if(!empty($pendenciasParametrizacao))
            @php
                $msgSuporte = 'Olá! Cadastrei a empresa ' . $empresa->razao_social
                    . ' (CNPJ ' . $empresa->cpf_cnpj . ') no Portal Nota Fácil e preciso de ajuda para configurar a emissão de notas fiscais.';
            @endphp
            <div class="mb-6 p-4 bg-yellow-50 border-l-4 border-yellow-500 rounded-lg shadow" role="alert">
                <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div>
                        <p class="font-semibold text-yellow-900">
                            Esta empresa ainda não está pronta para emitir notas fiscais.
                        </p>
                        <p class="mt-1 text-sm text-yellow-800">
                            Fale com nosso suporte: nós fazemos a parametrização dos dados de emissão para você.
                            Itens pendentes:
                        </p>
                        <ul class="mt-2 text-sm text-yellow-800 list-disc list-inside">
                            @foreach($pendenciasParametrizacao as $pendencia)
                                <li>{{ $pendencia }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <a href="https://wa.me/{{ config('suporte.whatsapp') }}?text={{ rawurlencode($msgSuporte) }}"
                       target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center justify-center flex-shrink-0 px-4 py-2 text-sm font-bold text-white bg-green-600 rounded-md shadow hover:bg-green-700">
                        Falar com o suporte no WhatsApp
                    </a>
                </div>
            </div>
        @endif

        <div class="bg-white w-full shadow-xl rounded-lg py-2">
            <h1 class="px-4 py-3">
                Edição de Empresa
                <p class="mt-1 text-sm text-gray-500">
                    Gerenciamento de Empresas
                </p>
            </h1>

            <!-- AÇÕES -->
            <div class="flex flex-wrap gap-2 bg-gray-50 px-4 py-3 mt-4 justify-end">
                <a href="{{ route('codtrimun-codtribnac.index', $empresa) }}"
                   class="inline-flex justify-center rounded-md border border-blue-700 px-4 py-2 bg-white text-sm font-medium text-gray-700 shadow-sm hover:text-gray-500">
                    Correlação Cód Trib. Municipal x Cód Trib. Nacional
                </a>
                <a href="{{ route('empresa-nbs.index', $empresa) }}"
                   class="inline-flex justify-center rounded-md border border-blue-700 px-4 py-2 bg-white text-sm font-medium text-gray-700 shadow-sm hover:text-gray-500">
                    Cadastro de NBS
                </a>
                @if($empresa->sigla_provedor == 'issnet')
                <a href="{{ route('empresas.sincDataIssNet', $empresa->id) }}"
                   class="inline-flex justify-center rounded-md border border-blue-700 px-4 py-2 bg-white text-sm font-medium text-gray-700 shadow-sm hover:text-gray-500">
                    Sinc. Dados Cadastrais ISSNet
                </a>
                @endif
            </div>
        </div>

        <!-- FORM FULL -->
        <div class="w-full py-6">
            {!! Form::model($empresa,[
                'route'=>['empresas.update', $empresa->id],
                'name'=> 'Form1'
            ]) !!}
                @method('PUT')
                @include('empresas._form')
            {!! Form::close() !!}
        </div>

    </div>
</x-area-cliente-layout>