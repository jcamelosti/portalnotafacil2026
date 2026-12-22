<x-area-empresa-layout title="Edição de Tomador">
@php $exterior = (string) $tomador->cidade_id === '99999'; @endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    <div>
        <a href="{{ route('tomadores.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para tomadores
        </a>
        <div class="flex flex-wrap items-center mt-2">
            <h1 class="text-2xl font-bold text-gray-800 mr-3">{{ $tomador->razao_social }}</h1>
            @if ($exterior)
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">Residente no exterior</span>
            @endif
        </div>
        <p class="mt-1 text-sm text-gray-500">{{ $exterior ? 'Edição de tomador no exterior' : ($tomador->cpf_cnpj_fmt ?: 'Edição de tomador') }}</p>
    </div>

    @if (!$exterior)
        {!! Form::model($tomador, ['route' => ['tomadores.update', $tomador->id], 'method' => 'PUT', 'name' => 'Form1', 'class' => 'w-full']) !!}
            @include('tomadores._form')
        {!! Form::close() !!}
    @else
        {!! Form::model($tomador, ['route' => ['tomadores.update_ext', $tomador->id], 'method' => 'PUT', 'name' => 'Form1', 'class' => 'w-full']) !!}
            @include('tomadores._form_exterior')
        {!! Form::close() !!}
    @endif
</div>
</x-area-empresa-layout>
