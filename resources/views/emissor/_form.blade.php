@include('components.mensagens')

<div class="flex flex-wrap" id="tabs-id">
    <div class="w-full h-full">
        <div class="relative flex flex-col min-w-0 break-words bg-white w-full mb-6 shadow-xs rounded-lg">
            <div class="px-5 py-5 flex-auto">
                <div class="tab-content tab-space">
                    <div class="block" id="tab-profile">
                        <input type="hidden" value="{{$tomador->id}}" name="tomador_id"/>

                        <div class="grid grid-cols-1 gap-1">
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Competência
                            </label>

                            <input
                                id="data" type="date" value="{{ $data_competencia }}" name="data_competencia"
                                class="block w-full text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue" style="max-width: 16rem;"
                                placeholder="dd/mm/aaaa"
                            >
                        </div>

                        <div class="flex flex-wrap items-center justify-between mt-6 mb-4 px-4 py-3 rounded-lg bg-blue-50 border-l-4 border-blue-500 text-sm text-blue-900">
                            <h4 class="mr-4">
                                <span class="block text-xs font-semibold uppercase tracking-wide text-blue-700">Tomador do serviço</span>
                                <span class="block mt-1 font-semibold">{{ $tomador->razao_social}} - {{ $tomador->cpf_cnpj}}</span>
                            </h4>
                            {{-- type="button": não pode submeter o Form1. Abre o modal emissor._modal_trocar_tomador (fora do form). --}}
                            <button type="button" id="btnTrocarTomador"
                                    onclick="window.dispatchEvent(new CustomEvent('abrir-troca-tomador'))"
                                    class="inline-flex items-center px-3 py-2 my-1 rounded-lg border border-blue-300 bg-white text-xs font-semibold text-blue-700 hover:bg-blue-600 hover:text-white transition">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m16 3 4 4-4 4"/><path d="M20 7H4"/><path d="m8 21-4-4 4-4"/><path d="M4 17h16"/></svg>
                                Trocar tomador
                            </button>
                        </div>
                        
                         <h4 class="flex items-center mt-6 mb-4 pb-2 border-b border-gray-200 text-sm font-semibold uppercase tracking-wide text-gray-800"><span class="flex-shrink-0 w-1 h-5 mr-3 rounded-full bg-blue-600"></span>
                            Identificação dos Serviços
                        </h4>
                        
                        <div class="grid grid-cols-1 gap-1">
                            <label class="block text-sm">
                                <span class="text-gray-700 ">Descrição dos Serviços(*) - Caracteres Restantes:</span>
                                <span id="LblLines" class="aspLabel">2000</span>
                                {!!
                                Form::textarea('txtDescServicos', $nota['txtDescServicos'] ?? null, [
                                    'name'=>"txtDescServicos",
                                    'id'=>"txtDescServicos",
                                    'style'=>"height: 60px !important;",
                                    'onblur'=>"ReplaceMaxLenght(this, 2000);",
                                    'onkeydown'=>"qtd_caracCont('txtDescServicos', 'LblLines',2000, event)",
                                    'maxlength'=>"2000",

                                    'required',
                                    'class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input',
                                    'placeholder'=>'Descrição do Serviço - Este Campo é Obrigatório',
                                ]) !!}
                            </label>
                        </div>
                        <!--
                            NOVO FORMULÁRIO DAQUI PARA BAIXO                       
                        -->
                        <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                            <label class="block text-sm">
                                <span class="text-gray-700 ">Atividade Municipal:</span>
                                {!! Form::select('empresa_atividade_id', isset($atividades) ? $atividades : []
                                ,$nota['empresa_atividade_id'] ?? null, ['required','class'=>'block w-full mt-1 text-sm  
                                px-3 py-1.5
                                form-select
                                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray', 'id'=>"empresa_atividade_id"]) !!}
                                @if ($errors->has('empresa_atividade_id'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{{ $errors->first('empresa_atividade_id') }}</strong>
                                </span>
                                @endif
                            </label>

                            <label class="block text-sm">
                                <span class="text-gray-700 ">Tributação Nacional:</span>
                                {!! Form::select('cTribNac', isset($cod_trib_nac) ? $cod_trib_nac : []
                                ,$nota['cTribNac'] ?? null, ['required', 'id' => 'cTribNac','class'=>'block w-full mt-1 text-sm  
                                px-3 py-1.5
                                form-select
                                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                @if ($errors->has('cTribNac'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{{ $errors->first('cTribNac') }}</strong>
                                </span>
                                @endif
                            </label>

                            <label class="block text-sm">
                                <span class="text-gray-700 ">Nbs:</span>
                                {!! Form::select('nbs', []
                                ,$nota['nbs'] ?? null, ['required','disabled', 'id' => 'nbs', 'style' => 'width: 100%','class'=>'select2 block w-full mt-1 text-sm  
                                px-3 py-1.5
                                form-select
                                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                @if ($errors->has('nbs'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{{ $errors->first('nbs') }}</strong>
                                </span>
                                @endif
                            </label>
                        </div>
                        
                        <div class="grid md:grid-cols-5 gap-1">
                            <label class="block text-sm">
                                <span class="text-gray-700 ">Valor Total dos Serviços(*):</span>
                                        {!! Form::text('txtTotal', old('txtTotal', $nota['txtTotal'] ?? null), [
                                            'placeholder'=> "0,00",
                                            'name'=>'txtTotal',
                                            'required',
                                            'type'=>"text", 'maxlength'=>"50", 'id'=>"txtTotal", 'class'=>"block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input",
                                            'onkeypress'=>"SoNumeros(event); FormataMoeda(this.name,event);",
                                            'onpaste'=>"return false;",
                                            'onblur'=>""
                                    ])
                                !!}
                                @if ($errors->has('txtTotal'))
                                    <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtTotal') }}</strong>
                                    </span>
                                @endif
                            </label>
                            
                            <label style="{{ $dados_cadastrais['permiteDescontoCondicionado'] == 2 ? 'display: none' : '' }}" class="block text-sm">
                                <span class="text-gray-700 ">Desconto Condic. *:</span>
                                <input name="txtDescontoCondicionado" type="text" maxlength="20" placeholder="0,00" id="txtDescontoCondicionado" class="block w-full mt-1 text-sm  
              focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
              :shadow-outline-gray form-input" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;" onblur="">
                            </label>

                            <label style="{{ $dados_cadastrais['permiteDescontoIncondicionado'] == 2 ? 'display: none' : '' }}" class="block text-sm">
                                <span class="text-gray-700 ">Desconto Incondic. *:</span>
                                <input name="txtDescontoInCondicionado" type="text" maxlength="20" id="txtDescontoInCondicionado" placeholder="0,00" class="block w-full mt-1 text-sm  
              focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
              :shadow-outline-gray form-input" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;" onblur="">
                            </label>
                        </div>

                        <div id="grupoDadosObra" style="display: none">
                            <h4 class="flex items-center mt-6 mb-4 pb-2 border-b border-gray-200 text-sm font-semibold uppercase tracking-wide text-gray-800"><span class="flex-shrink-0 w-1 h-5 mr-3 rounded-full bg-blue-600"></span>
                                Dados Relacionados à Obra de Construção Cívil
                            </h4>
                            
                            <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Inscrição Imobiliária:</span>
                                    {!! Form::text('txtInscImob', old('txtInscImob', $nota['txtInscImob'] ?? null), ['class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'', 'id'=>'txtInscImob']) !!}
                                    @if ($errors->has('txtInscImob'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtInscImob') }}</strong>
                                    </span>
                                    @endif
                                </label>

                                 <label class="block text-sm">
                                    <span class="text-gray-700 ">CEP:</span>
                                    {!! Form::text('txtCepObras', old('txtCepObras', $nota['txtCepObras'] ?? null), ['required', 'maxlength'=>'9' ,'class'=>'cep block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'', 'id'=>'txtCepObras']) !!}
                                    @if ($errors->has('txtCepObras'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtCepObras') }}</strong>
                                    </span>
                                    @endif
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Logradouro:</span>
                                    {!! Form::text('txtEnderecoObras', old('txtEnderecoObras', $nota['txtEnderecoObras'] ?? null), ['required','class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'', 'id'=>'txtEnderecoObras']) !!}
                                    @if ($errors->has('logradouro'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtEnderecoObras') }}</strong>
                                    </span>
                                    @endif
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Número:</span>
                                    {!! Form::text('txtNumeroObras', old('txtNumeroObras', $nota['txtNumeroObras'] ?? null), ['required','maxlength' => '6','class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'Se não Possui deixe informe 0(Zero)','id'=>'txtNumeroObras']) !!}
                                    @if ($errors->has('txtNumeroObras'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtNumeroObras') }}</strong>
                                    </span>
                                    @endif
                                </label>
                            </div>
                             
                            <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Complemento</span>
                                    {!! Form::text('txtComplementoObras', old('txtComplementoObras', $nota['txtComplementoObras'] ?? null), ['required','class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'', 'id'=>'txtComplementoObras']) !!}
                                    @if ($errors->has('txtComplementoObras'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtComplementoObras') }}</strong>
                                    </span>
                                    @endif
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Bairro:</span>
                                    {!! Form::text('txtBairroObras', old('txtBairroObras', $nota['txtBairroObras'] ?? null), ['maxlength' => '255','required','class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'Bairro', 'id'=>'txtBairroObras']) !!}
                                    @if ($errors->has('txtBairroObras'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtBairroObras') }}</strong>
                                    </span>
                                    @endif
                                </label>
                               
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">UF:</span>
                                    {!! Form::select(' txtUFObras',
                                    $estados
                                    ,old('txtUFObras', $nota['txtUFObras'] ?? null), ['id'=>'txtUFObras', 'required','class'=>'block w-full mt-1 text-sm  
                                    form-select
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                    @if ($errors->has('txtUFObras'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtUFObras') }}</strong>
                                    </span>
                                    @endif
                                </label>

                                <div id="containerCidade">
                                    <label class="block text-sm w-10/12" id="cidade_id">
                                        <span class="text-gray-700 ">Cidade:</span>
                                        {!! Form::select('txtCidadeObras', $cidades, old('txtCidadeObras', $nota['txtCidadeObras'] ?? null), ['maxlength' => '255','required','class'=>'block w-full mt-1 text-sm  
                                        focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                        :shadow-outline-gray form-input', 'placeholder'=>'', 'id' => 'txtCidadeObras']) !!}
                                        @if ($errors->has('txtCidadeObras'))
                                            <span class="text-xs text-red-600 ">
                                            <strong>{{ $errors->first('txtCidadeObras') }}</strong>
                                        </span>
                                        @endif
                                    </label>
                                </div>
                            </div>                            
                        </div>

                        <!--Evento-->
                        <div id="grupoEvento" style="display: none;">
                            <h4 class="flex items-center mt-6 mb-4 pb-2 border-b border-gray-200 text-sm font-semibold uppercase tracking-wide text-gray-800"><span class="flex-shrink-0 w-1 h-5 mr-3 rounded-full bg-blue-600"></span>
                                Dados Relacionados ao Evento
                            </h4>
                            
                            <div class="grid grid-cols-2 gap-1">
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Nome Evento Artístico, Cultural, Esportivo:</span>
                                    {!! Form::text('nome_evento', old('nome_evento', $nota['nome_evento'] ?? null), ['maxlength' => '255', 'required', 'class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'Nome Evento', 'id' => 'nome_evento']) !!}
                                    @if ($errors->has('nome_evento'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('nome_evento') }}</strong>
                                        </span>
                                    @endif
                                </label>
                            </div>          
                            
                            
                            <div class="grid grid-cols-2 gap-1">
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Data Início Evento:</span>
                                    {!! Form::date('dtini_evento', old('dtini_evento', $nota['dtini_evento'] ?? null), ['maxlength' => '255', 'required', 'class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'Data Início Evento', 'id'=>'dtini_evento']) !!}
                                    @if ($errors->has('dtini_evento'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('dtini_evento') }}</strong>
                                        </span>
                                    @endif
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Data Fim Evento:</span>
                                    {!! Form::date('dtfim_evento', old('dtfim_evento', $nota['dtfim_evento'] ?? null), ['maxlength' => '255', 'required', 'class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'Data Fim Evento', 'id'=>'dtfim_evento']) !!}
                                    @if ($errors->has('dtfim_evento'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('dtfim_evento') }}</strong>
                                        </span>
                                    @endif
                                </label>
                            </div>          

                            <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                                 <label class="block text-sm">
                                    <span class="text-gray-700 ">CEP:</span>
                                    {!! Form::text('txtCepEvento', old('txtCepEvento', $nota['txtCepEvento'] ?? null), ['required', 'maxlength'=>'9' ,'class'=>'cep block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'', 'id'=>'txtCepEvento']) !!}
                                    @if ($errors->has('txtCepEvento'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtCepEvento') }}</strong>
                                    </span>
                                    @endif
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Logradouro:</span>
                                    {!! Form::text('txtEnderecoEvento', old('txtEnderecoEvento', $nota['txtEnderecoEvento'] ?? null), ['required','class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'', 'id'=>'txtEnderecoEvento']) !!}
                                    @if ($errors->has('logradouro'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtEnderecoEvento') }}</strong>
                                    </span>
                                    @endif
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Número:</span>
                                    {!! Form::text('txtNumeroEvento', old('txtNumeroEvento', $nota['txtNumeroEvento'] ?? null), ['required','maxlength' => '6','class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'Se não Possui deixe informe 0(Zero)','id'=>'txtNumeroEvento']) !!}
                                    @if ($errors->has('txtNumeroEvento'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtNumeroEvento') }}</strong>
                                    </span>
                                    @endif
                                </label>
                            </div>
                             
                            <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Complemento</span>
                                    {!! Form::text('txtComplementoEvento', old('txtComplementoEvento', $nota['txtComplementoEvento'] ?? null), ['required','class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'', 'id'=>'txtComplementoEvento']) !!}
                                    @if ($errors->has('txtComplementoEvento'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtComplementoEvento') }}</strong>
                                    </span>
                                    @endif
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Bairro:</span>
                                    {!! Form::text('txtBairroEvento', old('txtBairroEvento', $nota['txtBairroEvento'] ?? null), ['maxlength' => '255','required','class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'Bairro', 'id'=>'txtBairroEvento']) !!}
                                    @if ($errors->has('txtBairroEvento'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtBairroEvento') }}</strong>
                                    </span>
                                    @endif
                                </label>
                               
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">UF:</span>
                                    {!! Form::select(' txtUFEvento',
                                    $estados
                                    ,old('txtUFEvento', $nota['txtUFEvento'] ?? null), ['id'=>'txtUFEvento', 'required','class'=>'block w-full mt-1 text-sm  
                                    form-select
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                    @if ($errors->has('txtUFEvento'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtUFEvento') }}</strong>
                                    </span>
                                    @endif
                                </label>

                                <div id="containerCidade">
                                    <label class="block text-sm w-10/12" id="cidade_id">
                                        <span class="text-gray-700 ">Cidade:</span>
                                        {!! Form::select('txtCidadeEvento', $cidades, old('txtCidadeEvento', $nota['txtCidadeEvento'] ?? null), ['maxlength' => '255','required','class'=>'block w-full mt-1 text-sm  
                                        focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                        :shadow-outline-gray form-input', 'placeholder'=>'', 'id' => 'txtCidadeEvento']) !!}
                                        @if ($errors->has('txtCidadeEvento'))
                                            <span class="text-xs text-red-600 ">
                                            <strong>{{ $errors->first('txtCidadeEvento') }}</strong>
                                        </span>
                                        @endif
                                    </label>
                                </div>
                            </div>                            
                        </div>

                        <h4 class="flex items-center mt-6 mb-4 pb-2 border-b border-gray-200 text-sm font-semibold uppercase tracking-wide text-gray-800"><span class="flex-shrink-0 w-1 h-5 mr-3 rounded-full bg-blue-600"></span>
                            Local da Prestação do Serviço
                        </h4>

                        <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                            <label class="block text-sm">
                                <span class="text-gray-700 ">Pais*:</span>
                                <select name="ddlPaisPrestacao" onchange="" required language="javascript" id="ddlPaisPrestacao" 
                                    class="block w-full mt-1 text-sm px-3 py-1.5 form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray">
                                        	<option selected="selected" value="26">Brasil</option>
                                            <option value="192">Afeganistão</option>
                                            <option value="2">África do Sul</option>
                                            <option value="196">Aland, Ilhas</option>
                                            <option value="3">Albânia, República da</option>
                                            <option value="4">Alemanha</option>
                                            <option value="5">Andorra</option>
                                            <option value="6">Angola</option>
                                            <option value="197">Anguilla</option>
                                            <option value="198">Antártica</option>
                                            <option value="7">Antígua e Barbuda</option>
                                            <option value="8">Arábia Saudita</option>
                                            <option value="9">Argélia</option>
                                            <option value="10">Argentina</option>
                                            <option value="11">Armênia, República da</option>
                                            <option value="200">Aruba</option>
                                            <option value="12">Austrália</option>
                                            <option value="13">Áustria</option>
                                            <option value="14">Azerbaijão, República do</option>
                                            <option value="15">Bahamas, Ilhas</option>
                                            <option value="16">Bahrein, Ilhas</option>
                                            <option value="17">Bangladesh</option>
                                            <option value="18">Barbados</option>
                                            <option value="201">Belarus, República da</option>
                                            <option value="19">Bélgica</option>
                                            <option value="20">Belize</option>
                                            <option value="21">Benim</option>
                                            <option value="202">Bermudas</option>
                                            <option value="23">Bolívia</option>
                                            <option value="203">Bonaire, Santo Eustáquio e Saba</option>
                                            <option value="24">Bosnia-Herzegovina, República da</option>
                                            <option value="25">Botsuana</option>
                                            <option value="205">Bouvet, Ilha</option>
                                            <option value="27">Brunei</option>
                                            <option value="28">Bulgária, República da</option>
                                            <option value="29">Burkina Faso</option>
                                            <option value="30">Burundi</option>
                                            <option value="31">Butão</option>
                                            <option value="32">Cabo Verde, República de</option>
                                            <option value="33">Camarões</option>
                                            <option value="34">Camboja</option>
                                            <option value="35">Canadá</option>
                                            <option value="36">Catar</option>
                                            <option value="207">Cayman, Ilhas</option>
                                            <option value="37">Cazaquistão, República do</option>
                                            <option value="38">Chade</option>
                                            <option value="39">Chile</option>
                                            <option value="40">China, República Popular</option>
                                            <option value="41">Chipre</option>
                                            <option value="208">Christmas, Ilha</option>
                                            <option value="42">Cingapura</option>
                                            <option value="209">Cocos(Keeling), Ilhas</option>
                                            <option value="43">Colômbia</option>
                                            <option value="86">Comores, Ilhas</option>
                                            <option value="44">Congo</option>
                                            <option value="210">Congo, República Democrática do</option>
                                            <option value="211">Cook, Ilhas</option>
                                            <option value="45">Coréia (do Norte), Rep. Pop. Democrática da</option>
                                            <option value="46">Coréia (do Sul), República da</option>
                                            <option value="47">Costa do Marfim</option>
                                            <option value="48">Costa Rica</option>
                                            <option value="49">Croácia, República da</option>
                                            <option value="50">Cuba</option>
                                            <option value="213">Curaçao</option>
                                            <option value="51">Dinamarca</option>
                                            <option value="52">Djibuti</option>
                                            <option value="53">Dominica, Ilha</option>
                                            <option value="54">Egito</option>
                                            <option value="55">El Salvador</option>
                                            <option value="56">Emirados Árabes Unidos</option>
                                            <option value="57">Equador</option>
                                            <option value="58">Eritreia</option>
                                            <option value="59">Eslovaca, República</option>
                                            <option value="60">Eslovênia, República da</option>
                                            <option value="61">Espanha</option>
                                            <option value="62">Estados Unidos</option>
                                            <option value="63">Estônia, República da</option>
                                            <option value="64">Etiópia</option>
                                            <option value="214">Falkland (Ilhas Malvinas)</option>
                                            <option value="215">Feroe, Ilhas</option>
                                            <option value="65">Fiji</option>
                                            <option value="66">Filipinas</option>
                                            <option value="67">Finlândia</option>
                                            <option value="68">Formosa (Taiwan)</option>
                                            <option value="69">França</option>
                                            <option value="70">Gabão</option>
                                            <option value="71">Gambia</option>
                                            <option value="72">Gana</option>
                                            <option value="73">Geórgia, República da</option>
                                            <option value="216">Gibraltar</option>
                                            <option value="74">Granada</option>
                                            <option value="75">Grécia</option>
                                            <option value="217">Groenlândia</option>
                                            <option value="218">Guadalupe</option>
                                            <option value="219">Guam</option>
                                            <option value="76">Guatemala</option>
                                            <option value="221">Guernsey</option>
                                            <option value="77">Guiana</option>
                                            <option value="222">Guiana Francesa</option>
                                            <option value="78">Guiné</option>
                                            <option value="80">Guiné-Bissau</option>
                                            <option value="79">Guiné-Equatorial</option>
                                            <option value="81">Haiti</option>
                                            <option value="83">Honduras</option>
                                            <option value="223">Hong Kong</option>
                                            <option value="84">Hungria, República da</option>
                                            <option value="85">Iêmen</option>
                                            <option value="224">Ilha Heard e Ilhas McDonald</option>
                                            <option value="225">Ilhas Geórgia do Sul e Sandwich do Sul</option>
                                            <option value="88">Índia</option>
                                            <option value="89">Indonésia</option>
                                            <option value="90">Irã, República Islâmica do</option>
                                            <option value="91">Iraque</option>
                                            <option value="92">Irlanda</option>
                                            <option value="93">Islândia</option>
                                            <option value="94">Israel</option>
                                            <option value="95">Itália</option>
                                            <option value="97">Jamaica</option>
                                            <option value="98">Japão</option>
                                            <option value="227">Jersey</option>
                                            <option value="99">Jordânia</option>
                                            <option value="229">Kiribati</option>
                                            <option value="100">Kuwait</option>
                                            <option value="101">Laos, Rep. Pop. Democrática do</option>
                                            <option value="102">Lesoto</option>
                                            <option value="103">Letônia, República da</option>
                                            <option value="104">Líbano</option>
                                            <option value="105">Libéria</option>
                                            <option value="106">Líbia</option>
                                            <option value="107">Liechtenstein</option>
                                            <option value="108">Lituânia, República da</option>
                                            <option value="109">Luxemburgo</option>
                                            <option value="231">Macau</option>
                                            <option value="110">Macedônia, Ant. Rep. Iugoslava</option>
                                            <option value="111">Madagascar</option>
                                            <option value="112">Malásia</option>
                                            <option value="113">Malavi</option>
                                            <option value="114">Maldivas</option>
                                            <option value="115">Mali</option>
                                            <option value="116">Malta</option>
                                            <option value="233">Man, Ilha de</option>
                                            <option value="234">Marianas do Norte</option>
                                            <option value="117">Marrocos</option>
                                            <option value="118">Marshall, Ilhas</option>
                                            <option value="235">Martinica</option>
                                            <option value="119">Maurício</option>
                                            <option value="120">Mauritânia</option>
                                            <option value="237">Mayotte</option>
                                            <option value="121">México</option>
                                            <option value="123">Micronésia</option>
                                            <option value="124">Moçambique</option>
                                            <option value="125">Moldávia, República da</option>
                                            <option value="126">Mônaco</option>
                                            <option value="127">Mongólia</option>
                                            <option value="239">Montenegro</option>
                                            <option value="240">Montserrat, Ilhas</option>
                                            <option value="122">Myanmar (Birmânia)</option>
                                            <option value="128">Namíbia</option>
                                            <option value="129">Nauru</option>
                                            <option value="130">Nepal</option>
                                            <option value="131">Nicarágua</option>
                                            <option value="132">Níger</option>
                                            <option value="133">Nigéria</option>
                                            <option value="241">Niue, Ilha</option>
                                            <option value="242">Norfolk, Ilha</option>
                                            <option value="134">Noruega</option>
                                            <option value="243">Nova Caledônia</option>
                                            <option value="135">Nova Zelândia</option>
                                            <option value="136">Omã</option>
                                            <option value="244">Pacífico, Ilhas do (Possessão dos EUA)</option>
                                            <option value="82">Países Baixos (Holanda)</option>
                                            <option value="137">Palau</option>
                                            <option value="245">Palestina</option>
                                            <option value="138">Panamá</option>
                                            <option value="139">Papua Nova Guiné</option>
                                            <option value="140">Paquistão</option>
                                            <option value="141">Paraguai</option>
                                            <option value="142">Peru</option>
                                            <option value="246">Pitcairn, Ilha De</option>
                                            <option value="247">Polinésia Francesa</option>
                                            <option value="143">Polônia, República da</option>
                                            <option value="248">Porto Rico</option>
                                            <option value="144">Portugal</option>
                                            <option value="145">Quênia</option>
                                            <option value="249">Quirguiz, República da</option>
                                            <option value="148">Reino Unido</option>
                                            <option value="149">República Centro-Africana</option>
                                            <option value="150">República Dominicana</option>
                                            <option value="250">Reunião, Ilha</option>
                                            <option value="152">Romênia</option>
                                            <option value="153">Ruanda</option>
                                            <option value="154">Rússia, Federação da</option>
                                            <option value="251">Saara Ocidental</option>
                                            <option value="87">Salomão, Ilhas</option>
                                            <option value="252">Samoa</option>
                                            <option value="253">Samoa Americana</option>
                                            <option value="156">San Marino</option>
                                            <option value="254">Santa Helena</option>
                                            <option value="157">Santa Lúcia</option>
                                            <option value="255">São Bartolomeu</option>
                                            <option value="256">São Cristóvão e Neves, Ilhas</option>
                                            <option value="257">São Martinho (Parte Francesa)</option>
                                            <option value="258">São Martinho (Parte Holandesa)</option>
                                            <option value="259">São Pedro e Miquelon</option>
                                            <option value="159">São Tomé e Príncipe, Ilhas</option>
                                            <option value="160">São Vicente e Granadinas</option>
                                            <option value="162">Senegal</option>
                                            <option value="163">Serra Leoa</option>
                                            <option value="260">Servia</option>
                                            <option value="161">Seychelles</option>
                                            <option value="164">Síria, República Árabe da</option>
                                            <option value="165">Somália</option>
                                            <option value="166">Sri Lanka</option>
                                            <option value="167">Suazilândia</option>
                                            <option value="168">Sudão</option>
                                            <option value="261">Sudão do Sul</option>
                                            <option value="169">Suécia</option>
                                            <option value="170">Suíça</option>
                                            <option value="171">Suriname</option>
                                            <option value="262">Svalbard e Jan Mayen</option>
                                            <option value="172">Tadjiquistão, República do</option>
                                            <option value="173">Tailândia</option>
                                            <option value="174">Tanzânia, Rep. Unida da</option>
                                            <option value="151">Tcheca, República</option>
                                            <option value="263">Terras Austrais e Antárticas Francesas</option>
                                            <option value="264">Território Britânico no Oceano Índico</option>
                                            <option value="265">Timor Leste</option>
                                            <option value="175">Togo</option>
                                            <option value="176">Tonga</option>
                                            <option value="266">Toquelau, Ilhas</option>
                                            <option value="177">Trinidad e Tobago</option>
                                            <option value="178">Tunísia</option>
                                            <option value="267">Turcas e Caicos, Ilhas</option>
                                            <option value="180">Turcomenistão, República do</option>
                                            <option value="179">Turquia</option>
                                            <option value="181">Tuvalu</option>
                                            <option value="182">Ucrânia</option>
                                            <option value="268">Uganda</option>
                                            <option value="183">Uruguai</option>
                                            <option value="184">Uzbequistão, República do</option>
                                            <option value="185">Vanuatu</option>
                                            <option value="186">Vaticano, Est. da Cidade do</option>
                                            <option value="187">Venezuela</option>
                                            <option value="188">Vietnã</option>
                                            <option value="269">Virgens, Ilhas (Britânicas)</option>
                                            <option value="270">Virgens, Ilhas (E.U.A.)</option>
                                            <option value="272">Wallis e Futuna, Ilhas</option>
                                            <option value="189">Zâmbia</option>
                                            <option value="190">Zimbábue</option>
                                    </select>
                                    @if ($errors->has('nbs'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('nbs') }}</strong>
                                    </span>
                                    @endif
                            </label>

                            <label class="block text-sm">
                                <span class="text-gray-700 ">UF*:</span>
                                {!! Form::select('ddlEstadoPrestacao',
                                $estados
                                ,$uf_id, ['id' => 'ddlEstadoPrestacao','required','class'=>'block w-full mt-1 text-sm  
                                form-select
                                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                @if ($errors->has('ddlEstadoPrestacao'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{{ $errors->first('ddlEstadoPrestacao') }}</strong>
                                </span>
                                @endif
                            </label>

                             <label class="block text-sm w-10/12" id="cidade_id">
                                <span class="text-gray-700 ">Cidade*:</span>
                                {!! Form::select('ddlCidadePrestacao', $cidades, $empresa->cidade_id, [
                                    'id' => 'ddlCidadePrestacao', 
                                    'maxlength' => 
                                    '255',
                                    'required',
                                    'class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'']) !!}
                                @if ($errors->has('ddlCidadePrestacao'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{{ $errors->first('ddlCidadePrestacao') }}</strong>
                                </span>
                                @endif
                            </label>
                        </div>

                        <h4 class="flex items-center mt-6 mb-4 pb-2 border-b border-gray-200 text-sm font-semibold uppercase tracking-wide text-gray-800"><span class="flex-shrink-0 w-1 h-5 mr-3 rounded-full bg-blue-600"></span>
                            Regimes de Tributação do Prestador de Serviço
                        </h4>

                        <div class="grid md:grid-cols-2 gap-1 mt-4 mb-4">
                            <label class="block text-sm">
                                <span class="text-gray-700 ">Situação Perante Simples Nacional*</span>
                                {!! Form::select('op_simp_nac', $situacao_simples_nacional
                                ,$empresa->op_simp_nac, ['required','class'=>'block w-full mt-1 text-sm  
                                form-select
                                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                @if ($errors->has('op_simp_nac'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{ { $errors->first('op_simp_nac') }}</strong>
                                </span>
                                @endif
                            </label>

                            @if($empresa->op_simp_nac == 3 || $empresa->op_simp_nac == 2)
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Regime de Apuração Tributária pelo Simples Nacional*:</span>
                                    {!! Form::select('tp_reg_apuracao_sn', $regimes_apuracao_sn
                                    ,$empresa->tp_reg_apuracao_sn, ['required','class'=>'block w-full mt-1 text-sm  
                                    form-select
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                    @if ($errors->has('tp_reg_apuracao_sn'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{ { $errors->first('tp_reg_apuracao_sn') }}</strong>
                                    </span>
                                    @endif
                                </label>
                            @endif
                        </div>

                        <h4 class="flex items-center mt-6 mb-4 pb-2 border-b border-gray-200 text-sm font-semibold uppercase tracking-wide text-gray-800"><span class="flex-shrink-0 w-1 h-5 mr-3 rounded-full bg-blue-600"></span>
                            Impostos Sobre Serviços de Qualquer Natureza - ISSQN
                        </h4>
                        <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                            <label class="block text-sm">
                                <span class="text-gray-700 ">Tributação do ISSQN*</span>
                                {!! Form::select('ddlTribISSQN', $tributacao_issqn_list
                                ,$nota['ddlTribISSQN'] ?? null, ['required','id' => 'ddlTribISSQN','class'=>'block w-full mt-1 text-sm  
                                form-select
                                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                @if ($errors->has('ddlTribISSQN'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{ { $errors->first('ddlTribISSQN') }}</strong>
                                </span>
                                @endif
                            </label>

                            <label class="block text-sm">
                                <span class="text-gray-700 ">Tipo Imunidade</span>
                                {!! Form::select('ddlImunidade', []
                                ,null, ['id' => 'ddlImunidade','class'=>'block w-full mt-1 text-sm  
                                form-select
                                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                @if ($errors->has('ddlImunidade'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{ { $errors->first('ddlImunidade') }}</strong>
                                </span>
                                @endif
                            </label>

                            <label class="block text-sm">
                                <span class="text-gray-700 ">Tipo de Suspensão Exigibilidade</span>
                                {!! Form::select('ddlSuspExig', []
                                ,null, ['id'=> 'ddlSuspExig' ,'class'=>'block w-full mt-1 text-sm  
                                form-select
                                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                @if ($errors->has('ddlSuspExig'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{ { $errors->first('ddlSuspExig') }}</strong>
                                </span>
                                @endif
                            </label>

                            <label class="block text-sm">
                                <span class="text-gray-700 ">Nº Processo Suspensão Exigibilidade. *:</span>
                                <input name="txtProcExig" type="text" id="txtProcExig" placeholder="" class="block w-full mt-1 text-sm  
              focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
              :shadow-outline-gray form-input" onkeypress="" onpaste="return false;" onblur="">
                                @if ($errors->has('txtProcExig'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{ { $errors->first('txtProcExig') }}</strong>
                                </span>
                                @endif
                            </label>
                        </div>

                        <div class="grid md:grid-cols-2 gap-1 mt-4 mb-4">
                            <label class="block text-sm w-10/12" id="cidade_incidencia_id">
                                <span class="text-gray-700 ">Município Incidência (Cidade/UF)</span>
                                {!! Form::select('ddlMunInci', $cidades, $empresa->cidade_id, [
                                    'id' => 'ddlMunInci', 
                                    'maxlength' => '255',
                                    'disabled',
                                    'class'=>'block w-10/12 mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'']) !!}
                                @if ($errors->has('ddlMunInci'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{{ $errors->first('ddlMunInci') }}</strong>
                                </span>
                                @endif
                            </label>

                            <label class="block text-sm w-10/12" id="uf_incidencia_id">
                                <span>&nbsp;<span>
                                {!! Form::select('ddlUFInci', $estados, $empresa->cidade->estado->id, [
                                    'id' => 'ddlUFInci', 
                                    'maxlength' => '255',
                                    'disabled',
                                    'class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'']) !!}
                                @if ($errors->has('ddlUFInci'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{{ $errors->first('ddlUFInci') }}</strong>
                                </span>
                                @endif
                            </label>
                        </div>

                        <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                            <label class="block text-sm">
                                <span class="text-gray-700 ">Regimes Especiais de Tributação*</span>
                                {!! Form::select('ddlRegimeEspecial', $tipos_regime_esp_trib_mun
                                ,old('ddlRegimeEspecial', $nota['ddlRegimeEspecial'] ?? null), ['required','id'=> 'ddlRegimeEspecial','disabled','class'=>'block w-full mt-1 text-sm  
                                form-select
                                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                @if ($errors->has('ddlRegimeEspecial'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{ { $errors->first('ddlRegimeEspecial') }}</strong>
                                </span>
                                @endif
                            </label>

                            <label class="block text-sm">
                                <span class="text-gray-700 ">Tipo de Retenção do ISSQN</span>
                                {!! Form::select('ddlTipoRetencao', $tipos_retencoes
                                ,old('ddlTipoRetencao', $nota['ddlTipoRetencao'] ?? null), ['required','id'=> 'ddlTipoRetencao','disabled','class'=>'block w-full mt-1 text-sm  
                                form-select
                                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                @if ($errors->has('ddlTipoRetencao'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{ { $errors->first('ddlTipoRetencao') }}</strong>
                                </span>
                                @endif
                            </label>

                            <label class="block text-sm">
                                <span class="text-gray-700 ">Código Obra</span>
                                {!! Form::text('txtCodigoObra', old('txtCodigoObra'), ['disabled','class'=>'block w-full mt-1 text-sm  
                                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                :shadow-outline-gray form-input', 'placeholder'=>'', 'id'=>'txtCodigoObra']) !!}
                                @if ($errors->has('txtCodigoObra'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{{ $errors->first('txtCodigoObra') }}</strong>
                                </span>
                                @endif
                            </label>

                             <label class="block text-sm">
                                <span class="text-gray-700 ">Deduções Base Cálc.*:</span>
                                <input value="{{ old('txtDeducaoBaseCalculo', $nota['txtDeducaoBaseCalculo'] ?? null) }}" disabled name="txtDeducaoBaseCalculo" type="text" maxlength="20" id="txtDeducaoBaseCalculo" placeholder="0,00" class="block w-full mt-1 text-sm  
              focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
              :shadow-outline-gray form-input" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;" onblur="">
                            </label>
                        </div>

                        <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                            <label class="block text-sm">
                                <span class="text-gray-700 ">ART</span>
                                {!! Form::text('txtArt', old('txtArt'), ['disabled','class'=>'block w-full mt-1 text-sm  
                                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                :shadow-outline-gray form-input', 'placeholder'=>'', 'id'=>'txtArt']) !!}
                                @if ($errors->has('txtArt'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{{ $errors->first('txtArt') }}</strong>
                                </span>
                                @endif
                            </label>

                             <label class="block text-sm">
                                <span class="text-gray-700 ">Base de Cálculo do ISSQN</span>
                                <input value="{{ old('txtBaseCalculoISS', $nota['txtBaseCalculoISS'] ?? null) }}" disabled name="txtBaseCalculoISS" type="text" maxlength="20" id="txtBaseCalculoISS" placeholder="0,00" class="block w-full mt-1 text-sm  
              focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
              :shadow-outline-gray form-input" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;" onblur="">
                            </label>

                             <label class="block text-sm">
                                <span class="text-gray-700 ">Aliq. ISSQN</span>
                                <input required value="{{ old('txtAliquota', $nota['txtAliquota'] ?? null) }}" disabled name="txtAliquota" type="text" maxlength="5" id="txtAliquota" placeholder="0,00" class="block w-full mt-1 text-sm  
              focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
              :shadow-outline-gray form-input" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;" onblur="">
                            </label>

                             <label class="block text-sm">
                                <span class="text-gray-700 ">Valor ISSQN</span>
                                <input value="{{ old('txtValorISSQN') }}" disabled name="txtValorISSQN" type="text" maxlength="5" id="txtValorISSQN" placeholder="0,00" class="block w-full mt-1 text-sm  
              focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
              :shadow-outline-gray form-input" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;" onblur="">
                            </label>

                             <label class="block text-sm">
                                <span class="text-gray-700 ">Valor ISSQN Retido</span>
                                <input value="{{ old('txtValorRetido') }}" disabled name="txtValorRetido" type="text" maxlength="20" id="txtValorRetido" placeholder="0,00" class="block w-full mt-1 text-sm  
              focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
              :shadow-outline-gray form-input" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;" onblur="">
                            </label>

                            <!--campo Pais onde ocorreu o resultado do serviço prestado - sempre será o pais do tomador no exterior -->
                            <div id="divPaisResult" style="display: none;">
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">País onde ocorreu o resultado do serviço Prestado</span>
                                    <!-- ddlPaisResult -->
                                    {!! Form::select('ddlPaisResult', $paises
                                    ,null, ['id'=> 'ddlPaisResult','class'=>'block w-full mt-1 text-sm  
                                    form-select
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                    @if ($errors->has('ddlPaisResult'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{ { $errors->first('ddlPaisResult') }}</strong>
                                    </span>
                                    @endif
                                </label>
                            </div>
                        </div>

                        <div id="containerComEx" style="display: none;">
                            <h4 class="flex items-center mt-6 mb-4 pb-2 border-b border-gray-200 text-sm font-semibold uppercase tracking-wide text-gray-800"><span class="flex-shrink-0 w-1 h-5 mr-3 rounded-full bg-blue-600"></span>
                               TRANSAÇÕES COM RESIDENTES OU DOMICIALIDOS NO EXTERIOR
                            </h4>
                            
                            <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Modo de Prestação*:</span>
                                        <select name="comex_modo_prestacao" onchange="" language="javascript" id="comex_modo_prestacao" 
                                        class="block w-full mt-1 text-sm px-3 py-1.5 form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray">
                                            <option selected="selected" value="">Selecione</option>
                                            <option value="1">1 - Transfronteiriço</option>
                                            <option value="2">2 - Consumo no Brasil</option>
                                            <option value="3">3 - Movimento Temporário de Pessoas Físicas</option>
                                            <option value="4">4 - Consumo no Exterior</option>
                                        </select>
                                        @if ($errors->has('comex_modo_prestacao'))
                                            <span class="text-xs text-red-600 ">
                                            <strong>{{ $errors->first('comex_modo_prestacao') }}</strong>
                                        </span>
                                        @endif
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Vínculo entre as partes no negócio*:</span>
                                        <select name="comex_vinc_prest" onchange="" language="javascript" id="comex_vinc_prest" 
                                        class="block w-full mt-1 text-sm px-3 py-1.5 form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray">
                                            <option selected="selected" value="">Selecione</option>
                                            <option value="1">1 - Controlada</option>
                                            <option value="2">2 - Controladora</option>
                                            <option value="3">3 - Coligada</option>
                                            <option value="4">4 - Matriz</option>
                                            <option value="5">5 - Filial ou sucursal</option>
                                            <option value="6">6 - Outro vínculo</option>
                                        </select>
                                        @if ($errors->has('comex_vinc_prest'))
                                            <span class="text-xs text-red-600 ">
                                            <strong>{{ $errors->first('comex_vinc_prest') }}</strong>
                                        </span>
                                        @endif
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Tipo de Moeda*</span>
                                    {!! Form::select('comex_tipo_moeda', $moedas
                                    ,null, ['id'=> 'comex_tipo_moeda','class'=>'block w-full mt-1 text-sm  
                                    form-select
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                    @if ($errors->has('comex_tipo_moeda'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{ { $errors->first('comex_tipo_moeda') }}</strong>
                                    </span>
                                    @endif
                                </label>


                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Valor do Serviços na Moeda Especificada(*):</span>
                                            {!! Form::text('comex_vserv_moeda',null, [
                                                'placeholder'=> "0,00",
                                                'name'=>'comex_vserv_moeda',
                                                'type'=>"text", 'maxlength'=>"50", 'id'=>"comex_vserv_moeda", 'class'=>"block w-full mt-1 text-sm  
                                        focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                        :shadow-outline-gray form-input",
                                                'onkeypress'=>"SoNumeros(event); FormataMoeda(this.name,event);",
                                                'onpaste'=>"return false;",
                                                'onblur'=>""
                                        ])
                                    !!}
                                    @if ($errors->has('comex_vserv_moeda'))
                                        <span class="text-xs text-red-600 ">
                                            <strong>{{ $errors->first('comex_vserv_moeda') }}</strong>
                                        </span>
                                    @endif
                                </label>
                            </div>
                            <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Mec. de apoio/fomento ao Com. Exterior(Prestador)*:</span>
                                        <select name="comex_mec_af_comexp" onchange="" language="javascript" id="comex_mec_af_comexp" 
                                        class="block w-full mt-1 text-sm px-3 py-1.5 form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray">
                                            <option selected="selected" value="">Selecione</option>
                                            <option value="01">01 - Nenhum</option>
                                            <option value="02">02 - ACC - Adiantamento sobre Contrato de Câmbio – Redução a Zero do IR e do IOF</option>
                                            <option value="03">03 - ACE - Adiantamento sobre Cambiais Entregues - Redução a Zero do IR e do IOF</option>
                                            <option value="04">04 - BNDES-Exim Pós-Embarque – Serviços</option>
                                            <option value="05">05 - BNDES-Exim Pré-Embarque - Serviços</option>
                                            <option value="06">06 - FGE - Fundo de Garantia à Exportação</option>
                                            <option value="07">07 - PROEX - EQUALIZAÇÃO</option>
                                            <option value="08">08 - PROEX - Financiamento</option>
                                        </select>
                                        @if ($errors->has('comex_mec_af_comexp'))
                                            <span class="text-xs text-red-600 ">
                                            <strong>{{ $errors->first('comex_mec_af_comexp') }}</strong>
                                        </span>
                                        @endif
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Mec. de apoio/fomento ao Com. Exterior(Tomador)*:</span>
                                        <select name="comex_mec_af_comext" onchange="" language="javascript" id="comex_mec_af_comext" 
                                        class="block w-full mt-1 text-sm px-3 py-1.5 form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray">
                                            <option selected="selected" value="">Selecione</option>
                                            <option value="01">01 - Nenhum</option>
                                            <option value="02">02 - Adm. Pública e Repr. Internacional</option>
                                            <option value="03">03 - Alugueis e Arrend. Mercantil de maquinas, equip., embarc. e aeronaves</option>
                                            <option value="04">04 - Arrendamento Mercantil de aeronave para empresa de transporte aéreo público</option>
                                            <option value="05">05 - Comissão a agentes externos na exportação</option>
                                            <option value="06">06 - Despesas de armazenagem, mov. e transporte de carga no exterior</option>
                                            <option value="07">07 - Eventos FIFA (subsidiária)</option>
                                            <option value="08">08 - Eventos FIFA</option>
                                            <option value="09">09 - Fretes, arrendamentos de embarcações ou aeronaves e outros</option>
                                            <option value="10">10 - Material Aeronáutico</option>
                                            <option value="11">11 - Promoção de Bens no Exterior</option>
                                            <option value="12">12 - Promoção de Dest. Turísticos Brasileiros</option>
                                            <option value="13">13 - Promoção do Brasil no Exterior</option>
                                            <option value="14">14 - Promoção Serviços no Exterior</option>
                                            <option value="15">15 - RECINE</option>
                                            <option value="16">16 - RECOPA</option>
                                            <option value="17">17 - Registro e Manutenção de marcas, patentes e cultivares</option>
                                            <option value="18">18 - REICOMP</option>
                                            <option value="19">19 - REIDI</option>
                                            <option value="20">20 - REPENEC</option>
                                            <option value="21">21 - REPES</option>
                                            <option value="22">22 - RETAERO</option>
                                            <option value="23">23 - RETID</option>
                                            <option value="24">24 - Royalties, Assistência Técnica, Científica e Assemelhados</option>
                                            <option value="25">25 - Serviços de avaliação da conformidade vinculados aos Acordos da OMC</option>
                                            <option value="26">26 - ZPE</option>
                                        </select>
                                        @if ($errors->has('comex_mec_af_comext'))
                                            <span class="text-xs text-red-600 ">
                                            <strong>{{ $errors->first('comex_mec_af_comext') }}</strong>
                                        </span>
                                        @endif
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Vínc. da Oper. à Mov. Temp. de Bens*:</span>
                                        <select name="comex_mov_temp_bens" onchange="" language="javascript" id="comex_mov_temp_bens" 
                                        class="block w-full mt-1 text-sm px-3 py-1.5 form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray">
                                            <option selected="selected" value="">Selecione</option>
                                            <option value="1">1 - Não</option>
                                            <option value="2">2 - Vinculada - Declaração de Importação</option>
                                            <option value="3">3 - Vinculada - Declaração de Exportação</option>
                                        </select>
                                        @if ($errors->has('comex_mov_temp_bens'))
                                            <span class="text-xs text-red-600 ">
                                            <strong>{{ $errors->first('comex_mov_temp_bens') }}</strong>
                                        </span>
                                        @endif
                                </label>
                            </div>

                            <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                                 <label class="block text-sm">
                                    <span class="text-gray-700 ">Núm. da Dec. de Imp. (DI/DSI/DA/DRI-E) averbado</span>
                                    <input name="comex_ndi" type="text" maxlength="50" id="comex_ndi" placeholder="00000000" class="block w-full mt-1 text-sm  
                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                :shadow-outline-gray form-input" onpaste="return false;" onblur="">
                                </label>

                                 <label class="block text-sm">
                                    <span class="text-gray-700 ">Núm. do Reg. de Exp. (RE) averbado</span>
                                    <input name="comex_nre" type="text" maxlength="50" id="comex_nre" placeholder="00000000" class="block w-full mt-1 text-sm  
                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                :shadow-outline-gray form-input" onpaste="return false;" onblur="">
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Disponibilizar a NFS-e ao MDIC*:</span>
                                        <select  name="comex_mdic" onchange="" language="javascript" id="comex_mdic" 
                                        class="block w-full mt-1 text-sm px-3 py-1.5 form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray">
                                            <option selected="selected" value="">Selecione</option>
                                            <option value="0">0 - Não enviar para o MDIC</option>
                                            <option value="1">1 - Enviar para o MDIC</option>
                                        </select>
                                        @if ($errors->has('comex_mdic'))
                                            <span class="text-xs text-red-600 ">
                                            <strong>{{ $errors->first('comex_mdic') }}</strong>
                                        </span>
                                        @endif
                                </label>
                            </div>
                        </div>

                        <h4 class="flex items-center mt-6 mb-4 pb-2 border-b border-gray-200 text-sm font-semibold uppercase tracking-wide text-gray-800"><span class="flex-shrink-0 w-1 h-5 mr-3 rounded-full bg-blue-600"></span>
                            Tributação Federal
                        </h4>

                        <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                            <label class="block text-sm">
                                <span class="text-gray-700 ">Situação Tributária do PIS/COFINS*:</span>
                                    <select name="ddlSitTribFederal" onchange="" language="javascript" id="ddlSitTribFederal" 
                                    class="block w-full mt-1 text-sm px-3 py-1.5 form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray">
                                        <option value="">Selecione</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '00' ? 'selected' : '' }} value="00">00 - Nenhum</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '01' ? 'selected' : '' }} value="01">01 - Operação Tributável com Alíquota Básica</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '02' ? 'selected' : '' }} value="02">02 - Operação Tributável com Alíquota Diferenciada</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '03' ? 'selected' : '' }} value="03">03 - Operação Tributável com Alíquota por Unidade de Medida de Produto</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '04' ? 'selected' : '' }} value="04">04 - Operação Tributável monofásica - Revenda a Alíquota Zero</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '05' ? 'selected' : '' }} value="05">05 - Operação Tributável por Substituição Tributária</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '06' ? 'selected' : '' }} value="06">06 - Operação Tributável a Alíquota Zero</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '07' ? 'selected' : '' }} value="07">07 - Operação Isenta da Contribuição</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '08' ? 'selected' : '' }} value="08">08 - Operação sem Incidência da Contribuição</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '09' ? 'selected' : '' }} value="09">09 - Operação com Suspensão da Contribuição</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '49' ? 'selected' : '' }} value="49">49 - Outras Operações de Saída</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '50' ? 'selected' : '' }} value="50">50 - Operação com Direito a Crédito – Vinculada Exclusivamente a Receita Tributada no Mercado Interno</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '51' ? 'selected' : '' }} value="51">51 - Operação com Direito a Crédito – Vinculada Exclusivamente a Receita Não-Tributada no Mercado Interno</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '52' ? 'selected' : '' }} value="52">52 - Operação com Direito a Crédito – Vinculada Exclusivamente a Receita de Exportação</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '53' ? 'selected' : '' }} value="53">53 - Operação com Direito a Crédito – Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '54' ? 'selected' : '' }} value="54">54 - Operação com Direito a Crédito – Vinculada a Receitas Tributadas no Mercado Interno e de Exportação</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '55' ? 'selected' : '' }} value="55">55 - Operação com Direito a Crédito – Vinculada a Receitas Não Tributadas no Mercado Interno e de Exportação</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '56' ? 'selected' : '' }} value="56">56 - Operação com Direito a Crédito – Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno e de Exportação</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '60' ? 'selected' : '' }} value="60">60 - Crédito Presumido – Operação de Aquisição Vinculada Exclusivamente a Receita Tributada no Mercado Interno</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '61' ? 'selected' : '' }} value="61">61 - Crédito Presumido – Operação de Aquisição Vinculada Exclusivamente a Receita Não-Tributada no Mercado Interno</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '62' ? 'selected' : '' }} value="62">62 - Crédito Presumido – Operação de Aquisição Vinculada Exclusivamente a Receita de Exportação</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '63' ? 'selected' : '' }} value="63">63 - Crédito Presumido – Operação de Aquisição Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '64' ? 'selected' : '' }} value="64">64 - Crédito Presumido – Operação de Aquisição Vinculada a Receitas Tributadas no Mercado Interno e de Exportação</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '65' ? 'selected' : '' }} value="65">65 - Crédito Presumido – Operação de Aquisição Vinculada a Receitas Não-Tributadas no Mercado Interno e de Exportação</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '66' ? 'selected' : '' }} value="66">66 - Crédito Presumido – Operação de Aquisição Vinculada a Receitas Tributadas e Não-Tributadas no Mercado Interno e de Exportação</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '67' ? 'selected' : '' }} value="67">67 - Crédito Presumido – Outras Operações</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '70' ? 'selected' : '' }} value="70">70 - Operação de Aquisição sem Direito a Crédito</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '71' ? 'selected' : '' }} value="71">71 - Operação de Aquisição com Isenção</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '72' ? 'selected' : '' }} value="72">72 - Operação de Aquisição com Suspensão</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '73' ? 'selected' : '' }} value="73">73 - Operação de Aquisição a Alíquota Zero</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '74' ? 'selected' : '' }} value="74">74 - Operação de Aquisição sem Incidência da Contribuição</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '75' ? 'selected' : '' }} value="75">75 - Operação de Aquisição por Substituição Tributária</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '98' ? 'selected' : '' }} value="98">98 - Outras Operações de Entrada</option>
                                        <option {{ old('ddlSitTribFederal', $nota['ddlSitTribFederal'] ?? null) == '99' ? 'selected' : '' }} value="99">99 - Outras Operações</option>
                                    </select>
                                    @if ($errors->has('nbs'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('nbs') }}</strong>
                                    </span>
                                    @endif
                            </label>

                            <label class="block text-sm">
                                <span class="text-gray-700 ">Tipo de Retenção do PIS/COFINS/CSLL*:</span>
                                <select required name="ddlTipoRetFederal" onchange="" language="javascript" id="ddlTipoRetFederal" 
                                class="block w-full mt-1 text-sm px-3 py-1.5 form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray" onclick="">
                                    <option value="">Selecione</option>
                                    <option {{ old('ddlTipoRetFederal', $nota['ddlTipoRetFederal'] ?? null) == '0' ? 'selected' : '' }} value="0">PIS/COFINS/CSLL Não Retidos</option>
                                    <option {{ old('ddlTipoRetFederal', $nota['ddlTipoRetFederal'] ?? null) == '1' ? 'selected' : '' }} value="1">PIS/COFINS Retido</option>
                                    <option {{ old('ddlTipoRetFederal', $nota['ddlTipoRetFederal'] ?? null) == '2' ? 'selected' : '' }} value="2">PIS/COFINS Não Retido</option>
                                    <option {{ old('ddlTipoRetFederal', $nota['ddlTipoRetFederal'] ?? null) == '3' ? 'selected' : '' }} value="3">PIS/COFINS/CSLL Retidos</option>
                                    <option {{ old('ddlTipoRetFederal', $nota['ddlTipoRetFederal'] ?? null) == '4' ? 'selected' : '' }} value="4">PIS/COFINS Retidos, CSLL Não Retido</option>
                                    <option {{ old('ddlTipoRetFederal', $nota['ddlTipoRetFederal'] ?? null) == '5' ? 'selected' : '' }} value="5">PIS Retido, COFINS/CSLL Não Retido</option>
                                    <option {{ old('ddlTipoRetFederal', $nota['ddlTipoRetFederal'] ?? null) == '6' ? 'selected' : '' }} value="6">COFINS Retido, PIS/CSLL Não Retido</option>
                                    <option {{ old('ddlTipoRetFederal', $nota['ddlTipoRetFederal'] ?? null) == '7' ? 'selected' : '' }} value="7">PIS Não Retido, COFINS/CSLL Retidos</option>
                                    <option {{ old('ddlTipoRetFederal', $nota['ddlTipoRetFederal'] ?? null) == '8' ? 'selected' : '' }} value="8">PIS/COFINS Não Retidos, CSLL Retido</option>
                                    <option {{ old('ddlTipoRetFederal', $nota['ddlTipoRetFederal'] ?? null) == '9' ? 'selected' : '' }} value="9">COFINS Não Retido, PIS/CSLL Retidos</option>
                                </select>
                            </label>

                            <div id="divBaseCalcFederal" >
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Base de Cálculo PIS/COFINS:</span>
                                    <input value="{{ old('txtBaseCalcFederal', $nota['txtBaseCalcFederal'] ?? null) }}" name="txtBaseCalcFederal" type="text" maxlength="20" placeholder="0,00" id="txtBaseCalcFederal" class="block w-full mt-1 text-sm  
                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                :shadow-outline-gray form-input" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;" onblur="">
                                </label>
                            </div>

                            <div id="divAliqPIS">
                                <label class="block text-sm">
                                    <span class="text-gray-700">Alíquota PIS:</span>
                                    <input value="{{ old('txtAliqPIS', $nota['txtAliqPIS'] ?? null) }}" name="txtAliqPIS" type="text" maxlength="5" placeholder="0,00" id="txtAliqPIS" class="block w-full mt-1 text-sm  
                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                    :shadow-outline-gray form-input" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;" onblur="">
                                </label>
                            </div>

                            <div id="divAliqCOFINS">
                                <label class="block text-sm">
                                    <span class="text-gray-700">Alíquota COFINS</span>
                                    <input value="{{ old('txtAliqCOFINS', $nota['txtAliqCOFINS'] ?? null) }}" name="txtAliqCOFINS" type="text" maxlength="5" placeholder="0,00" id="txtAliqCOFINS" class="block w-full mt-1 text-sm  
                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                    :shadow-outline-gray form-input" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;" onblur="">
                                </label>
                            </div>
                        </div>

                        <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                            <div id="divValorPis">
                                 <label class="block text-sm">
                                    <span class="text-gray-700">Valor PIS</span>
                                    <input value="{{ old('txtValorPis', $nota['txtValorPis'] ?? null) }}" placeholder="0,00" name="txtValorPis" type="text" maxlength="22" id="txtValorPis" disabled="disabled" class="block w-full mt-1 text-sm  
                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                    :shadow-outline-gray form-input" oninput="FormataMoeda(this.name,event);" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;">
                                </label>
                            </div>
                            <div id="divValorCOFINS">
                                <label class="block text-sm">
                                    <span class="text-gray-700">Valor COFINS</span>
                                    <input value="{{ old('txtValorCOFINS', $nota['txtValorCOFINS'] ?? null) }}" placeholder="0,00" name="txtValorCOFINS" type="text" maxlength="22" id="txtValorCOFINS" disabled="disabled" class="block w-full mt-1 text-sm  
                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                    :shadow-outline-gray form-input" oninput="FormataMoeda(this.name,event);" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;">
                                </label>
                            </div>
                            <div id="divValorCSLL">
                                <label class="block text-sm">
                                    <span class="text-gray-700">Valor CSLL</span>
                                    <input value="{{ old('txtValorCSLL', $nota['txtValorCSLL'] ?? null) }}" placeholder="0,00" name="txtValorCSLL" type="text" maxlength="22" onchange="" onkeypress="" language="javascript" id="txtValorCSLL" disabled="disabled" class="block w-full mt-1 text-sm  
                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                    :shadow-outline-gray form-input" oninput="FormataMoeda(this.name,event);" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;">
                                </label>
                            </div>
                            
                            <div id="divValorIRRF">
                                <label class="block text-sm">
                                    <span class="text-gray-700">Valor IRRF</span>
                                    <input value="{{ old('txtValorIRRF', $nota['txtValorIRRF'] ?? null) }}" placeholder="0,00" name="txtValorIRRF" type="text" maxlength="22" onchange="" onkeypress="" language="javascript" id="txtValorIRRF" class="block w-full mt-1 text-sm  
                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                    :shadow-outline-gray form-input" oninput="FormataMoeda(this.name,event);" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;">
                                </label>
                            </div>
                            <div id="divValorCP">
                                 <label class="block text-sm">
                                    <span class="text-gray-700">Valor CP</span>
                                    <input value="{{ old('txtValorCP', $nota['txtValorCP'] ?? null) }}" placeholder="0,00" name="txtValorCP" type="text" maxlength="22" onchange="" language="javascript" id="txtValorCP" class="block w-full mt-1 text-sm  
                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                    :shadow-outline-gray form-input" oninput="FormataMoeda(this.name,event);" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;">
                                 </label>
                            </div>
                        </div>

                        <h4 class="flex items-center mt-6 mb-4 pb-2 border-b border-gray-200 text-sm font-semibold uppercase tracking-wide text-gray-800"><span class="flex-shrink-0 w-1 h-5 mr-3 rounded-full bg-blue-600"></span>
                            Valores Aproximados dos Tributos
                        </h4>

                        <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                            <label class="block text-sm">
                                <span class="text-gray-700 ">Escolha o Tipo de Informação:</span>
                                    <select name="ddlTipoInfo" onchange="" language="javascript" id="ddlTipoInfo" 
                                    class="block w-full mt-1 text-sm px-3 py-1.5 form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray">
                                        <option selected="selected" value="1">Valores Percentuais</option>
                                        <option value="2">Valores Monetários</option>
                                    </select>
                                    @if ($errors->has('ddlTipoInfo'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('ddlTipoInfo') }}</strong>
                                    </span>
                                    @endif
                            </label>

                            @if($empresa->op_simp_nac == 3 || $empresa->op_simp_nac == 2)
                            <div id="divPercentualTribSN">
                                <label class="block text-sm">
                                        <span class="text-gray-700">Percentual Tot. Tributos - SN*</span>
                                        <input value="{{ old('txtPercentualTribSN') }}" required placeholder="0,00" name="txtPercentualTribSN" type="text" maxlength="22" onchange="" language="javascript" id="txtPercentualTribSN" class="block w-full mt-1 text-sm  
                        focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                        :shadow-outline-gray form-input" oninput="FormataMoeda(this.name,event);" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;">
                                </label>
                            </div>
                            @else
                                
                                    <label class="block text-sm">
                                        <span class="text-gray-700">Federal*</span>
                                        <input value="{{ old('txtFederal', $nota['txtFederal'] ?? null) }}" required placeholder="0,00" name="txtFederal" type="text" maxlength="22" onchange="" language="javascript" id="txtFederal" class="block w-full mt-1 text-sm  
                        focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                        :shadow-outline-gray form-input" oninput="FormataMoeda(this.name,event);" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;">
                                    </label>

                                     <label class="block text-sm">
                                        <span class="text-gray-700">Estadual*</span>
                                        <input value="{{ old('txtEstadual', $nota['txtEstadual'] ?? null) }}" required placeholder="0,00" name="txtEstadual" type="text" maxlength="22" onchange="" language="javascript" id="txtEstadual" class="block w-full mt-1 text-sm  
                        focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                        :shadow-outline-gray form-input" oninput="FormataMoeda(this.name,event);" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;">
                                    </label>

                                     <label class="block text-sm">
                                        <span class="text-gray-700">Municipal*</span>
                                        <input value="{{ old('txtMunicipal', $nota['txtMunicipal'] ?? null) }}" required placeholder="0,00" name="txtMunicipal" type="text" maxlength="22" onchange="" language="javascript" id="txtMunicipal" class="block w-full mt-1 text-sm  
                        focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                        :shadow-outline-gray form-input" oninput="FormataMoeda(this.name,event);" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;">
                                    </label>
                                
                            @endif
                        </div>


                        <h4 class="flex items-center mt-6 mb-4 pb-2 border-b border-gray-200 text-sm font-semibold uppercase tracking-wide text-gray-800"><span class="flex-shrink-0 w-1 h-5 mr-3 rounded-full bg-blue-600"></span>
                            Imposto e Contribuição Sobre Bens e Servicos - IBS/CBS
                        </h4>

                        <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                            <label class="block text-sm">
                                <span class="text-gray-700 ">Indicação da Operação</span>
                                {!! Form::select('ddlIndicadorOperacao', $indOpIbsCbs
                                ,old('ddlIndicadorOperacao', $nota['ddlIndicadorOperacao'] ?? null), ['id'=> 'ddlIndicadorOperacao','class'=>'block w-full mt-1 text-sm  
                                form-select
                                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                @if ($errors->has('ddlIndicadorOperacao'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{{ $errors->first('ddlIndicadorOperacao') }}</strong>
                                </span>
                                @endif
                            </label>                            

                            <label class="block text-sm">
                                <span class="text-gray-700 ">Situação Tributária</span>
                                {!! Form::select('ddlSituacaoTributaria', $cstIbsCsb
                                ,old('ddlSituacaoTributaria', $nota['ddlSituacaoTributaria'] ?? null), ['required','id'=> 'ddlSituacaoTributaria','class'=>'block w-full mt-1 text-sm  
                                form-select
                                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                @if ($errors->has('ddlSituacaoTributaria'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{{ $errors->first('ddlSituacaoTributaria') }}</strong>
                                </span>
                                @endif
                            </label>

                            <label class="block text-sm">
                                <span class="text-gray-700 ">Classificação Tributária</span>
                                {!! Form::select('ddlClassificacaoTributaria', ['' => 'Selecione']
                                ,old('ddlClassificacaoTributaria', $nota['ddlClassificacaoTributaria'] ?? null), ['required','id'=> 'ddlClassificacaoTributaria','class'=>'block w-full mt-1 text-sm  
                                form-select
                                focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                @if ($errors->has('ddlClassificacaoTributaria'))
                                    <span class="text-xs text-red-600 ">
                                    <strong>{{ $errors->first('ddlClassificacaoTributaria') }}</strong>
                                </span>
                                @endif
                            </label>

                            <label class="block text-sm">
                                        <span class="text-gray-700">Base de Cálculo</span>
                                        <input readonly value="{{ old('txtBaseCalc') }}" placeholder="0,00" name="txtBaseCalc" type="text" maxlength="22" onchange="" language="javascript" id="txtBaseCalc" class="block w-full mt-1 text-sm  
                        focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                        :shadow-outline-gray form-input" oninput="FormataMoeda(this.name,event);" onkeypress="SoNumeros(event); FormataMoeda(this.name,event);" onpaste="return false;">
                            </label>
                        </div>

                        <!--Grupo Imóvel -->
                        <div id="grupoImovel" style="display: none">
                            <h4 class="flex items-center mt-6 mb-4 pb-2 border-b border-gray-200 text-sm font-semibold uppercase tracking-wide text-gray-800"><span class="flex-shrink-0 w-1 h-5 mr-3 rounded-full bg-blue-600"></span>
                                INFORMAÇÕES DE OPERAÇÕES RELACIONADAS A BENS IMÓVEIS
                            </h4>
                            
                           <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Inscrição Imobiliária Fiscal:</span>
                                    {!! Form::text('txtinscImobFisc', old('txtinscImobFisc', $nota['txtinscImobFisc'] ?? null), ['class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'', 'id'=>'txtinscImobFisc']) !!}
                                    @if ($errors->has('txtinscImobFisc'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtinscImobFisc') }}</strong>
                                    </span>
                                    @endif
                                </label>

                                 <label class="block text-sm">
                                    <span class="text-gray-700 ">CEP:</span>
                                    {!! Form::text('txtCepImovel', old('txtCepImovel', $nota['txtCepImovel'] ?? null), ['required', 'maxlength'=>'9' ,'class'=>'cep block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'', 'id'=>'txtCepImovel']) !!}
                                    @if ($errors->has('txtCepImovel'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtCepImovel') }}</strong>
                                    </span>
                                    @endif
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Logradouro:</span>
                                    {!! Form::text('txtEnderecoImovel', old('txtEnderecoImovel', $nota['txtEnderecoImovel'] ?? null), ['required','class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'', 'id'=>'txtEnderecoImovel']) !!}
                                    @if ($errors->has('logradouro'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtEnderecoImovel') }}</strong>
                                    </span>
                                    @endif
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Número:</span>
                                    {!! Form::text('txtNumeroImovel', old('txtNumeroImovel', $nota['txtNumeroImovel'] ?? null), ['required','maxlength' => '6','class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'Se não Possui deixe informe 0(Zero)','id'=>'txtNumeroImovel']) !!}
                                    @if ($errors->has('txtNumeroImovel'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtNumeroImovel') }}</strong>
                                    </span>
                                    @endif
                                </label>
                            </div>
                             
                            <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Complemento</span>
                                    {!! Form::text('txtComplementoImovel', old('txtComplementoImovel', $nota['txtComplementoImovel'] ?? null), ['required','class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'', 'id'=>'txtComplementoImovel']) !!}
                                    @if ($errors->has('txtComplementoImovel'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtComplementoImovel') }}</strong>
                                    </span>
                                    @endif
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Bairro:</span>
                                    {!! Form::text('txtBairroImovel', old('txtBairroImovel', $nota['txtBairroImovel'] ?? null), ['maxlength' => '255','required','class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input', 'placeholder'=>'Bairro', 'id'=>'txtBairroImovel']) !!}
                                    @if ($errors->has('txtBairroImovel'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtBairroImovel') }}</strong>
                                    </span>
                                    @endif
                                </label>
                               
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">UF:</span>
                                    {!! Form::select(' txtUFImovel',
                                    $estados
                                    ,old('txtUFImovel', $nota['txtUFImovel'] ?? null), ['id'=>'txtUFImovel', 'required','class'=>'block w-full mt-1 text-sm  
                                    form-select
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray']) !!}
                                    @if ($errors->has('txtUFImovel'))
                                        <span class="text-xs text-red-600 ">
                                        <strong>{{ $errors->first('txtUFImovel') }}</strong>
                                    </span>
                                    @endif
                                </label>

                                <div id="containerCidade">
                                    <label class="block text-sm w-10/12" id="cidade_id">
                                        <span class="text-gray-700 ">Cidade:</span>
                                        {!! Form::select('txtCidadeImovel', $cidades, old('txtCidadeImovel', $nota['txtCidadeImovel'] ?? null), ['maxlength' => '255','required','class'=>'block w-full mt-1 text-sm  
                                        focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                        :shadow-outline-gray form-input', 'placeholder'=>'', 'id' => 'txtCidadeImovel']) !!}
                                        @if ($errors->has('txtCidadeImovel'))
                                            <span class="text-xs text-red-600 ">
                                            <strong>{{ $errors->first('txtCidadeImovel') }}</strong>
                                        </span>
                                        @endif
                                    </label>
                                </div>
                            </div>                                                    
                        </div>

                        <div id="grupoImovelEnteGov">
                            <h4 class="flex items-center mt-6 mb-4 pb-2 border-b border-gray-200 text-sm font-semibold uppercase tracking-wide text-gray-800"><span class="flex-shrink-0 w-1 h-5 mr-3 rounded-full bg-blue-600"></span>
                                Tipo de Operação com Entes Governanementais ou outros serviços sobre bens imóveis
                            </h4>

                            <div class="grid md:grid-cols-4 gap-1 mt-4 mb-4">
                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Tipo Ente Governamental:</span>
                                    <select name="ddlTpEntGov" onchange="" language="javascript" id="ddlTpEntGov" 
                                    class="block w-full mt-1 text-sm px-3 py-1.5 form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray" onclick="">
                                        <option value="">Selecione</option>
                                        <option {{ old('ddlTpEntGov', $nota['ddlTpEntGov'] ?? null) == '1' ? 'selected' : '' }} value="1">1 – União</option>
                                        <option {{ old('ddlTpEntGov', $nota['ddlTpEntGov'] ?? null) == '2' ? 'selected' : '' }} value="2">2 - Estado</option>
                                        <option {{ old('ddlTpEntGov', $nota['ddlTpEntGov'] ?? null) == '3' ? 'selected' : '' }} value="3">3 – Distrito Federal</option>
                                        <option {{ old('ddlTpEntGov', $nota['ddlTpEntGov'] ?? null) == '4' ? 'selected' : '' }} value="4">4 – Municípios</option>
                                    </select>
                                </label>

                                <label class="block text-sm">
                                    <span class="text-gray-700 ">Tipo Operação*:</span>
                                    <select name="ddlTpOper" onchange="" language="javascript" id="ddlTpOper" 
                                    class="block w-full mt-1 text-sm px-3 py-1.5 form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue :shadow-outline-gray" onclick="">
                                        <option value="">Selecione</option>
                                        <option {{ old('ddlTpOper', $nota['ddlTpOper'] ?? null) == '1' ? 'selected' : '' }} value="1">1 – Fornecimento com pagamento posterior</option>
                                        <option {{ old('ddlTpOper', $nota['ddlTpOper'] ?? null) == '2' ? 'selected' : '' }} value="2">2 - Recebimento do pagamento com fornecimento já realizado</option>
                                        <option {{ old('ddlTpOper', $nota['ddlTpOper'] ?? null) == '3' ? 'selected' : '' }} value="3">3 – Fornecimento com pagamento já realizado;</option>
                                        <option {{ old('ddlTpOper', $nota['ddlTpOper'] ?? null) == '4' ? 'selected' : '' }} value="4">4 – Recebimento do pagamento com fornecimento posterior</option>
                                        <option {{ old('ddlTpOper', $nota['ddlTpOper'] ?? null) == '5' ? 'selected' : '' }} value="5">5 – Fornecimento e recebimento do pagamento concomitantes</option>
                                    </select>
                                </label>
                            </div>
                        </div>
                        
                        <!--
                            FINAL DO NOVO FORMULÁRIO DAQUI PARA BAIXO                       
                        -->
                        <div class="grid grid-cols-1 gap-1 mt-4">
                            <label class="block text-sm">
                                <span class="text-gray-700 ">Informações Complementares(*) - Caracteres Restantes:</span>
                                <span id="LblLines2" class="aspLabel">2000</span>
                                {!!
                                Form::textarea('txtInfoComplementares', old('txtInfoComplementares'), [
                                    'name'=>"txtInfoComplementares",
                                    'id'=>"txtInfoComplementares",
                                    'style'=>"height: 60px !important;",
                                    'onblur'=>"ReplaceMaxLenght(this, 2000);",
                                    'onkeydown'=>"qtd_caracCont('txtInfoComplementares', 'LblLines2',2000, event)",
                                    'maxlength'=>"2000",
                                    'class'=>'block w-full mt-1 text-sm  
                                    focus:border-blue-400 focus:outline-none focus:shadow-outline-blue 
                                    :shadow-outline-gray form-input',
                                    'placeholder'=>'Campo livre para preenchimento pelo contribuinte',
                                ]) !!}
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Área de envio: o submit é nativo; o script abaixo só impede o envio duplicado. --}}
<div class="flex flex-wrap items-center justify-between px-5 py-4 mb-8 bg-white rounded-lg shadow-xs">
    <p class="mb-2 mr-4 text-xs text-gray-500 md:mb-0">Revise os dados antes de transmitir a nota.</p>
    <div class="flex items-center">
        <a data-modal-toggle="small-modal" href="{{ route('nota.index') }}"
           class="inline-flex items-center px-4 py-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
            Cancelar
        </a>
        <button type="submit" id="btnTransmitirNota"
                class="inline-flex items-center px-5 py-2 rounded-lg bg-green-600 text-sm font-semibold text-white shadow-md hover:bg-green-700 focus:outline-none focus:shadow-outline-green">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
            Transmitir Nota
        </button>
    </div>
</div>

<script>
    // Impede transmissão duplicada (duplo clique / Enter repetido).
    // O evento submit só ocorre após a validação nativa (required) passar, então
    // envio inválido não bloqueia o botão. Se outro handler cancelar o envio, o botão é liberado.
    (function () {
        var btn = document.getElementById('btnTransmitirNota');
        if (!btn || !btn.form) return;
        var form = btn.form;
        var rotulo = btn.innerHTML;
        var enviando = false;

        function liberar() {
            enviando = false;
            btn.disabled = false;
            btn.innerHTML = rotulo;
            btn.classList.remove('opacity-50', 'cursor-not-allowed');
        }

        form.addEventListener('submit', function (e) {
            if (enviando) { e.preventDefault(); return; }
            enviando = true;
            setTimeout(function () {
                if (e.defaultPrevented) { liberar(); return; }
                btn.disabled = true;
                btn.textContent = 'Transmitindo...';
                btn.classList.add('opacity-50', 'cursor-not-allowed');
            }, 0);
        });

        // Voltar pelo navegador (página restaurada do cache) não deixa o botão travado
        window.addEventListener('pageshow', function (e) { if (e.persisted) liberar(); });
    })();
</script>



