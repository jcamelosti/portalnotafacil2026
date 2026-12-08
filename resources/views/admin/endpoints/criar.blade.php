<x-area-admin-layout title="Novo Endpoint">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">
    <div>
        <a href="{{ route('admin.endpoints.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para endpoints
        </a>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">Adicionar endpoint</h1>
        <p class="mt-1 text-sm text-gray-500">Libera o município para emissão. O município não pode ser trocado nem excluído depois.</p>
    </div>

    {!! Form::model($endpoint, ['route' => 'admin.endpoints.store', 'class' => 'w-full']) !!}
        @include('admin.endpoints._form')
    {!! Form::close() !!}
</div>
</x-area-admin-layout>
