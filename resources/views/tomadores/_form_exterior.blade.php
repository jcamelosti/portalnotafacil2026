{{--
    Formulário de tomador residente no exterior (criar/editar).
    Usa $empresa (enviada por create_ext e edit). cidade_id = 99999 ("FORA DO PAÍS") é definido no controller.
--}}
@php
    $modoEdicao = request()->routeIs('tomadores.edit');
    $naoNifAtual = (string) old('nao_nif', $empresa->nao_nif ?? '');
    $classeCampo = 'block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
@endphp

@include('components.mensagens')

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- COLUNA PRINCIPAL --}}
    <div class="lg:col-span-2 space-y-5">

        {{-- IDENTIFICAÇÃO --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">1</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Identificação</h2>
                    <p class="text-xs text-gray-500">Pessoa ou empresa domiciliada fora do Brasil</p>
                </div>
            </header>
            <div class="px-5 py-4 grid grid-cols-1 md:grid-cols-2 gap-4" x-data="{ naoNif: '{{ $naoNifAtual }}' }">
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Nome da pessoa/empresa <span class="text-red-600">*</span></span>
                    {!! Form::text('razao_social', $empresa->razao_social, ['maxlength' => '100', 'required', 'class' => $classeCampo, 'placeholder' => 'Nome completo ou razão social']) !!}
                    @error('razao_social')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm">
                    <span class="font-medium text-gray-700">NIF</span>
                    <select id="nao_nif" name="nao_nif" x-model="naoNif" class="block w-full mt-1 text-sm form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue">
                        <option value="" {{ $naoNifAtual === '' ? 'selected' : '' }}>0 - Informar NIF</option>
                        <option value="1" {{ $naoNifAtual === '1' ? 'selected' : '' }}>1 - Dispensado do NIF</option>
                        <option value="2" {{ $naoNifAtual === '2' ? 'selected' : '' }}>2 - Não exigência do NIF</option>
                    </select>
                    @error('nao_nif')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                {{-- Sempre renderizado; desabilitado (não enviado nem obrigatório) quando o NIF não é informado --}}
                <label class="block text-sm" id="containerNif" x-show="naoNif === ''">
                    <span class="font-medium text-gray-700">Número de Identificação Fiscal (NIF) <span class="text-red-600">*</span></span>
                    {!! Form::text('nif', $empresa->nif, ['required', 'x-bind:disabled' => "naoNif !== ''", 'class' => $classeCampo, 'placeholder' => 'NIF do país de origem', 'id' => 'nif']) !!}
                    @error('nif')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>
            </div>
        </section>

        {{-- CONTATO --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">2</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Contato</h2>
                </div>
            </header>
            <div class="px-5 py-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">E-mail</span>
                    {!! Form::text('email', $empresa->email, ['maxlength' => '255', 'class' => $classeCampo, 'placeholder' => 'contact@company.com']) !!}
                    @error('email')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Telefone</span>
                    {!! Form::text('telefone1', $empresa->telefone1, ['class' => $classeCampo, 'inputmode' => 'tel', 'placeholder' => '+1 212 555 0100', 'id' => 'phone_fixo']) !!}
                    <p class="mt-1 text-xs text-gray-500">Código do país + código da localidade + número.</p>
                    @error('telefone1')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>
            </div>
        </section>

        {{-- ENDEREÇO NO EXTERIOR --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">3</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Endereço no exterior</h2>
                </div>
            </header>
            <div class="px-5 py-4 grid grid-cols-1 md:grid-cols-6 gap-4">
                <label class="block text-sm md:col-span-4" for="pais">
                    <span class="font-medium text-gray-700">País <span class="text-red-600">*</span></span>
                    {!! Form::select('pais', $paises, $empresa->pais, ['id' => 'pais', 'required', 'placeholder' => 'Selecione o país', 'class' => 'mt-1 w-full text-sm']) !!}
                    @error('pais')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Código do país (BACEN) <span class="text-red-600">*</span></span>
                    {!! Form::text('codigo_pais_bacen', $empresa->codigo_pais_bacen, ['required', 'inputmode' => 'numeric', 'class' => $classeCampo, 'placeholder' => '0000', 'id' => 'codigo_pais_bacen']) !!}
                    @error('codigo_pais_bacen')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-4">
                    <span class="font-medium text-gray-700">Endereço <span class="text-red-600">*</span></span>
                    {!! Form::text('logradouro', $empresa->logradouro, ['required', 'class' => $classeCampo, 'placeholder' => '5th Avenue', 'id' => 'street']) !!}
                    @error('logradouro')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Número <span class="text-red-600">*</span></span>
                    {!! Form::text('numero', $empresa->numero, ['required', 'class' => $classeCampo, 'placeholder' => '1001', 'id' => 'numero']) !!}
                    @error('numero')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-3">
                    <span class="font-medium text-gray-700">Complemento</span>
                    {!! Form::text('complemento', $empresa->complemento, ['class' => $classeCampo, 'placeholder' => 'Suite 1200', 'id' => 'complemento']) !!}
                    @error('complemento')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-3">
                    <span class="font-medium text-gray-700">Bairro <span class="text-red-600">*</span></span>
                    {!! Form::text('bairro', $empresa->bairro, ['required', 'class' => $classeCampo, 'placeholder' => 'Manhattan', 'id' => 'bairro']) !!}
                    @error('bairro')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Cidade <span class="text-red-600">*</span></span>
                    {!! Form::text('cidade', $empresa->getAttributes()['cidade'] ?? null, ['required', 'class' => $classeCampo, 'placeholder' => 'New York', 'id' => 'cidade']) !!}
                    @error('cidade')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Estado/província/região <span class="text-red-600">*</span></span>
                    {!! Form::text('provincia', $empresa->provincia, ['required', 'class' => $classeCampo, 'placeholder' => 'New York', 'id' => 'provincia']) !!}
                    @error('provincia')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Código postal (ZIP) <span class="text-red-600">*</span></span>
                    {!! Form::text('cep', $empresa->cep, ['required', 'class' => $classeCampo, 'placeholder' => '10001', 'id' => 'cep_exterior']) !!}
                    @error('cep')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>
            </div>
        </section>
    </div>

    {{-- COLUNA LATERAL --}}
    <div class="space-y-5">
        @if ($modoEdicao)
            <div class="bg-white rounded-lg shadow-xs px-5 py-4">
                <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Tomador nº</p>
                <p class="mt-1 text-2xl font-bold text-gray-800">{{ $empresa->id }}</p>
            </div>
        @endif

        <section class="bg-white rounded-lg shadow-xs px-5 py-5" x-data="{ enviando: false }" x-init="$el.closest('form').addEventListener('submit', () => enviando = true)">
            <button type="submit" :disabled="enviando"
                    class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-green-600 text-white text-sm font-semibold shadow-md hover:bg-green-700 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                <span x-show="!enviando">{{ $modoEdicao ? 'Salvar alterações' : 'Salvar tomador' }}</span>
                <span x-show="enviando" style="display: none;">Salvando...</span>
            </button>
            <a href="{{ route('tomadores.index') }}"
               class="w-full mt-3 inline-flex items-center justify-center px-5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancelar
            </a>
            <p class="mt-4 text-xs text-gray-500 leading-relaxed">Campos com <span class="text-red-600">*</span> são obrigatórios.</p>
        </section>
    </div>
</div>

@section('jquery')
<link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
<script>
    new TomSelect('#pais', { create: false, maxOptions: 300, sortField: { field: 'text' } });
</script>
<style>
    .ts-wrapper { margin-top: .25rem; }
    .ts-wrapper .ts-control { border-radius: .375rem; padding: .55rem .75rem; border-color: #d2d6dc; min-height: 42px; font-size: .875rem; }
    .ts-wrapper.focus .ts-control { border-color: #76a9fa; box-shadow: 0 0 0 3px rgba(118, 169, 250, .45); }
</style>
@endsection
