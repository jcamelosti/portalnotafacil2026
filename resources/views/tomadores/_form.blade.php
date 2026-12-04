{{--
    Formulário de tomador nacional (criar/editar).
    - name="Form1" no <form> é exigido por Formata_Cpf_Cnpj/Valida_Cpf_Cnpj (public/js/fn_geral.js).
    - IDs usados pelos scripts: txtCpfCnpj, phone_fixo, whatsapp, cep, street, number, district, uf_id, cidade_id.
--}}
@php
    $modoEdicao = request()->routeIs('tomadores.edit');
    // Remove a opção "Selecione" (chave 0): o Tom Select usa placeholder
    $opcoesUf = array_filter($estados, fn ($k) => (string) $k !== '0', ARRAY_FILTER_USE_KEY);
    $opcoesCidade = array_filter($cidades, fn ($k) => (string) $k !== '0', ARRAY_FILTER_USE_KEY);
    $cidadeAtual = old('cidade_id', $empresa->cidade_id ?: null);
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
                    <p class="text-xs text-gray-500">Dados cadastrais do tomador do serviço</p>
                </div>
            </header>
            <div class="px-5 py-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">CPF/CNPJ <span class="text-red-600">*</span></span>
                    {!! Form::text('cpf_cnpj', !empty($empresa->cpf_cnpj) ? $empresa->cpf_cnpj_fmt : '', [
                        'onkeypress' => 'Formata_Cpf_Cnpj(this.name,event);',
                        'onkeyup' => 'Formata_Cpf_Cnpj(this.name,event);',
                        'onblur' => 'Valida_Cpf_Cnpj(this.name,event);',
                        'onpaste' => 'return true;',
                        'id' => 'txtCpfCnpj',
                        'required',
                        'inputmode' => 'numeric',
                        'autocomplete' => 'off',
                        'class' => $classeCampo,
                        'placeholder' => '000.000.000-00 ou 00.000.000/0000-00',
                    ]) !!}
                    @error('cpf_cnpj')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Inscrição municipal</span>
                    {!! Form::text('inscricao_municipal', $empresa->inscricao_municipal, ['maxlength' => 15, 'inputmode' => 'numeric', 'class' => $classeCampo, 'placeholder' => 'Somente números', 'id' => 'inscricao_municipal']) !!}
                    @error('inscricao_municipal')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Razão social / Nome <span class="text-red-600">*</span></span>
                    {!! Form::text('razao_social', $empresa->razao_social, ['maxlength' => '100', 'required', 'class' => $classeCampo, 'placeholder' => 'Razão social ou nome completo']) !!}
                    @error('razao_social')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Nome fantasia</span>
                    {!! Form::text('nome_fantasia', $empresa->nome_fantasia, ['maxlength' => '255', 'class' => $classeCampo, 'placeholder' => 'Nome fantasia']) !!}
                    @error('nome_fantasia')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>
            </div>
        </section>

        {{-- CONTATO --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">2</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Contato</h2>
                    <p class="text-xs text-gray-500">O e-mail pode ser usado para o envio da nota</p>
                </div>
            </header>
            <div class="px-5 py-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">E-mail</span>
                    {!! Form::text('email', $empresa->email, ['maxlength' => '255', 'class' => $classeCampo, 'placeholder' => 'contato@empresa.com.br']) !!}
                    @error('email')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Telefone fixo/celular</span>
                    {!! Form::text('telefone1', $empresa->telefone1, ['class' => $classeCampo, 'inputmode' => 'tel', 'placeholder' => '(00) 0000-0000', 'id' => 'phone_fixo']) !!}
                    @error('telefone1')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm">
                    <span class="font-medium text-gray-700">WhatsApp</span>
                    {!! Form::text('telefone2', $empresa->telefone2, ['class' => $classeCampo, 'inputmode' => 'tel', 'placeholder' => '(00) 00000-0000', 'id' => 'whatsapp']) !!}
                    @error('telefone2')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>
            </div>
        </section>

        {{-- ENDEREÇO --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">3</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Endereço</h2>
                    <p class="text-xs text-gray-500">Informe o CEP para preencher o endereço automaticamente</p>
                </div>
            </header>
            <div class="px-5 py-4 grid grid-cols-1 md:grid-cols-6 gap-4">
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">CEP <span class="text-red-600">*</span></span>
                    {!! Form::text('cep', $empresa->cep, ['required', 'inputmode' => 'numeric', 'autocomplete' => 'off', 'class' => 'cep ' . $classeCampo, 'placeholder' => '00000-000', 'id' => 'cep']) !!}
                    <p id="cep-status" class="mt-1 text-xs text-gray-500" aria-live="polite"></p>
                    @error('cep')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-4">
                    <span class="font-medium text-gray-700">Logradouro <span class="text-red-600">*</span></span>
                    {!! Form::text('logradouro', $empresa->logradouro, ['required', 'class' => $classeCampo, 'placeholder' => 'Rua, avenida, quadra, lote', 'id' => 'street']) !!}
                    @error('logradouro')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Número <span class="text-red-600">*</span></span>
                    {!! Form::text('numero', $empresa->numero, ['required', 'maxlength' => '6', 'class' => $classeCampo, 'placeholder' => '123 ou S/N', 'id' => 'number']) !!}
                    @error('numero')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-4">
                    <span class="font-medium text-gray-700">Complemento <span class="text-red-600">*</span></span>
                    {!! Form::text('complemento', $empresa->complemento, ['required', 'maxlength' => '60', 'class' => $classeCampo, 'placeholder' => 'Sala, bloco, apto (ou "Não há")']) !!}
                    @error('complemento')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Bairro <span class="text-red-600">*</span></span>
                    {!! Form::text('bairro', $empresa->bairro, ['maxlength' => '255', 'required', 'class' => $classeCampo, 'placeholder' => 'Bairro', 'id' => 'district']) !!}
                    @error('bairro')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-2" for="uf_id">
                    <span class="font-medium text-gray-700">UF <span class="text-red-600">*</span></span>
                    {!! Form::select('uf', $opcoesUf, $uf_id, ['id' => 'uf_id', 'required', 'placeholder' => 'Selecione o estado', 'class' => 'mt-1 w-full text-sm']) !!}
                    @error('uf')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="block text-sm md:col-span-2" for="cidade_id">
                    <span class="font-medium text-gray-700">Cidade <span class="text-red-600">*</span></span>
                    {!! Form::select('cidade_id', $opcoesCidade, $cidadeAtual, ['id' => 'cidade_id', 'required', 'placeholder' => 'Selecione a cidade', 'class' => 'mt-1 w-full text-sm']) !!}
                    @error('cidade_id')<p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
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
    @include('tomadores._form-scripts')
@endsection
