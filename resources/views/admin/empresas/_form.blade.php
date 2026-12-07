{{--
    Formulário de edição de empresa no admin (Admin\EmpresasController@update grava $request->all()).
    - Os nomes dos campos são os mesmos de antes, exceto "permite_desc_incond" e "permite_desc_cond":
      antes os três selects se chamavam "permite_deducao" e o último sobrescrevia os demais.
    - UF/cidade (todos os municípios), máscaras e busca de CEP: tomadores._form-scripts.
--}}
@php
    $ehMei = $empresa->is_mei == '1';
    $opcoesUf = array_filter($estados, fn ($v, $k) => (string) $k !== '0', ARRAY_FILTER_USE_BOTH);
    $opcoesCidade = array_filter($cidades, fn ($v, $k) => (string) $k !== '0' && $k !== '', ARRAY_FILTER_USE_BOTH);
    $opcoesUsuario = array_filter($usuarios, fn ($v, $k) => $k !== '', ARRAY_FILTER_USE_BOTH);
    $simNao = [1 => 'Sim', 2 => 'Não'];
    // Só 1 envia o e-mail (EmissorAmbienteNacionalService); 0 (padrão do banco) e 2 = não envia.
    $disparaEmail = (string) $empresa->disparar_email_tomador === '1' ? '1' : '2';

    $inp = 'block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
    $sel = 'block w-full mt-1 text-sm form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
    $ro = 'block w-full mt-1 text-sm form-input bg-gray-100 text-gray-600';
@endphp

