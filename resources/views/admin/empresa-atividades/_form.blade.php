{{-- Formulário de atividade municipal da empresa (admin). Campos: codigo_atividade, descricao_atividade. A empresa vem da sessão (empresa_id). --}}
@php
    $modoEdicao = $atividade->exists;
    $inp = 'block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
@endphp

@include('components.mensagens')

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2">
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">1</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Dados da atividade</h2>
                    <p class="text-xs text-gray-500">Código de tributação municipal usado na emissão</p>
                </div>
            </header>
            <div class="px-5 py-4 grid md:grid-cols-3 gap-4">
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Código <span class="text-red-600">*</span></span>
                    {!! Form::text('codigo_atividade', null, ['maxlength' => '255', 'required', 'class' => $inp, 'placeholder' => 'Código da atividade']) !!}
                    @error('codigo_atividade')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Descrição <span class="text-red-600">*</span></span>
                    {!! Form::text('descricao_atividade', null, ['maxlength' => '255', 'required', 'class' => $inp, 'placeholder' => 'Descrição da atividade']) !!}
                    @error('descricao_atividade')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>
    </div>

    <div class="space-y-5">
        @if ($modoEdicao)
            <div class="bg-white rounded-lg shadow-xs px-5 py-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Atividade nº</p>
                <p class="mt-1 text-2xl font-bold text-gray-800">{{ $atividade->id }}</p>
            </div>
        @endif

        <section class="bg-white rounded-lg shadow-xs px-5 py-5" x-data="{ enviando: false }" x-init="$el.closest('form').addEventListener('submit', () => enviando = true)">
            <button type="submit" :disabled="enviando"
                    class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-green-600 text-white text-sm font-semibold shadow-md hover:bg-green-700 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                <span x-show="!enviando">{{ $modoEdicao ? 'Salvar alterações' : 'Cadastrar atividade' }}</span>
                <span x-show="enviando" style="display: none;">Salvando...</span>
            </button>
            <a href="{{ route('admin.empresa-atividades.index', ['empresa-id' => $atividade->empresa_id]) }}"
               class="w-full mt-3 inline-flex items-center justify-center px-5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancelar
            </a>
        </section>
    </div>
</div>
