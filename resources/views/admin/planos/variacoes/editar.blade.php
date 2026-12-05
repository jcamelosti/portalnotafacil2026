<x-area-admin-layout title="Edição de Variação de Plano">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">
    <div>
        <a href="{{ route('admin.planos.edit', $plano) }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para {{ $plano->plano_nome }}
        </a>
        <div class="flex flex-wrap items-center mt-2">
            <h1 class="text-2xl font-bold text-gray-800 mr-3">Variação {{ $variacao->descricao }}</h1>
            @if ($variacao->exibir_site)
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                    <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Visível
                </span>
            @else
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                    <span class="w-2 h-2 mr-1 rounded-full bg-gray-400"></span>Oculta
                </span>
            @endif
        </div>
        <p class="mt-1 text-sm text-gray-500">
            #{{ $variacao->id }} · Plano {{ $plano->plano_nome }} · {{ $variacao->fator_vigencia }} dias · R$ {{ number_format($variacao->valor, 2, ',', '.') }}
        </p>
    </div>

    {!! Form::open(['route' => ['admin.planos.variacoes.update', $plano, $variacao], 'method' => 'PUT', 'class' => 'w-full']) !!}
        @include('admin.planos.variacoes._form')
    {!! Form::close() !!}
</div>
</x-area-admin-layout>
