<x-area-empresa-layout title="Adicionar Tomador (Exterior)">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    <div>
        <a href="{{ route('tomadores.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para tomadores
        </a>
        <div class="flex items-center mt-2">
            <h1 class="text-2xl font-bold text-gray-800">Novo tomador no exterior</h1>
            <span class="ml-3 inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">Exterior</span>
        </div>
        <p class="mt-1 text-sm text-gray-500">Para clientes domiciliados fora do Brasil (exportação de serviços).</p>
    </div>

    {!! Form::open(['route' => 'tomadores.store_ext', 'name' => 'Form1', 'class' => 'w-full']) !!}
        @include('tomadores._form_exterior')
    {!! Form::close() !!}
</div>
</x-area-empresa-layout>
