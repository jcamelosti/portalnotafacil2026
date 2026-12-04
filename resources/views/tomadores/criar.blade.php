<x-area-empresa-layout title="Adicionar Tomador">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    <div>
        <a href="{{ route('tomadores.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para tomadores
        </a>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">Novo tomador</h1>
        <p class="mt-1 text-sm text-gray-500">
            @if (!empty($empresa->razao_social))
                Dados preenchidos a partir da consulta do CNPJ. Confira e complete antes de salvar.
            @else
                Cadastro de tomador com endereço no Brasil.
            @endif
        </p>
    </div>

    {!! Form::open(['route' => 'tomadores.store', 'name' => 'Form1', 'class' => 'w-full']) !!}
        @include('tomadores._form')
    {!! Form::close() !!}
</div>
</x-area-empresa-layout>
