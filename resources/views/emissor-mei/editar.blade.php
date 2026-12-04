<x-area-empresa-layout title="Editar Serviço">

<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- CABEÇALHO --}}
    <div>
        <a href="{{ route('servicos-mei.show', $servico->id) }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para o serviço
        </a>
        <div class="flex items-center mt-2">
            <h1 class="text-2xl font-bold text-gray-800">Editar serviço #{{ str_pad($servico->id, 5, '0', STR_PAD_LEFT) }}</h1>
            @if (!empty($servico->chave_nfse))
                <span class="ml-3 inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                    <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>NFS-e emitida
                </span>
            @endif
        </div>
        <p class="mt-1 text-sm text-gray-500">Campos com <span class="text-red-600">*</span> são obrigatórios.</p>
    </div>

    @if (!empty($servico->chave_nfse))
        <div class="flex items-start px-4 py-3 rounded-lg bg-yellow-50 border border-yellow-200 text-sm text-yellow-800">
            <svg class="flex-shrink-0 w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
            <span>A NFS-e deste serviço já foi emitida. Alterar os dados aqui <strong>não altera a nota emitida</strong>; para uma nova nota, use <strong>Duplicar</strong> na visualização.</span>
        </div>
    @endif

    @include('components.mensagens')

    {!! Form::model($servico, ['route' => ['servicos-mei.atualizar', $servico->id], 'method' => 'PUT', 'name' => 'Form1', 'class' => 'w-full']) !!}
        @include('emissor-mei._form')
    {!! Form::close() !!}
</div>

@section('jquery')
    @include('emissor-mei._form-scripts')
@endsection
</x-area-empresa-layout>
