<x-area-cliente-layout title="Adicionar certificado">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div>
        <a href="{{ route('empresas-certificados.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para certificados
        </a>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">Adicionar certificado</h1>
        <p class="mt-1 text-sm text-gray-500">Envie o certificado digital A1 da empresa para assinar as notas fiscais.</p>
    </div>

    {!! Form::open([
        'route' => 'empresas-certificados.store',
        'method' => 'post',
        'enctype' => 'multipart/form-data',
        'class' => 'w-full',
    ]) !!}
        @include('certificados._form')
    {!! Form::close() !!}
</div>
</x-area-cliente-layout>
