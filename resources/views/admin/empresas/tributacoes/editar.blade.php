<x-area-admin-layout title="Edição de Tributação IBS/CBS">
@php
    $cst = $tributacao->cstIbsCbs;
@endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div>
        <a href="{{ route('admin.empresas.tributacoes.index', $empresa) }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para tributações
        </a>
        <div class="flex flex-wrap items-center mt-2">
            <h1 class="text-2xl font-bold text-gray-800 mr-3">CST {{ optional($cst)->codigo ?? '-' }} · {{ optional($cst)->descricao ?? 'CST não encontrado' }}</h1>
            @if (!$tributacao->ativo)
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                    <span class="w-2 h-2 mr-1 rounded-full bg-gray-400"></span>Inativa
                </span>
            @elseif ($tributacao->vigenteEm())
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                    <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Vigente
                </span>
            @else
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">
                    <span class="w-2 h-2 mr-1 rounded-full bg-yellow-500"></span>Fora da vigência
                </span>
            @endif
        </div>
        <p class="mt-1 text-sm text-gray-500">
            #{{ $tributacao->id }} · {{ $empresa->razao_social ?: $empresa->nome_fantasia }} · {{ $empresa->cpf_cnpj_fmt }}
        </p>
    </div>

    {!! Form::model($tributacao, ['route' => ['admin.empresas.tributacoes.update', $empresa, $tributacao], 'method' => 'PUT', 'class' => 'w-full']) !!}
        @include('admin.empresas.tributacoes._form')
    {!! Form::close() !!}

    {{-- Zona de perigo --}}
    <div class="flex flex-wrap items-center justify-between p-5 bg-white border border-red-200 rounded-lg shadow-xs">
        <div class="mb-3 mr-4">
            <p class="font-semibold text-red-700">Zona de perigo</p>
            <p class="mt-1 text-sm text-gray-600">A exclusão é definitiva. Para manter o histórico, prefira desmarcar "Ativa". Se uma nova nota usar a mesma combinação, a emissão grava o registro de novo.</p>
        </div>
        {!! Form::open(['route' => ['admin.empresas.tributacoes.destroy', $empresa, $tributacao], 'method' => 'DELETE', 'class' => 'mb-3',
            'onsubmit' => "return confirm('Excluir definitivamente esta tributação?');"]) !!}
            <button type="submit"
                    class="inline-flex items-center px-4 py-2 rounded-lg border border-red-600 bg-white text-sm font-semibold text-red-600 hover:bg-red-600 hover:text-white transition">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                Excluir tributação
            </button>
        {!! Form::close() !!}
    </div>
</div>
</x-area-admin-layout>
