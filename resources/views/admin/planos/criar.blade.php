<x-area-admin-layout title="Novo Plano">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">
    <div>
        <a href="{{ route('admin.planos.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para planos
        </a>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">Adicionar plano</h1>
        <p class="mt-1 text-sm text-gray-500">Após salvar, cadastre as variações (períodos e valores) do plano.</p>
    </div>

    {!! Form::model($plano, ['route' => 'admin.planos.store', 'class' => 'w-full']) !!}
        @include('admin.planos._form')
    {!! Form::close() !!}
</div>
</x-area-admin-layout>