@include('components.mensagens')

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- COLUNA PRINCIPAL --}}
    <div class="lg:col-span-2 space-y-5">

        {{-- 1. IDENTIFICAÇÃO --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">1</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Identificação</h2>
                    <p class="text-xs text-gray-500">Dados cadastrais da empresa</p>
                </div>
            </header>
            <div class="px-5 py-4 grid md:grid-cols-2 gap-4">
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Razão social <span class="text-red-600">*</span></span>
                    {!! Form::text('razao_social', null, ['maxlength' => '255', 'required', 'class' => $inp, 'placeholder' => 'Razão social']) !!}
                    @error('razao_social')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Nome fantasia</span>
                    {!! Form::text('nome_fantasia', null, ['maxlength' => '255', 'class' => $inp, 'placeholder' => 'Nome fantasia']) !!}
                    @error('nome_fantasia')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">CPF/CNPJ <span class="text-red-600">*</span></span>
                    {!! Form::text('cpf_cnpj', null, ['required', 'class' => $inp, 'placeholder' => 'CNPJ ou CPF da empresa', 'id' => 'cpf_cnpj']) !!}
                    @error('cpf_cnpj')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Inscrição municipal</span>
                    {!! Form::text('inscricao_municipal', null, ['maxlength' => '20', 'class' => $inp, 'placeholder' => 'Inscrição municipal']) !!}
                    @error('inscricao_municipal')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Porte</span>
                    {!! Form::text('porte_empresa', null, ['maxlength' => '255', 'readonly', 'class' => $ro, 'placeholder' => 'Preenchido pela Receita Federal']) !!}
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Natureza jurídica</span>
                    {!! Form::text('natureza_juridica', null, ['maxlength' => '255', 'readonly', 'class' => $ro, 'placeholder' => 'Preenchido pela Receita Federal']) !!}
                </label>
            </div>
        </section>

        {{-- 2. CONTATO --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">2</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Contato</h2>
                    <p class="text-xs text-gray-500">E-mail e telefones da empresa</p>
                </div>
            </header>
            <div class="px-5 py-4 grid md:grid-cols-3 gap-4">
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">E-mail</span>
                    {!! Form::text('email', !empty($empresa->email) ? $empresa->email : '', ['maxlength' => '255', 'class' => $inp, 'placeholder' => 'contato@empresa.com.br']) !!}
                    @error('email')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Telefone fixo/celular <span class="text-red-600">*</span></span>
                    {!! Form::text('telefone1', !empty($empresa->telefone1) ? $empresa->telefone1 : '', ['required', 'class' => $inp, 'placeholder' => '(00) 0000-0000', 'id' => 'phone_fixo']) !!}
                    @error('telefone1')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">WhatsApp</span>
                    {!! Form::text('telefone2', !empty($empresa->telefone2) ? $empresa->telefone2 : '', ['class' => $inp, 'placeholder' => '(00) 00000-0000', 'id' => 'whatsapp']) !!}
                    @error('telefone2')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>

        {{-- 3. ENDEREÇO --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">3</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Endereço</h2>
                    <p class="text-xs text-gray-500">Informe o CEP: o endereço é preenchido automaticamente</p>
                </div>
            </header>
            <div class="px-5 py-4 grid md:grid-cols-6 gap-4">
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">CEP <span class="text-red-600">*</span></span>
                    {!! Form::text('cep', !empty($empresa->cep) ? $empresa->cep : '', ['required', 'class' => $inp, 'placeholder' => '00000-000', 'id' => 'cep']) !!}
                    <span id="cep-status" class="mt-1 text-xs text-gray-500"></span>
                    @error('cep')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm md:col-span-4">
                    <span class="font-medium text-gray-700">Logradouro <span class="text-red-600">*</span></span>
                    {!! Form::text('logradouro', !empty($empresa->logradouro) ? $empresa->logradouro : '', ['required', 'class' => $inp, 'placeholder' => 'Rua X, Quadra Y, Lote B', 'id' => 'street']) !!}
                    @error('logradouro')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Número</span>
                    {!! Form::text('numero', !empty($empresa->numero) ? $empresa->numero : ' ', ['maxlength' => '6', 'class' => $inp, 'placeholder' => 'Deixe vazio se não houver', 'id' => 'number']) !!}
                    @error('numero')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Complemento</span>
                    {!! Form::text('complemento', !empty($empresa->complemento) ? $empresa->complemento : '', ['maxlength' => '255', 'class' => $inp, 'placeholder' => 'Sala, bloco...']) !!}
                    @error('complemento')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Bairro <span class="text-red-600">*</span></span>
                    {!! Form::text('bairro', null, ['maxlength' => '255', 'required', 'class' => $inp, 'placeholder' => 'Bairro', 'id' => 'district']) !!}
                    @error('bairro')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <div class="block text-sm md:col-span-2">
                    <label for="uf_id" class="font-medium text-gray-700">UF <span class="text-red-600">*</span></label>
                    {!! Form::select('uf', $opcoesUf, $uf_id, ['id' => 'uf_id', 'required', 'placeholder' => 'Selecione o estado', 'class' => $sel]) !!}
                    @error('uf')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </div>
                <div class="block text-sm md:col-span-4">
                    <label for="cidade_id" class="font-medium text-gray-700">Município <span class="text-red-600">*</span></label>
                    {!! Form::select('cidade_id', $opcoesCidade, $empresa->cidade_id, ['id' => 'cidade_id', 'required', 'placeholder' => 'Selecione o município', 'class' => $sel]) !!}
                    @error('cidade_id')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </div>
            </div>
        </section>

        {{-- 4. CONFIGURAÇÃO FISCAL --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">4</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Configuração fiscal</h2>
                    <p class="text-xs text-gray-500">Enquadramento e permissões da NFS-e</p>
                </div>
            </header>
            <div class="px-5 py-4 grid md:grid-cols-3 gap-4">
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Empresa é MEI? <span class="text-red-600">*</span></span>
                    {!! Form::select('is_mei', [1 => 'Sim', 0 => 'Não'], $empresa->is_mei, ['required', 'class' => $sel]) !!}
                    @error('is_mei')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Optante pelo Simples Nacional? <span class="text-red-600">*</span></span>
                    {!! Form::select('is_optante_simples_nac', $simNao, $empresa->is_optante_simples_nac, ['required', 'class' => $sel]) !!}
                    @error('is_optante_simples_nac')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Enviar XML/DANFSe ao tomador <span class="text-red-600">*</span></span>
                    {!! Form::select('disparar_email_tomador', $simNao, $disparaEmail, ['required', 'class' => $sel]) !!}
                    @error('disparar_email_tomador')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Permite dedução? <span class="text-red-600">*</span></span>
                    {!! Form::select('permite_deducao', $simNao, $empresa->permite_deducao, ['required', 'class' => $sel]) !!}
                    @error('permite_deducao')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Permite desc. incondicionado? <span class="text-red-600">*</span></span>
                    {!! Form::select('permite_desc_incond', $simNao, $empresa->permite_desc_incond, ['required', 'class' => $sel]) !!}
                    @error('permite_desc_incond')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Permite desc. condicionado? <span class="text-red-600">*</span></span>
                    {!! Form::select('permite_desc_cond', $simNao, $empresa->permite_desc_cond, ['required', 'class' => $sel]) !!}
                    @error('permite_desc_cond')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>

                @if (count($atividades) > 1)
                    <label class="block text-sm md:col-span-3">
                        <span class="font-medium text-gray-700">Atividade no município <span class="text-red-600">*</span></span>
                        {!! Form::select('empresa_atividade_id', $atividades, $empresa->empresa_atividade_id, ['required', 'class' => $sel]) !!}
                        @error('empresa_atividade_id')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                    </label>
                @endif
            </div>
        </section>

        {{-- 5. EMISSÃO DE NFS-e --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">5</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Emissão de NFS-e</h2>
                    <p class="text-xs text-gray-500">{{ $ehMei ? 'Numeração da DPS (MEI)' : 'Campos importantes para a NFS-e Nacional' }}</p>
                </div>
            </header>
            <div class="px-5 py-4 grid md:grid-cols-2 gap-4">
                @if ($ehMei)
                    <label class="block text-sm">
                        <span class="font-medium text-gray-700">Número do próximo DPS</span>
                        {!! Form::text('num_ultimo_dps', null, ['maxlength' => '6', 'class' => $inp, 'placeholder' => 'Deixe vazio se não houver']) !!}
                        @error('num_ultimo_dps')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-sm">
                        <span class="font-medium text-gray-700">Série DPS</span>
                        {!! Form::text('serie_dps', null, ['maxlength' => '6', 'class' => $inp, 'placeholder' => 'Deixe vazio se não houver']) !!}
                        @error('serie_dps')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                    </label>
                @else
                    <label class="block text-sm">
                        <span class="font-medium text-gray-700">Provedor de emissão <span class="text-red-600">*</span></span>
                        {!! Form::select('sigla_provedor', $provedores, $empresa->sigla_provedor, ['required', 'class' => $sel]) !!}
                        <span class="mt-1 block text-xs text-gray-500">"Outros provedores" sincroniza a empresa na FocusNFe ao salvar.</span>
                        @error('sigla_provedor')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-sm">
                        <span class="font-medium text-gray-700">Ambiente de emissão <span class="text-red-600">*</span></span>
                        {!! Form::select('ambiente_emissao', $ambientes_emissao, $empresa->ambiente_emissao, ['required', 'class' => $sel]) !!}
                        @error('ambiente_emissao')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-sm">
                        <span class="font-medium text-gray-700">Situação perante o Simples Nacional <span class="text-red-600">*</span></span>
                        {!! Form::select('op_simp_nac', $situacao_simples_nacional, $empresa->op_simp_nac, ['required', 'class' => $sel]) !!}
                        <span class="mt-1 block text-xs text-gray-500">Recalculado ao salvar a partir de "Optante pelo Simples Nacional" e "MEI".</span>
                        @error('op_simp_nac')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-sm">
                        <span class="font-medium text-gray-700">Regime especial de tributação municipal <span class="text-red-600">*</span></span>
                        {!! Form::select('tp_regime_esp_trib_mun', $tipos_regime_esp_trib_mun, $empresa->tp_regime_esp_trib_mun, ['required', 'class' => $sel]) !!}
                        @error('tp_regime_esp_trib_mun')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                    </label>

                    {{-- Exibido conforme a situação já salva (ME/EPP ou MEI), como antes. --}}
                    @if ($empresa->op_simp_nac == 3 || $empresa->op_simp_nac == 2)
                        <label class="block text-sm md:col-span-2">
                            <span class="font-medium text-gray-700">Regime de apuração tributária pelo Simples Nacional <span class="text-red-600">*</span></span>
                            {!! Form::select('tp_reg_apuracao_sn', $regimes_apuracao_sn, $empresa->tp_reg_apuracao_sn, ['required', 'class' => $sel]) !!}
                            @error('tp_reg_apuracao_sn')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                        </label>
                    @endif

                    <label class="block text-sm">
                        <span class="font-medium text-gray-700">Número do último DPS</span>
                        {!! Form::text('num_ultimo_dps', null, ['maxlength' => '6', 'class' => $inp, 'placeholder' => 'Deixe vazio se não houver']) !!}
                        @error('num_ultimo_dps')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-sm">
                        <span class="font-medium text-gray-700">Série DPS</span>
                        {!! Form::text('serie_dps', null, ['maxlength' => '6', 'class' => $inp, 'placeholder' => 'Deixe vazio se não houver']) !!}
                        @error('serie_dps')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                    </label>
                @endif
            </div>
        </section>
    </div>

    {{-- COLUNA LATERAL --}}
    <div class="space-y-5">
        <div class="bg-white rounded-lg shadow-xs px-5 py-4">
            <p class="text-xs font-semibold uppercase text-gray-500">Empresa nº</p>
            <p class="mt-1 text-2xl font-bold text-gray-800">{{ $empresa->id }}</p>
        </div>

        {{-- Responsável e plano --}}
        <section class="bg-white rounded-lg shadow-xs px-5 py-4 space-y-4">
            <div>
                <label for="user_id" class="block text-sm font-medium text-gray-700">Responsável <span class="text-red-600">*</span></label>
                {!! Form::select('user_id', $opcoesUsuario, $empresa->user_id, ['id' => 'user_id', 'required', 'placeholder' => 'Selecione o usuário', 'class' => $sel]) !!}
                @error('user_id')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
            </div>
            <div>
                <label for="plano_id" class="block text-sm font-medium text-gray-700">Plano <span class="text-red-600">*</span></label>
                {!! Form::select('plano_id', $planos, $empresa->plano_id, ['id' => 'plano_id', 'required', 'class' => $sel]) !!}
                @error('plano_id')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
            </div>
            <div>
                <label for="gateway_pagamento" class="block text-sm font-medium text-gray-700">Gateway de pagamento <span class="text-red-600">*</span></label>
                {!! Form::select('gateway_pagamento', \App\Models\Empresa::getGatewaysPagamento(), $empresa->gateway_pagamento ?: \App\Models\Empresa::GATEWAY_PADRAO, ['id' => 'gateway_pagamento', 'required', 'class' => $sel]) !!}
                @error('gateway_pagamento')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
            </div>
        </section>

        <section class="bg-white rounded-lg shadow-xs px-5 py-5" x-data="{ enviando: false }" x-init="$el.closest('form').addEventListener('submit', () => enviando = true)">
            <button type="submit" :disabled="enviando"
                    class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-green-600 text-white text-sm font-semibold shadow-md hover:bg-green-700 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                <span x-show="!enviando">Salvar alterações</span>
                <span x-show="enviando" style="display: none;">Salvando...</span>
            </button>
            <a href="{{ route('admin.empresas.index') }}"
               class="w-full mt-3 inline-flex items-center justify-center px-5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancelar
            </a>
            <p class="mt-4 text-xs text-gray-500 leading-relaxed">
                Ao salvar, os CNAEs são sincronizados (OpenCNPJ) e as atividades da LC 116 são atualizadas em segundo plano.
            </p>
        </section>
    </div>
</div>

@section('jquery')
    @include('tomadores._form-scripts')
    @include('admin.empresas._mascara-documento')
    <script>
        new TomSelect('#user_id', { create: false, maxOptions: 500 });
    </script>
@endsection
