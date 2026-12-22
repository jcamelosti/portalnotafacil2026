<x-area-empresa-layout title="Cancelamento de Nota">
{{--
    Cancelamento no Ambiente Nacional (NotaController@cancelar, POST na mesma rota).
    O serviço lê só chave_nfse (readonly: precisa ser enviado), motivo e justificativa.
    tomador/tomadorcnpj são disabled: apenas exibição, não são enviados.
--}}
@php
    $inp = 'block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
    $sel = 'block w-full mt-1 text-sm form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
    $ro = 'block w-full mt-1 text-sm form-input bg-gray-100 text-gray-600';
@endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div>
        <a href="{{ route('nota.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para notas
        </a>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">Cancelar NFS-e nº {{ $nota->num_nfse ?? '-' }}</h1>
        <p class="mt-1 text-sm text-gray-500">
            Tomador: {{ $nota->tomador->razao_social }} · R$ {{ number_format($nota->valor, 2, ',', '.') }}
        </p>
    </div>

    <div class="flex items-start p-4 bg-yellow-50 border-l-4 border-yellow-500 rounded-lg shadow-xs" role="alert">
        <svg class="flex-shrink-0 w-5 h-5 mt-1 mr-3 text-yellow-600" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
        <div>
            <p class="font-semibold text-yellow-900">O cancelamento não pode ser desfeito</p>
            <p class="mt-1 text-sm text-yellow-800">O pedido é enviado ao Ambiente Nacional da NFS-e. Confira a nota e informe o motivo antes de continuar.</p>
        </div>
    </div>

    {!! Form::model($nota, ['route' => ['notas.adn-cancelar', $nota->id], 'class' => 'w-full']) !!}

        @include('components.mensagens')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

            {{-- COLUNA PRINCIPAL --}}
            <div class="lg:col-span-2 space-y-5">

                {{-- 1. NOTA --}}
                <section class="bg-white rounded-lg shadow-xs">
                    <header class="flex items-center px-5 py-4 border-b border-gray-100">
                        <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">1</span>
                        <div>
                            <h2 class="text-base font-semibold text-gray-800">Nota a cancelar</h2>
                            <p class="text-xs text-gray-500">Dados da NFS-e e do tomador</p>
                        </div>
                    </header>
                    <div class="px-5 py-4 grid md:grid-cols-2 gap-4">
                        <label class="block text-sm md:col-span-2">
                            <span class="font-medium text-gray-700">Chave NFS-e</span>
                            {!! Form::text('chave_nfse', $chave_nfse, ['readonly', 'class' => $ro . ' font-mono', 'placeholder' => '']) !!}
                        </label>
                        <label class="block text-sm">
                            <span class="font-medium text-gray-700">Razão social do tomador</span>
                            {!! Form::text('tomador', $nota->tomador->razao_social, ['disabled', 'class' => $ro, 'placeholder' => '']) !!}
                        </label>
                        <label class="block text-sm">
                            <span class="font-medium text-gray-700">CPF/CNPJ do tomador</span>
                            {!! Form::text('tomadorcnpj', $nota->tomador->cpf_cnpj, ['disabled', 'class' => $ro, 'placeholder' => '']) !!}
                        </label>
                    </div>
                </section>

                {{-- 2. MOTIVO --}}
                <section class="bg-white rounded-lg shadow-xs">
                    <header class="flex items-center px-5 py-4 border-b border-gray-100">
                        <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">2</span>
                        <div>
                            <h2 class="text-base font-semibold text-gray-800">Motivo do cancelamento</h2>
                            <p class="text-xs text-gray-500">Enviados ao Ambiente Nacional junto com o pedido</p>
                        </div>
                    </header>
                    <div class="px-5 py-4 grid gap-4">
                        <label class="block text-sm">
                            <span class="font-medium text-gray-700">Motivo <span class="text-red-600">*</span></span>
                            {!! Form::select('motivo', $motivo, null, ['required', 'class' => $sel]) !!}
                            @error('motivo')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm">
                            <span class="font-medium text-gray-700">Justificativa <span class="text-red-600">*</span></span>
                            {!! Form::textarea('justificativa', null, [
                                'id' => 'justificativa',
                                'rows' => 4,
                                'maxlength' => '2000',
                                'required',
                                'class' => 'block w-full mt-1 text-sm form-textarea focus:border-blue-400 focus:outline-none focus:shadow-outline-blue',
                                'placeholder' => 'Descreva o motivo do cancelamento',
                            ]) !!}
                            <span class="mt-1 block text-xs text-gray-500">Até 2.000 caracteres.</span>
                            @error('justificativa')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                        </label>
                    </div>
                </section>
            </div>

            {{-- COLUNA LATERAL --}}
            <div class="space-y-5">
                <div class="bg-white rounded-lg shadow-xs px-5 py-4">
                    <p class="text-xs font-semibold uppercase text-gray-500">NFS-e nº</p>
                    <p class="mt-1 text-2xl font-bold text-gray-800">{{ $nota->num_nfse ?? '-' }}</p>
                    <p class="mt-1 text-sm text-gray-600">Emitida em {{ $nota->created_at?->format('d/m/Y H:i') ?? '-' }}</p>
                </div>

                <section class="bg-white rounded-lg shadow-xs px-5 py-5" x-data="{ enviando: false }" x-init="$el.closest('form').addEventListener('submit', () => enviando = true)">
                    <button type="submit" :disabled="enviando"
                            class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-red-600 text-white text-sm font-semibold shadow-md hover:bg-red-700 transition">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>
                        <span x-show="!enviando">Continuar com cancelamento</span>
                        <span x-show="enviando" style="display: none;">Cancelando...</span>
                    </button>
                    <a href="{{ route('nota.index') }}"
                       class="w-full mt-3 inline-flex items-center justify-center px-5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        Não vou cancelar a nota
                    </a>
                    <p class="mt-4 text-xs text-gray-500 leading-relaxed">
                        Após o cancelamento, a nota continua na listagem com a situação "Cancelada".
                    </p>
                </section>
            </div>
        </div>
    {!! Form::close() !!}
</div>
</x-area-empresa-layout>
