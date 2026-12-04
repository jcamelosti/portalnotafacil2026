{{--
    Formulário compartilhado de criação/edição de serviço (NFS-e Nacional MEI).
    Os selects usam Tom Select (inicializado em _form-scripts):
      - #tomador_select e #local_prestacao_servico_select: busca remota; a opção atual é renderizada aqui.
      - #empresa_cliente_id, #cod_trib_nacional_id e #nbs_id: busca local.
    O nome do form "Form1" é exigido por FormataMoeda() (public/js/fn_geral.js).
--}}
@php
    $modoEdicao = request()->routeIs('servicos-mei.editar');
    $usaEmpresaCliente = $modoEdicao && is_null($servico->tomador_id);

    $tomadorAtual = old('tomador_id', $servico->tomador_id ?? null);
    $opcoesTomador = ($tomadorAtual && isset($tomadoresList[$tomadorAtual]))
        ? [$tomadorAtual => $tomadoresList[$tomadorAtual]]
        : [];

    // Remove o placeholder "Selecione" (chave vazia): o Tom Select usa o atributo placeholder
    $opcoesMunicipio = array_filter($municipios ?? [], fn ($v, $k) => $k !== '' && $k !== null, ARRAY_FILTER_USE_BOTH);

    $descricaoAtual = (string) old('descricao', $servico->descricao ?? '');

    $classeErro = 'border-red-500';
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- COLUNA PRINCIPAL --}}
    <div class="lg:col-span-2 space-y-5">

        {{-- 1. TOMADOR --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">1</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Tomador do serviço</h2>
                    <p class="text-xs text-gray-500">Para quem o serviço foi prestado</p>
                </div>
            </header>
            <div class="px-5 py-4">
                <label class="block text-sm" for="{{ $usaEmpresaCliente ? 'empresa_cliente_id' : 'tomador_select' }}">
                    <span class="font-medium text-gray-700">Cliente <span class="text-red-600">*</span></span>
                </label>
                @if ($usaEmpresaCliente)
                    {!! Form::select('empresa_cliente_id', $empresasList, null, ['required', 'id' => 'empresa_cliente_id', 'class' => 'mt-1 w-full text-sm']) !!}
                @else
                    {!! Form::select('tomador_id', $opcoesTomador, $tomadorAtual, ['required', 'id' => 'tomador_select', 'placeholder' => 'Digite o CNPJ/CPF ou a razão social', 'class' => 'mt-1 w-full text-sm']) !!}
                    <p class="mt-1 text-xs text-gray-500">Digite ao menos uma letra ou número para buscar.</p>
                @endif
                @error('tomador_id')
                    <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </section>

        {{-- 2. LOCAL DA PRESTAÇÃO --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">2</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Local da prestação</h2>
                    <p class="text-xs text-gray-500">Município onde o serviço foi realizado</p>
                </div>
            </header>
            <div class="px-5 py-4">
                <label class="block text-sm" for="local_prestacao_servico_select">
                    <span class="font-medium text-gray-700">Município <span class="text-red-600">*</span></span>
                </label>
                {!! Form::select('local_prestacao', $opcoesMunicipio, null, ['required', 'id' => 'local_prestacao_servico_select', 'placeholder' => 'Digite o nome ou o código IBGE do município', 'class' => 'mt-1 w-full text-sm']) !!}
                @error('local_prestacao')
                    <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </section>

        {{-- 3. SERVIÇO --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">3</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Serviço prestado</h2>
                    <p class="text-xs text-gray-500">Classificação fiscal e descrição que sairá na nota</p>
                </div>
            </header>
            <div class="px-5 py-4 space-y-5">
                <div>
                    <label class="block text-sm" for="cod_trib_nacional_id">
                        <span class="font-medium text-gray-700">Código de tributação nacional <span class="text-red-600">*</span></span>
                    </label>
                    {!! Form::select('cod_trib_nacional_id', $cod_trib_nac ?? [], null, ['required', 'id' => 'cod_trib_nacional_id', 'class' => 'mt-1 w-full text-sm']) !!}
                    @error('cod_trib_nacional_id')
                        <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm" for="nbs_id">
                        <span class="font-medium text-gray-700">Item da NBS <span class="text-red-600">*</span></span>
                    </label>
                    {!! Form::select('nbs_id', $nbs ?? [], null, ['required', 'id' => 'nbs_id', 'class' => 'mt-1 w-full text-sm']) !!}
                    <p class="mt-1 text-xs text-gray-500">Nomenclatura Brasileira de Serviços correspondente ao serviço prestado.</p>
                    @error('nbs_id')
                        <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div x-data="{ total: {{ mb_strlen($descricaoAtual) }}, limite: 2000 }">
                    <div class="flex items-end justify-between">
                        <label class="block text-sm" for="descricao">
                            <span class="font-medium text-gray-700">Descrição do serviço <span class="text-red-600">*</span></span>
                        </label>
                        <span class="text-xs"
                              :class="{ 'text-red-600 font-semibold': limite - total <= 100, 'text-gray-500': limite - total > 100 }">
                            <span x-text="limite - total">{{ 2000 - mb_strlen($descricaoAtual) }}</span> caracteres restantes
                        </span>
                    </div>
                    {!! Form::textarea('descricao', $descricaoAtual, [
                        'id' => 'descricao',
                        'rows' => 6,
                        'maxlength' => 2000,
                        'required',
                        'x-on:input' => 'total = $event.target.value.length',
                        'class' => 'block w-full mt-1 text-sm form-textarea leading-relaxed focus:border-blue-400 focus:outline-none focus:shadow-outline-blue ' . ($errors->has('descricao') ? $classeErro : ''),
                        'placeholder' => 'Descreva o serviço prestado, como deve aparecer na NFS-e',
                    ]) !!}
                    @error('descricao')
                        <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>
    </div>

    {{-- COLUNA LATERAL --}}
    <div class="space-y-5">

        {{-- 4. VALOR --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">4</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Valor</h2>
                    <p class="text-xs text-gray-500">Valor total do serviço</p>
                </div>
            </header>
            <div class="px-5 py-4">
                <label class="block text-sm" for="valor_servico">
                    <span class="font-medium text-gray-700">Valor do serviço <span class="text-red-600">*</span></span>
                </label>
                <div class="relative mt-1">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-sm font-semibold text-gray-500 pointer-events-none">R$</span>
                    {!! Form::text('valor_servico', old('valor_servico', $servico->valor_servico_fmt ?? null), [
                        'id' => 'valor_servico',
                        'maxlength' => 50,
                        'required',
                        'inputmode' => 'numeric',
                        'autocomplete' => 'off',
                        'placeholder' => '0,00',
                        'onkeypress' => 'SoNumeros(event); FormataMoeda(this.name,event);',
                        'onpaste' => 'return false;',
                        'class' => 'block w-full pl-10 text-lg font-semibold text-right form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue ' . ($errors->has('valor_servico') ? $classeErro : ''),
                    ]) !!}
                </div>
                @error('valor_servico')
                    <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </section>

        {{-- AÇÕES --}}
        <section class="bg-white rounded-lg shadow-xs px-5 py-5" x-data="{ enviando: false }" x-init="$el.closest('form').addEventListener('submit', () => enviando = true)">
            <button type="submit" :disabled="enviando"
                    class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-green-600 text-white text-sm font-semibold shadow-md hover:bg-green-700 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                <span x-show="!enviando">{{ $modoEdicao ? 'Salvar alterações' : 'Salvar serviço' }}</span>
                <span x-show="enviando" style="display: none;">Salvando...</span>
            </button>
            <a href="{{ $modoEdicao ? route('servicos-mei.show', $servico->id) : route('servicos-mei.index') }}"
               class="w-full mt-3 inline-flex items-center justify-center px-5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancelar
            </a>
            <p class="mt-4 text-xs text-gray-500 leading-relaxed">
                Salvar <strong>não emite</strong> a nota. Depois de salvo, confira os dados e use <strong>Transmitir NFS-e</strong> na visualização do serviço.
            </p>
        </section>
    </div>
</div>
