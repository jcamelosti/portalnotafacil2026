@php
    // Compartilhada com o admin: admin.empresas.* inclui esta view com $rp = 'admin.' e o layout do admin.
    $rp = $rp ?? '';
    $layout = $layout ?? 'area-cliente-layout';
@endphp
<x-dynamic-component :component="$layout" title="Edição de Correlação Cód. Trib. Municipal x Nacional">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    <div>
        <a href="{{ route($rp.'codtrimun-codtribnac.index', $empresa) }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para as correlações
        </a>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">Correlação {{ $correlacaoTribMunTribNac->cTribMun }} → {{ $correlacaoTribMunTribNac->cTribNac }}</h1>
        <p class="mt-1 text-sm text-gray-500">
            Edição da correlação de
            <span class="font-semibold text-gray-700">{{ $empresa->razao_social ?: $empresa->nome_fantasia }}</span>
        </p>
    </div>

    {!! Form::model($correlacaoTribMunTribNac, ['route' => [$rp.'codtrimun-codtribnac.update', [$empresa, $correlacaoTribMunTribNac]], 'class' => 'w-full']) !!}
        @method('PUT')
        @include('empresas.correlacao-codtribmun-codtribnac._form')
    {!! Form::close() !!}
</div>
</x-dynamic-component>
