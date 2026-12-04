<x-area-admin-layout title="Adicionar Atividade">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">
    <div>
        <a href="{{ route('admin.empresa-atividades.index', ['empresa-id' => $atividade->empresa_id]) }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para as atividades
        </a>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">Nova atividade</h1>
        <p class="mt-1 text-sm text-gray-500">
            @if ($empresa)
                Para <span class="font-semibold text-gray-700">{{ $empresa->razao_social ?: $empresa->nome_fantasia }}</span>
            @else
                <span class="text-red-600">Nenhuma empresa selecionada: abra as atividades a partir da edição da empresa.</span>
            @endif
        </p>
    </div>

    {!! Form::open(['route' => 'admin.empresa-atividades.store', 'class' => 'w-full']) !!}
        {!! Form::hidden('empresa_id', $atividade->empresa_id) !!}
        @include('admin.empresa-atividades._form')
    {!! Form::close() !!}
</div>
</x-area-admin-layout>
