<x-area-admin-layout title="Edição de Atividade">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">
    <div>
        <a href="{{ route('admin.empresa-atividades.index', ['empresa-id' => $atividade->empresa_id]) }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para as atividades
        </a>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">Atividade {{ $atividade->codigo_atividade }}</h1>
        <p class="mt-1 text-sm text-gray-500">
            Edição da atividade de <span class="font-semibold text-gray-700">{{ optional($empresa)->razao_social ?: optional($empresa)->nome_fantasia }}</span>
        </p>
    </div>

    {!! Form::model($atividade, ['route' => ['admin.empresa-atividades.update', $atividade->id], 'class' => 'w-full']) !!}
        @method('PUT')
        @include('admin.empresa-atividades._form')
    {!! Form::close() !!}
</div>
</x-area-admin-layout>
