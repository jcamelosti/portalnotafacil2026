<x-area-cliente-layout title="Adicionar Empresa">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <a href="{{ route('empresas.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                Voltar para empresas
            </a>
            <h1 class="mt-2 text-2xl font-bold text-gray-800">Nova empresa</h1>
            <p class="mt-1 text-sm text-gray-500">
                @if ($empresa->razao_social)
                    Dados preenchidos pela consulta do CNPJ. Confira e complete antes de salvar.
                @else
                    Preencha os dados da empresa que vai emitir notas fiscais.
                @endif
            </p>
        </div>
        @unless ($empresa->razao_social)
            <a href="{{ route('empresas.adicionar') }}"
               class="inline-flex items-center px-4 py-2 mb-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                Preencher pelo CNPJ
            </a>
        @endunless
    </div>

    {!! Form::open(['route' => 'empresas.store', 'name' => 'Form1', 'class' => 'w-full']) !!}
        @include('empresas._form')
    {!! Form::close() !!}
</div>
</x-area-cliente-layout>
