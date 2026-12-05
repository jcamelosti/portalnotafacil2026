$(document).ready(function () {
    const $txtDescServicos = $('#txtDescServicos');
    const $txtInfoComplementares = $('#txtInfoComplementares');
    // ==========================================
    // CAMPOS TRIBUTÁRIOS FEDERAIS
    // ==========================================
    const $empresaAtividade = $('#empresa_atividade_id');
    const $sitTribFederal   = $('#ddlSitTribFederal');
    const $tipoRetFederal   = $('#ddlTipoRetFederal');

    const $baseCalcFederal  = $('#txtBaseCalcFederal');
    const $aliqPIS          = $('#txtAliqPIS');
    const $aliqCOFINS       = $('#txtAliqCOFINS');

    const $valorPIS         = $('#txtValorPis');
    const $valorCOFINS      = $('#txtValorCOFINS');
    const $valorCSLL        = $('#txtValorCSLL');
    const $valorIRRF        = $('#txtValorIRRF');
    const $valorCP          = $('#txtValorCP');

    const $tributacaoIssqn  = $('#ddlTribISSQN');
    const $regimeEspTrib    = $('#ddlRegimeEspecial');
    const $tipoRetencao     = $('#ddlTipoRetencao');
    const $aliquotaIssqn    = $('#txtAliquota');

    const $txtArt                   = $('#txtArt');
    const $txtCodigoObra            = $('#txtCodigoObra');
    const $txtDeducaoBaseCalculo    = $('#txtDeducaoBaseCalculo');
    const $txtBaseCalculoISS        = $('#txtBaseCalculoISS');
    const $txtAliquota              = $('#txtAliquota');
    const $txtValorISSQN            = $('#txtValorISSQN');
    const $txtValorRetido           = $('#txtValorRetido');
    const $txtPercentualTribSN      = $('#txtPercentualTribSN');
    const $ddlSituacaoTributaria    = $('#ddlSituacaoTributaria');
    const $ddlClassificacaoTributaria = $('#ddlClassificacaoTributaria');
    const $ddlIndicadorOperacao     =   $('#ddlIndicadorOperacao');
    const $txtBaseCalc              = $('#txtBaseCalc');
    const $txtDescontoInCondicionado    = $('#txtDescontoInCondicionado');
    const $txtDescontoCondicionado      = $('#txtDescontoCondicionado');

    const $ddlTipoRetFederal  = $('#ddlTipoRetFederal ');

    

    //SUSPENSÕES
    $ddlSuspExig            = $('#ddlSuspExig');
    $ddlImunidade           = $('#ddlImunidade');
    $txtProcExig            = $('#txtProcExig');

    //comext
    const $comexModoPrestacao   = $('#comex_modo_prestacao');
    const $comexVincPrest       = $('#comex_vinc_prest');
    const $comexTipoMoeda       = $('#comex_tipo_moeda');
    const $comexVservMoeda      = $('#comex_vserv_moeda');
    const $comexMecAfComexp     = $('#comex_mec_af_comexp');
    const $comexMecAfComext     = $('#comex_mec_af_comext');
    const $comexMovTempBens     = $('#comex_mov_temp_bens');
    const $comexMdic            = $('#comex_mdic');

    const $ddlPaisResult        = $('#ddlPaisResult');

    //grupo de obras
    const $txtInscImob          = $('#txtInscImob');
    const $txtCepObras          = $('#txtCepObras');
    const $txtEnderecoObras     = $('#txtEnderecoObras');
    const $txtNumeroObras       = $('#txtNumeroObras');
    const $txtBairroObras       = $('#txtBairroObras');
    const $txtCidadeObras       = $('#txtCidadeObras');
    const $txtUFObras           = $('#txtUFObras');
    const $txtComplementoObras  = $('#txtComplementoObras');

    //grupos de eventos
    const $nomeEvento          = $('#nome_evento');
    const $dtiniEvento         = $('#dtini_evento');
    const $dtfimEvento         = $('#dtfim_evento');
    const $txtCepEvento        = $('#txtCepEvento');
    const $txtEnderecoEvento   = $('#txtEnderecoEvento');
    const $txtNumeroEvento     = $('#txtNumeroEvento');
    const $txtComplementoEvento = $('#txtComplementoEvento');
    const $txtBairroEvento     = $('#txtBairroEvento');
    const $txtUFEvento          = $('#txtUFEvento');
    const $txtCidadeEvento      = $('#txtCidadeEvento');

    //imovel ibs/cbs
    const $txtinscImobFisc   = $('#txtinscImobFisc');
    const $txtEnderecoImovel = $('#txtEnderecoImovel');
    const $txtNumeroImovel = $('#txtNumeroImovel');
    const $txtComplementoImovel = $('#txtComplementoImovel');
    const $txtUFImovel = $('#txtUFImovel');
    const $txtCidadeImovel = $('#txtCidadeImovel');
    const $txtCepImovel = $('#txtCepImovel');
    const $txtBairroImovel = $('#txtBairroImovel');

    //tpoper tpentgov
    const $ddlTpEntGov = $('#ddlTpEntGov');
    const $ddlTpOper = $('#ddlTpOper');

    // ==========================================
    // CONTAINERS
    // ==========================================

    const $divBaseCalcFederal = $('#divBaseCalcFederal');
    const $divAliqPIS         = $('#divAliqPIS');
    const $divAliqCOFINS      = $('#divAliqCOFINS');

    const $divValorPIS        = $('#divValorPis');
    const $divValorCOFINS     = $('#divValorCOFINS');
    const $divValorCSLL       = $('#divValorCSLL');
    const $divValorIRRF       = $('#divValorIRRF');
    const $divValorCP         = $('#divValorCP');

    const $grupoDadosObra     = $('#grupoDadosObra');
    const $grupoEvento        = $('#grupoEvento');

    const cstsCredito = [
        '50', '51', '52', '53', '54', '55', '56',
        '60', '61', '62', '63', '64', '65', '66',
        '70', '71', '72', '73', '74', '75',
        '98', '99'
    ];

    const $valorTotalServico     = $('#txtTotal');

    // ==========================================
    // INICIALIZAÇÃO
    // ==========================================

    validarTomadorExterior();
    
    $tipoRetFederal.closest('label').hide();
    $divBaseCalcFederal.closest('label').hide()

    desabilitarCampo($ddlSuspExig);          
    desabilitarCampo($ddlImunidade);           
    desabilitarCampo($txtProcExig);
    desabilitarCampo($regimeEspTrib);
    desabilitarCampo($txtArt);
    desabilitarCampo($tipoRetencao);
    desabilitarCampo($txtCodigoObra);
    desabilitarCampo($txtDeducaoBaseCalculo);
    desabilitarCampo($txtBaseCalculoISS);
    desabilitarCampo($txtAliquota);
    desabilitarCampo($txtValorISSQN);
    desabilitarCampo($txtValorRetido);
    desabilitarCampo($ddlSituacaoTributaria);
    desabilitarCampo($ddlClassificacaoTributaria);

    
    $('#grupoImovel').hide();
    $('#grupoImovelEnteGov').hide();

    resetarTributacaoFederal();

    $txtDescServicos.on('input', function () {
        this.value = this.value.replace(/[\r\n]+/g, '');
    });

    $txtInfoComplementares.on('input', function () {
        this.value = this.value.replace(/[\r\n]+/g, '');
    });

    $ddlTipoRetFederal.on('change', function (event) {
        calculos();
    })

    $tipoRetFederal.on('change', function (event) {
        event.preventDefault();

        const tpRetFederal = $(this).val();
        const situacaoTribPisCofins = $sitTribFederal.val();

        switch (tpRetFederal) {
            case '0':
                if(situacaoTribPisCofins == '00'){
                    desabilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '01'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '02'){
                    desabilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '03'){
                    desabilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '04'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    desabilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '05'){
                    desabilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '06'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    desabilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '07'){
                    desabilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '08'){
                    desabilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '09'){
                    desabilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '49'){
                    desabilitarCampo($valorCSLL);
                }else{
                    if (cstsCredito.includes(situacaoTribPisCofins)) {
                        desabilitarCampo($valorCSLL);
                    }
                } 
                break;

            case '1':
                if(situacaoTribPisCofins == '00'){
                    habilitarCampo($valorCSLL);
                    habilitarCampo($valorIRRF);
                    habilitarCampo($valorCP)
                }else if(situacaoTribPisCofins == '01'){
                    desabilitarCampo($valorPIS);
                    desabilitarCampo($valorCOFINS);
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '02'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '03'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '04'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '05'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '06'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '07'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '08'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '09'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '49'){
                    habilitarCampo($valorCSLL)
                }else{
                    if (cstsCredito.includes(situacaoTribPisCofins)) {
                        habilitarCampo($valorCSLL)
                    }
                } 
                break;

            case '2':
                if(situacaoTribPisCofins == '00'){
                    habilitarCampo($valorCSLL);
                    habilitarCampo($valorIRRF);
                    habilitarCampo($valorCP)
                }else if(situacaoTribPisCofins == '01'){
                    desabilitarCampo($valorPIS);
                    desabilitarCampo($valorCOFINS);
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '02'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '03'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '04'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '05'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '06'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '07'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '08'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '09'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '49'){
                    habilitarCampo($valorCSLL)
                }else{
                    if (cstsCredito.includes(situacaoTribPisCofins)) {
                        habilitarCampo($valorCSLL)
                    }
                } 
                break;

            case '3':
                if(situacaoTribPisCofins == '00'){
                    habilitarCampo($valorCSLL);
                    habilitarCampo($valorIRRF);
                    habilitarCampo($valorCP)
                }else if(situacaoTribPisCofins == '01'){
                    desabilitarCampo($valorPIS);
                    desabilitarCampo($valorCOFINS);
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '02'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '03'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '04'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '05'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '06'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '07'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '08'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '09'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '49'){
                    habilitarCampo($valorCSLL)
                }else{
                    if (cstsCredito.includes(situacaoTribPisCofins)) {
                        habilitarCampo($valorCSLL)
                    }
                } 
                break;

            case '4':
                if(situacaoTribPisCofins == '00'){
                    habilitarCampo($valorCSLL);
                    habilitarCampo($valorIRRF);
                    habilitarCampo($valorCP)
                }else if(situacaoTribPisCofins == '01'){
                    desabilitarCampo($valorPIS);
                    desabilitarCampo($valorCOFINS);
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '02'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '03'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '04'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '05'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '06'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '07'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '08'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '09'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '49'){
                    habilitarCampo($valorCSLL)
                }else{
                    if (cstsCredito.includes(situacaoTribPisCofins)) {
                        habilitarCampo($valorCSLL)
                    }
                } 
                break;

            case '5':
                if(situacaoTribPisCofins == '00'){
                    habilitarCampo($valorCSLL);
                    habilitarCampo($valorIRRF);
                    habilitarCampo($valorCP)
                }else if(situacaoTribPisCofins == '01'){
                    desabilitarCampo($valorPIS);
                    desabilitarCampo($valorCOFINS);
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '02'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '03'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '04'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '05'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '06'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '07'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '08'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '09'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '49'){
                    habilitarCampo($valorCSLL)
                }else{
                    if (cstsCredito.includes(situacaoTribPisCofins)) {
                        habilitarCampo($valorCSLL)
                    }
                } 
                break;

            case '6':
                if(situacaoTribPisCofins == '00'){
                    habilitarCampo($valorCSLL);
                    habilitarCampo($valorIRRF);
                    habilitarCampo($valorCP)
                }else if(situacaoTribPisCofins == '01'){
                    desabilitarCampo($valorPIS);
                    desabilitarCampo($valorCOFINS);
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '02'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '03'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '04'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '05'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '06'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '07'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '08'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '09'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '49'){
                    habilitarCampo($valorCSLL)
                }else{
                    if (cstsCredito.includes(situacaoTribPisCofins)) {
                        habilitarCampo($valorCSLL)
                    }
                } 
                break;

            case '7':
                if(situacaoTribPisCofins == '00'){
                    habilitarCampo($valorCSLL);
                    habilitarCampo($valorIRRF);
                    habilitarCampo($valorCP)
                }else if(situacaoTribPisCofins == '01'){
                    desabilitarCampo($valorPIS);
                    desabilitarCampo($valorCOFINS);
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '02'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '03'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '04'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '05'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '06'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '07'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '08'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '09'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '49'){
                    habilitarCampo($valorCSLL)
                }else{
                    if (cstsCredito.includes(situacaoTribPisCofins)) {
                        habilitarCampo($valorCSLL)
                    }
                } 
                break;

            case '8':
                if(situacaoTribPisCofins == '00'){
                    habilitarCampo($valorCSLL);
                    habilitarCampo($valorIRRF);
                    habilitarCampo($valorCP)
                }else if(situacaoTribPisCofins == '01'){
                    desabilitarCampo($valorPIS);
                    desabilitarCampo($valorCOFINS);
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '02'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '03'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '04'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '05'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '06'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '07'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '08'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '09'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '49'){
                    habilitarCampo($valorCSLL)
                }else{
                    if (cstsCredito.includes(cst)) {
                        habilitarCampo($valorCSLL) 
                    }
                }              
                break;

            case '9':
                if(situacaoTribPisCofins == '00'){
                    habilitarCampo($valorCSLL);
                    habilitarCampo($valorIRRF);
                    habilitarCampo($valorCP)
                }else if(situacaoTribPisCofins == '01'){
                    desabilitarCampo($valorPIS);
                    desabilitarCampo($valorCOFINS);
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '02'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '03'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '04'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '05'){
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '06'){
                    desabilitarCampo($aliqPIS);
                    $aliqPIS.val('0,00');
                    desabilitarCampo($aliqCOFINS);
                    $aliqCOFINS.val('0,00');
                    habilitarCampo($valorCSLL);
                }else if(situacaoTribPisCofins == '07'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '08'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '09'){
                    habilitarCampo($valorCSLL)
                }else if(situacaoTribPisCofins == '49'){
                    habilitarCampo($valorCSLL)
                }else{
                    if (cstsCredito.includes(situacaoTribPisCofins)) {
                        habilitarCampo($valorCSLL)
                    }
                } 
                break;
        }
    });

    $sitTribFederal.on('change', function (event) {
        event.preventDefault();

        const situacaoTribPisCofins = $(this).val();

        // Primeiro limpa o estado anterior
        resetarTributacaoFederal();

        $tipoRetFederal.closest('label').show();

        switch (situacaoTribPisCofins) {
            case '00':
                cst00();
                break;
            case '01':
                cst01();
                break;

            case '02':
                cst02();
                break;

            case '03':
                cst03();
                break;

            case '04':
                cst04();
                break;

            case '05':
                cst05();
                break;

            case '06':
                cst06();
                break;

            case '07':
                cst07();
                break;

            case '08':
                cst08();
                break;

            case '09':
                cst09();
                break;

            case '49':
                cst49();
                break;

            default:
                if (cstsCredito.includes(situacaoTribPisCofins)) {
                    configurarCSTCredito();
                }
                break;
        }
    });

    $tributacaoIssqn.on('change', function ( event ) {
        event.preventDefault();
        valorCampo = $(this).val();

        habilitarCampo($regimeEspTrib);
        habilitarCampo($txtDeducaoBaseCalculo);

        if(tomadorExterior || valorCampo == 3){
            $('#containerComEx').show();
            $('#divPaisResult').show();
        }else{
            $('#containerComEx').hide();
            $('#divPaisResult').hide();
        }
    });    

    function validarTomadorExterior(){
        if(tomadorExterior){
            $('#containerComEx').show();

            campoObrigatorio($comexModoPrestacao);
            campoObrigatorio($comexVincPrest);
            campoObrigatorio($comexTipoMoeda);
            campoObrigatorio($comexVservMoeda);
            campoObrigatorio($comexMecAfComexp);
            campoObrigatorio($comexMecAfComext);
            campoObrigatorio($comexMovTempBens);
            campoObrigatorio($comexMdic);

            //issqn
            campoObrigatorio($ddlPaisResult);
        }else{
            /*campoNaoObrigatorio($comexModoPrestacao);
            campoNaoObrigatorio($comexVincPrest);
            campoNaoObrigatorio($comexTipoMoeda);
            campoNaoObrigatorio($comexVservMoeda);
            campoNaoObrigatorio($comexMecAfComexp);
            campoNaoObrigatorio($comexMecAfComext);
            campoNaoObrigatorio($comexMovTempBens);
            campoNaoObrigatorio($comexMdic);*/

            $('#containerComEx').hide();
        }
    }

    $regimeEspTrib.on('change', function ( event ) {
        event.preventDefault();

        habilitarCampo($tipoRetencao);
        habilitarCampo($aliquotaIssqn);

        calcularValorIssqn();
    }); 

    //ddlTipoRetencao
    $tipoRetencao.on('change', function(event){
        event.preventDefault();
        tp = $(this).val();

        if(tp != 1){
            $txtValorRetido.val($txtValorISSQN.val());
        }else{
            $txtValorRetido.val('');
        }

        calculos();
    });
    
    function calcularValorIssqn() {
        const baseCalcIssqn = converterNumero($valorTotalServico.val());//valor total do serviço
        const aliquotaIssqn = converterNumero($aliquotaIssqn.val());
        const valorDeducao = converterNumero($txtDeducaoBaseCalculo.val());

        const valorIssqn = (baseCalcIssqn - valorDeducao ) * (aliquotaIssqn / 100);
        
        $txtBaseCalculoISS.val( formatarMoeda(baseCalcIssqn - valorDeducao) )

        $txtValorISSQN.val(formatarMoeda(valorIssqn));
        
        if( $tipoRetencao.val() != 1 ){
            $txtValorRetido.val($txtValorISSQN.val());
        }else{
            $txtValorRetido.val('');
        }
    }

    function converterNumero(valor) {
        if (!valor) {
            return 0;
        }

        valor = valor.toString().trim();

        // Remove separador de milhar e transforma vírgula em ponto
        valor = valor.replace(/\./g, '').replace(',', '.');

        const numero = parseFloat(valor);

        return isNaN(numero) ? 0 : numero;
    }

    function formatarMoeda(valor) {
        return valor.toLocaleString('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    $aliquotaIssqn.on('change', function () {
        calcularValorIssqn();
    });

    $valorCSLL.on('change', function () {
        calculos();
    });

    $valorIRRF.on('change', function () {
        calculos();
    });

    $valorCP.on('change', function () {
        calculos();
    });

    function calcularPisCofins() {
        const base      = converterNumero($txtBaseCalcFederal.val());
        const aliqPIS   = converterNumero($txtAliqPIS.val());
        const aliqCOFINS = converterNumero($txtAliqCOFINS.val());

        // Limpa os valores se não houver base
        if (base <= 0) {
            $txtValorPis.val('');
            $txtValorCOFINS.val('');

            $txtValorPis.prop('readonly', false);
            $txtValorCOFINS.prop('readonly', false);

            return;
        }

        // Validação das alíquotas
        
        if (aliqPIS == 0) {
            $txtValorPis.val('');
            $txtValorPis.prop('readonly', false);
        } else {
            const valorPIS = base * (aliqPIS / 100);

            $txtValorPis
                .val(formatarMoeda(valorPIS))
                .prop('readonly', true);
        }

        if (aliqCOFINS == 0) {
            $txtValorCOFINS.val('');
            $txtValorCOFINS.prop('readonly', false);
        } else {
            const valorCOFINS = base * (aliqCOFINS / 100);

            $txtValorCOFINS
                .val(formatarMoeda(valorCOFINS))
                .prop('readonly', true);
        }
    }

    $baseCalcFederal.on('change', function () {
        calcularPisCofins();
        calculos();
    });

    $aliqPIS.on('change', function () {
        calcularPisCofins();
        calculos();
    });

    $aliqCOFINS.on('change', function () {
        calcularPisCofins();
        calculos();
    });

    $empresaAtividade.on('change', function(event){
        valorCampo = $(this).val();
        obterAtividade(valorCampo);
    });

    $ddlSituacaoTributaria.on('change', function(event){
        valorCampo = $(this).val();
        obterClassificacoesTributarias(valorCampo);
    });

    function obterClassificacoesTributarias(valorCampo){
        $.getJSON('/c/emissor/obter/classificacoes-tributarias?q=' + valorCampo, function (data) {
            //console.log(data);
            //
            $ddlClassificacaoTributaria.empty();
            $ddlClassificacaoTributaria.append('<option value="">Selecione</option>');

             $.each(data, function (_, cClassTrib) {
                $ddlClassificacaoTributaria.append(
                    $('<option>', {
                        value: cClassTrib.codigo,
                        text: cClassTrib.codigo + ' - ' + cClassTrib.descricao,
                        //selected: tribNac.id == tribNacSelecionada
                    })
                );

            });
        });
    }

    function validarCamposPisCofins() {
        let valido = true;

        const base = $baseCalcFederal.val().trim();
        const pis = $aliqPIS.val().trim();
        const cofins = $aliqCOFINS.val().trim();

        [$baseCalcFederal, $aliqPIS, $aliqCOFINS].forEach(function ($campo) {
            $campo.removeClass('border-red-500');
        });

        if (!base) {
            $baseCalcFederal.addClass('border-red-500');
            valido = false;
        }

        if (!pis) {
            $aliqPIS.addClass('border-red-500');
            valido = false;
        }

        if (!cofins) {
            $aliqCOFINS.addClass('border-red-500');
            valido = false;
        }

        return valido;
    }

    function calcularPisCofins() {
        if (!validarCamposPisCofins()) {
            $valorPIS.val('').prop('readonly', false);
            $valorCOFINS.val('').prop('readonly', false);
            return;
        }

        const base       = converterNumero($txtBaseCalcFederal.val());
        const aliqPIS    = converterNumero($txtAliqPIS.val());
        const aliqCOFINS = converterNumero($txtAliqCOFINS.val());

        const valorPIS = base * (aliqPIS / 100);
        const valorCOFINS = base * (aliqCOFINS / 100);

        $valorPIS
            .val(formatarMoeda(valorPIS))
            .prop('readonly', true);

        $valorCOFINS
            .val(formatarMoeda(valorCOFINS))
            .prop('readonly', true);
    }

    function formatoBrasileiro(valor) {
        if (valor === null || valor === undefined || valor === '') {
            return '';
        }

        return valor.toString().replace('.', ',');
    }

    function calcularPisCofins() {
        if (!validarCamposPisCofins()) {
            $valorPIS.val('').prop('readonly', false);
            $valorCOFINS.val('').prop('readonly', false);
            return;
        }

        const base       = converterNumero($baseCalcFederal.val());
        const aliqPIS    = converterNumero($aliqPIS.val());
        const aliqCOFINS = converterNumero($aliqCOFINS.val());

        const valorPIS = base * (aliqPIS / 100);
        const valorCOFINS = base * (aliqCOFINS / 100);

        $valorPIS
            .val(formatarMoeda(valorPIS))
            .prop('readonly', true);

        $valorCOFINS
            .val(formatarMoeda(valorCOFINS))
            .prop('readonly', true);
    }

    function obterAtividade(codigoAtividade){
        $.getJSON('/c/emissor/obter/percentual-atividade-mun?q=' + codigoAtividade, function (data) {
            //$('#txtAliquota').val(formatoBrasileiro(data.aliquota));
        });
    }

    $ddlIndicadorOperacao.on('change', function (event) {
        event.preventDefault();
        habilitarCampo($ddlSituacaoTributaria);
        
        /*const totalServico = converterNumero($valorTotalServico.val())
        
        const baseCalcIssqn = converterNumero($txtBaseCalculoISS.val());
        const aliquotaIssqn = converterNumero($aliquotaIssqn.val());
        //const valorDeducao = converterNumero($txtDeducaoBaseCalculo.val());

        const valorIssqn = (baseCalcIssqn) * (aliquotaIssqn / 100);
        

        const base       = converterNumero($baseCalcFederal.val());
        const aliqPIS    = converterNumero($aliqPIS.val());
        const aliqCOFINS = converterNumero($aliqCOFINS.val());

        const valorPIS = base * (aliqPIS / 100);
        const valorCOFINS = base * (aliqCOFINS / 100);

        const totalBC = totalServico - valorPIS - valorCOFINS - valorIssqn;
        
        $txtBaseCalc.val(formatoBrasileiro(totalBC)); */
        calculos();
    });

    $ddlSituacaoTributaria.on('change', function (event) {
        event.preventDefault();
        habilitarCampo($ddlClassificacaoTributaria);
    });

    $('#cTribNac').on('change', function (event) {
        event.preventDefault();
        consultarPercentualTribNac($(this).val());

        const itens = [
            '070201',
            '070202',
            '070401',
            '070501',
            '070502',
            '070601',
            '070602',
            '070701',
            '070801',
            '071701',
            '071901'
        ];

        //grupo 12
        const eventos = [
            '120801',
            '120802',
            '120803',
        ];

        // Remove os pontos
        const codigo = $(this).val().replace(/\./g, '');

        if ($.inArray(codigo, itens) !== -1) {
            // É um dos códigos
            //console.log('Código válido:', codigo);                 
            $grupoDadosObra.show();
            //campoObrigatorio($txtInscImob);        
            campoObrigatorio($txtCepObras);        
            campoObrigatorio($txtEnderecoObras);   
            campoObrigatorio($txtNumeroObras);     
            campoObrigatorio($txtBairroObras);     
            campoObrigatorio($txtCidadeObras);     
            campoObrigatorio($txtUFObras);
            campoObrigatorio($txtComplementoObras);
        }else{
            campoNaoObrigatorio($txtInscImob);        
            campoNaoObrigatorio($txtCepObras);        
            campoNaoObrigatorio($txtEnderecoObras);   
            campoNaoObrigatorio($txtNumeroObras);     
            campoNaoObrigatorio($txtBairroObras);     
            campoNaoObrigatorio($txtCidadeObras);     
            campoNaoObrigatorio($txtUFObras);      
            campoNaoObrigatorio($txtComplementoObras);   
            $grupoDadosObra.hide();
        }

        //eventos
        if ($.inArray(codigo, eventos) !== -1) {
            // É um dos códigos
            //console.log('Código válido:', codigo);                 
            $grupoEvento.show();
            //campoObrigatorio($txtInscImob);        
            campoObrigatorio($nomeEvento);
            campoObrigatorio($dtiniEvento);
            campoObrigatorio($dtfimEvento);
            campoObrigatorio($txtCepEvento);
            campoObrigatorio($txtEnderecoEvento);
            campoObrigatorio($txtNumeroEvento);
            campoObrigatorio($txtComplementoEvento);
            campoObrigatorio($txtBairroEvento);
            campoObrigatorio($txtUFEvento);
            campoObrigatorio($txtCidadeEvento);
        }else{
            campoNaoObrigatorio($nomeEvento);
            campoNaoObrigatorio($dtiniEvento);
            campoNaoObrigatorio($dtfimEvento);
            campoNaoObrigatorio($txtCepEvento);
            campoNaoObrigatorio($txtEnderecoEvento);
            campoNaoObrigatorio($txtNumeroEvento);
            campoNaoObrigatorio($txtComplementoEvento);
            campoNaoObrigatorio($txtBairroEvento);
            campoNaoObrigatorio($txtUFEvento);
            campoNaoObrigatorio($txtCidadeEvento);
            $grupoEvento.hide();
        }

        //nova regra para tpOper e tpEnteGov
        // Extrai os quatro primeiros dígitos
        let itemLC116 = codigo.substring(0, 4);

        // Itens específicos da LC 116
        const itensPermitidos = [
            '2505',
            '1509',
            '1712',
            '1005'
        ];

        // Verifica as condições
        //let exibirCampo = (tpEnteGov !== null && tpEnteGov !== '') ||
        // Verifica se o código pertence a algum dos itens
        let exibirCampos = itensPermitidos.includes(itemLC116);

        // Exibe ou oculta os campos
        if (exibirCampos) {
            mostrarCampo($ddlTpOper);
            campoObrigatorio($ddlTpOper);
        } else {
            ocultarCampo($ddlTpOper);
            campoNaoObrigatorio($ddlTpOper);
        }
    });

    /*
    <MensagemRetorno>
            <Codigo>E0932</Codigo>
            <Mensagem>É obrigatório o grupo de informações relativo ao imóvel na DPS quando o código indicador da operação informado for relativo a operações com imóveis (020101, 020201 ou 020301), conforme a tabela IndOp do ANEXO_C-INDOP_IBSCBS-SNNFSe-ESPEC.</Mensagem>
            <Correcao>Se o código de tributação nacional (cTribNac) não pertencer a algum dos subitens 07.02.01, 07.02.02, 07.04.01, 07.05,01, 07.05.02, 07.06.01, 07.06.02, 07.07.01, 07.08.01, 07.17.01, 07.19.01, 14.14.03 e 14.14.04 da lista de serviços e, o código indicador da operação (cIndOp) for relativo a operações com imóveis (020101, 020201 ou 020301), então o grupo de informações de imóvel é obrigatório.</Correcao>
          </MensagemRetorno>
    */
    $ddlIndicadorOperacao.on('change', function (event) {
        event.preventDefault(); 
        
        const codigosTributacao = [
            '070201',
            '070202',
            '070401',
            '070501',
            '070502',
            '070601',
            '070602',
            '070701',
            '070801',
            '071701',
            '071901',
            '141403',
            '141404'
        ];

        const codigosOperacaoImovel = [
            '020101',
            '020201',
            '020301'
        ];
             
        // Código de tributação nacional (remove pontos)
        const cTribNac = ($('#cTribNac').val() || '').replace(/\D/g, '');

        // Código indicador da operação
        const cIndOp = ($(this).val() || '').trim();

        // Verifica se o código de tributação NÃO pertence à lista
        const tributacaoForaDaLista = !codigosTributacao.includes(cTribNac);

        // Verifica se a operação é relativa a imóveis
        const operacaoImovel = codigosOperacaoImovel.includes(cIndOp);

        // Regra de obrigatoriedade
        const imovelObrigatorio = tributacaoForaDaLista && operacaoImovel;


         if (imovelObrigatorio) {
            // Tornar grupo de informações do imóvel obrigatório
            console.log('Grupo de informações do imóvel é obrigatório.');

            // Exemplo:
            $('#grupoImovel').show();
            $('#grupoImovelEnteGov').show();
            [
                $txtinscImobFisc,
                $txtEnderecoImovel,
                $txtNumeroImovel,
                $txtComplementoImovel,
                $txtUFImovel,
                $txtCidadeImovel,
                $txtCepImovel,
                $txtBairroImovel
            ].forEach(campo => campoObrigatorio(campo));        

        } else {
            console.log('Grupo de informações do imóvel não é obrigatório.');

            // Exemplo:
            $('#grupoImovel').hide();
            $('#grupoImovelEnteGov').hide();
            [
                $txtinscImobFisc,
                $txtEnderecoImovel,
                $txtNumeroImovel,
                $txtComplementoImovel,
                $txtUFImovel,
                $txtCidadeImovel,
                $txtCepImovel,
                $txtBairroImovel
            ].forEach(campo => campoNaoObrigatorio(campo));            
        }
    });    

    function consultarPercentualTribNac(cTribNac){
        $.getJSON('/c/emissor/obter/percentual-trib-nac?q=' + cTribNac, function (data) {
            $('#txtPercentualTribSN').val(formatoBrasileiro(data.aliquota));
        });
    }

    $valorTotalServico.on('blur', function () {
        valorServico = $(this).val();
        $txtBaseCalculoISS.val(valorServico);
        $txtBaseCalc.val(valorServico);
    });

    $txtDeducaoBaseCalculo.on('blur', function(event){
        event.preventDefault();
        calcularValorIssqn();
    });

    function mostrarCampo($campo) {
        $campo.closest('label').show();
    }

    function ocultarCampo($campo) {
        $campo.closest('label').hide();
    }

    function campoObrigatorio($campo){
        $campo.prop('required', true);
    }

    function campoNaoObrigatorio($campo){
        $campo.prop('required', false);
    }

    function habilitarCampo($campo) {
        $campo.prop('disabled', false);
        $campo.css('background-color', '');
    }

    function desabilitarCampo($campo) {

        $campo.prop('disabled', true);
        $campo.css('background-color', '#D3D3D3');
    }

    function campoSomenteLeitura($campo){
        $campo.prop('readonly', true);
        $campo.css('background-color', '#fffff0');
    }

    function campoEditavel($campo){
        $campo.prop('readonly', false);
        $campo.css('background-color', '');
    }

    function limparCampo($campo) {
        $campo.val('');
    }

    function configurarValoresCalculados() {
        desabilitarCampo($valorPIS);
        desabilitarCampo($valorCOFINS);
    }

    function cst00(){
        $divValorCSLL.show();
        habilitarCampo($valorCSLL);

        $divValorIRRF.show();
        mostrarCampo($valorIRRF);
        habilitarCampo($valorIRRF);
    
        $divValorCP.show();
        mostrarCampo($valorCP);
        habilitarCampo($valorCP);
    }

    function cst01() {
        $divValorPIS.show();
        $divValorCOFINS.show();
        configurarValoresCalculados();
       
        mostrarCampo($baseCalcFederal);
        habilitarCampo($baseCalcFederal);

        mostrarCampo($aliqPIS);
        habilitarCampo($aliqPIS);

        mostrarCampo($aliqCOFINS);
        habilitarCampo($aliqCOFINS);

        mostrarCampo($valorPIS);
        desabilitarCampo($valorPIS);

        mostrarCampo($valorCOFINS);
        desabilitarCampo($valorCOFINS);

        $divValorCSLL.show();
        mostrarCampo($valorCSLL);
        desabilitarCampo($valorCSLL);
                
        $divValorIRRF.show()
        mostrarCampo($valorIRRF);
        habilitarCampo($valorIRRF);

        $divValorCP.show();
        mostrarCampo($valorCP);
        habilitarCampo($valorCP);
    }

    function cst02() {
        $divValorPIS.show();
        $divValorCOFINS.show();
        configurarValoresCalculados();
       
        mostrarCampo($baseCalcFederal);
        habilitarCampo($baseCalcFederal);

        mostrarCampo($aliqPIS);
        habilitarCampo($aliqPIS);

        mostrarCampo($aliqCOFINS);
        habilitarCampo($aliqCOFINS);

        mostrarCampo($valorPIS);
        desabilitarCampo($valorPIS);

        mostrarCampo($valorCOFINS);
        desabilitarCampo($valorCOFINS);

        $divValorCSLL.show();
        mostrarCampo($valorCSLL);
        habilitarCampo($valorCSLL);
                
        $divValorIRRF.show()
        mostrarCampo($valorIRRF);
        habilitarCampo($valorIRRF);

        $divValorCP.show();
        mostrarCampo($valorCP);
        habilitarCampo($valorCP);
    }

    function cst03() {
        $divValorPIS.show();
        $divValorCOFINS.show();
        configurarValoresCalculados();
       
        mostrarCampo($baseCalcFederal);
        habilitarCampo($baseCalcFederal);

        mostrarCampo($aliqPIS);
        habilitarCampo($aliqPIS);

        mostrarCampo($aliqCOFINS);
        habilitarCampo($aliqCOFINS);

        mostrarCampo($valorPIS);
        desabilitarCampo($valorPIS);

        mostrarCampo($valorCOFINS);
        desabilitarCampo($valorCOFINS);

        $divValorCSLL.show();
        mostrarCampo($valorCSLL);
        habilitarCampo($valorCSLL);
                
        $divValorIRRF.show()
        mostrarCampo($valorIRRF);
        habilitarCampo($valorIRRF);

        $divValorCP.show();
        mostrarCampo($valorCP);
        habilitarCampo($valorCP);
    }

    function cst04() {
        $divValorPIS.show();
        $divValorCOFINS.show();
        configurarValoresCalculados();
       
        mostrarCampo($baseCalcFederal);
        habilitarCampo($baseCalcFederal);

        mostrarCampo($aliqPIS);
        desabilitarCampo($aliqPIS);
        $aliqPIS.val('0,00');

        mostrarCampo($aliqCOFINS);
        desabilitarCampo($aliqCOFINS);
        $aliqCOFINS.val('0,00');

        mostrarCampo($valorPIS);
        desabilitarCampo($valorPIS);

        mostrarCampo($valorCOFINS);
        desabilitarCampo($valorCOFINS);

        $divValorCSLL.show();
        mostrarCampo($valorCSLL);
        habilitarCampo($valorCSLL);
                
        $divValorIRRF.show()
        mostrarCampo($valorIRRF);
        habilitarCampo($valorIRRF);

        $divValorCP.show();
        mostrarCampo($valorCP);
        habilitarCampo($valorCP);
    }

    function cst05() {

        $divValorPIS.show();
        $divValorCOFINS.show();
        configurarValoresCalculados();
       
        mostrarCampo($baseCalcFederal);
        habilitarCampo($baseCalcFederal);

        mostrarCampo($aliqPIS);
        habilitarCampo($aliqPIS);

        mostrarCampo($aliqCOFINS);
        habilitarCampo($aliqCOFINS);

        mostrarCampo($valorPIS);
        desabilitarCampo($valorPIS);

        mostrarCampo($valorCOFINS);
        desabilitarCampo($valorCOFINS);

        $divValorCSLL.show();
        mostrarCampo($valorCSLL);
        habilitarCampo($valorCSLL);
                
        $divValorIRRF.show()
        mostrarCampo($valorIRRF);
        habilitarCampo($valorIRRF);

        $divValorCP.show();
        mostrarCampo($valorCP);
        habilitarCampo($valorCP);
    }

    function cst06() {
       $divValorPIS.show();
        $divValorCOFINS.show();
        configurarValoresCalculados();
       
        mostrarCampo($baseCalcFederal);
        habilitarCampo($baseCalcFederal);

        mostrarCampo($aliqPIS);
        desabilitarCampo($aliqPIS);
        $aliqPIS.val('0,00');

        mostrarCampo($aliqCOFINS);
        desabilitarCampo($aliqCOFINS);
        $aliqCOFINS.val('0,00');

        mostrarCampo($valorPIS);
        desabilitarCampo($valorPIS);

        mostrarCampo($valorCOFINS);
        desabilitarCampo($valorCOFINS);

        $divValorCSLL.show();
        mostrarCampo($valorCSLL);
        desabilitarCampo($valorCSLL);
                
        $divValorIRRF.show()
        mostrarCampo($valorIRRF);
        habilitarCampo($valorIRRF);

        $divValorCP.show();
        mostrarCampo($valorCP);
        habilitarCampo($valorCP);
    }    

    function cst07() {

       $divValorPIS.show();
        $divValorCOFINS.show();
        configurarValoresCalculados();
       
        mostrarCampo($baseCalcFederal);
        habilitarCampo($baseCalcFederal);

        mostrarCampo($aliqPIS);
        habilitarCampo($aliqPIS);

        mostrarCampo($aliqCOFINS);
        habilitarCampo($aliqCOFINS);

        mostrarCampo($valorPIS);
        desabilitarCampo($valorPIS);

        mostrarCampo($valorCOFINS);
        desabilitarCampo($valorCOFINS);

        $divValorCSLL.show();
        mostrarCampo($valorCSLL);
        habilitarCampo($valorCSLL);
                
        $divValorIRRF.show()
        mostrarCampo($valorIRRF);
        habilitarCampo($valorIRRF);

        $divValorCP.show();
        mostrarCampo($valorCP);
        habilitarCampo($valorCP);
    }

    function cst08() {
        $divValorPIS.show();
        $divValorCOFINS.show();
        configurarValoresCalculados();
       
        mostrarCampo($baseCalcFederal);
        habilitarCampo($baseCalcFederal);

        mostrarCampo($aliqPIS);
        habilitarCampo($aliqPIS);

        mostrarCampo($aliqCOFINS);
        habilitarCampo($aliqCOFINS);

        mostrarCampo($valorPIS);
        desabilitarCampo($valorPIS);

        mostrarCampo($valorCOFINS);
        desabilitarCampo($valorCOFINS);

        $divValorCSLL.show();
        mostrarCampo($valorCSLL);
        habilitarCampo($valorCSLL);
                
        $divValorIRRF.show()
        mostrarCampo($valorIRRF);
        habilitarCampo($valorIRRF);

        $divValorCP.show();
        mostrarCampo($valorCP);
        habilitarCampo($valorCP);
    }

    function cst09() {
        $divValorPIS.show();
        $divValorCOFINS.show();
        configurarValoresCalculados();
       
        mostrarCampo($baseCalcFederal);
        habilitarCampo($baseCalcFederal);

        mostrarCampo($aliqPIS);
        habilitarCampo($aliqPIS);

        mostrarCampo($aliqCOFINS);
        habilitarCampo($aliqCOFINS);

        mostrarCampo($valorPIS);
        desabilitarCampo($valorPIS);

        mostrarCampo($valorCOFINS);
        desabilitarCampo($valorCOFINS);

        $divValorCSLL.show();
        mostrarCampo($valorCSLL);
        habilitarCampo($valorCSLL);
                
        $divValorIRRF.show()
        mostrarCampo($valorIRRF);
        habilitarCampo($valorIRRF);

        $divValorCP.show();
        mostrarCampo($valorCP);
        habilitarCampo($valorCP);
    }

    function cst49() {
        $divValorPIS.show();
        $divValorCOFINS.show();
        configurarValoresCalculados();
       
        mostrarCampo($baseCalcFederal);
        habilitarCampo($baseCalcFederal);

        mostrarCampo($aliqPIS);
        habilitarCampo($aliqPIS);

        mostrarCampo($aliqCOFINS);
        habilitarCampo($aliqCOFINS);

        mostrarCampo($valorPIS);
        desabilitarCampo($valorPIS);

        mostrarCampo($valorCOFINS);
        desabilitarCampo($valorCOFINS);

        $divValorCSLL.show();
        mostrarCampo($valorCSLL);
        habilitarCampo($valorCSLL);
                
        $divValorIRRF.show()
        mostrarCampo($valorIRRF);
        habilitarCampo($valorIRRF);

        $divValorCP.show();
        mostrarCampo($valorCP);
        habilitarCampo($valorCP);
    }

    //se tiver particularidade depois chamo separado
    /*function cst50() {
        configurarCSTCredito();
    }

    function cst51() {
        configurarCSTCredito();
    }

    function cst52() {
        configurarCSTCredito();
    }

    function cst53() {
        configurarCSTCredito();
    }

    function cst54() {
        configurarCSTCredito();
    }

    function cst55() {
        configurarCSTCredito();
    }

    function cst56() {
        configurarCSTCredito();
    }

    function cst60() {
        configurarCSTCredito();
    }

    function cst61() {
        configurarCSTCredito();
    }

    function cst62() {
        configurarCSTCredito();
    }

    function cst63() {
        configurarCSTCredito();
    }

    function cst64() {
        configurarCSTCredito();
    }

    function cst65() {
        configurarCSTCredito();
    }

    function cst66() {
        configurarCSTCredito();
    }


    function cst70() {
        configurarCSTCredito();
    }

    function cst71() {
        configurarCSTCredito();
    }

    function cst72() {
        configurarCSTCredito();
    }

    function cst73() {
        configurarCSTCredito();
    }

    function cst74() {
        configurarCSTCredito();
    }

    function cst75() {
        configurarCSTCredito();
    }

    function cst98() {
        configurarCSTCredito();
    }

    function cst99() {
        configurarCSTCredito();
    }*/


    function obterTributosRetidos() {
        const tipo = $('#ddlTipoRetFederal').val();

        const regras = {
            '0': { pis: false, cofins: false, csll: false },
            '1': { pis: true,  cofins: true,  csll: false },
            '2': { pis: false, cofins: false, csll: false },
            '3': { pis: true,  cofins: true,  csll: true },
            '4': { pis: true,  cofins: true,  csll: false },
            '5': { pis: true,  cofins: false, csll: false },
            '6': { pis: false, cofins: true,  csll: false },
            '7': { pis: false, cofins: true,  csll: true },
            '8': { pis: false, cofins: false, csll: true },
            '9': { pis: true,  cofins: false, csll: true }
        };

        return regras[tipo] || {
            pis: false,
            cofins: false,
            csll: false
        };
    }

    function calculos(){
        valorLiquido = converterNumero($valorTotalServico.val());

        if ($txtDescontoInCondicionado.length > 0 && $txtDescontoInCondicionado.is(':visible')) {
            valorLiquido = valorLiquido - converterNumero($txtDescontoInCondicionado.val())
        }

        if ($txtDescontoCondicionado.length > 0 && $txtDescontoCondicionado.is(':visible')) {
            valorLiquido = valorLiquido - converterNumero($txtDescontoCondicionado.val())
        }

        //ISSQN
        if($tipoRetencao.val() != 1){
            if(converterNumero($txtDeducaoBaseCalculo.val()) > 0 && converterNumero($txtAliquota.val()) > 0){
                valorIssqn = formatoBrasileiro(
                    (converterNumero($valorTotalServico.val()) - converterNumero($txtDeducaoBaseCalculo.val())) * (converterNumero($txtAliquota.val()) / 100)
                );
            }else{
                valorIssqn = formatoBrasileiro(converterNumero($valorTotalServico.val()) * (converterNumero($txtAliquota.val()) / 100));
            }
            
            valorLiquido = valorLiquido - converterNumero(valorIssqn);
        }


        //tributação federal calculos
        valorPis = 0;
        valorCofins = 0;
        somaTributosFederais = 0;

        const retidos = obterTributosRetidos();
        const baseFederal = converterNumero($baseCalcFederal.val());

        if (converterNumero($aliqPIS.val()) > 0) {
            valorPis = baseFederal * (converterNumero($aliqPIS.val()) / 100);
        }

        if (converterNumero($aliqCOFINS.val()) > 0) {
            valorCofins = baseFederal * (converterNumero($aliqCOFINS.val()) / 100);
        }

        if(valorPis != undefined || valorPis > 0){
            if(retidos.pis){
                somaTributosFederais += valorPis
            }
        }

         if(valorCofins != undefined || valorCofins){
            if(retidos.cofins){
                somaTributosFederais += valorCofins
            }
        }

        //CSLL
        if (retidos.csll) {
            somaTributosFederais += converterNumero($valorCSLL.val());
        }

        // IRRF
        somaTributosFederais += converterNumero($valorIRRF.val());
        
        // Contribuição previdenciária (CP)
        somaTributosFederais += converterNumero($valorCP.val());

        valorLiquido = valorLiquido - somaTributosFederais;
        
        $txtBaseCalc.val(
            formatarMoeda(
                valorLiquido
            )
        );
    }


    $txtAliquota.on('input', function(){
        calculos();
    });

    $txtDeducaoBaseCalculo.on('input', function(){
        calculos();
    }); 

    $txtDescontoInCondicionado.on('input', function(){
        calculos();
    });
    
    function resetarTributacaoFederal() {
        $baseCalcFederal.closest('label').hide();
        $aliqPIS.closest('label').hide();
        $aliqCOFINS.closest('label').hide();

        $tipoRetFederal.closest('label').hide();

        $valorPIS.closest('div').hide();
        $valorCOFINS.closest('div').hide();
        $valorCSLL.closest('div').hide();
        $valorIRRF.closest('div').hide();
        $valorCP.closest('div').hide();

        $tipoRetFederal.prop('selectedIndex', 0);
    }

    function configurarCSTCredito() {
        $divValorPIS.show();
        $divValorCOFINS.show();
        configurarValoresCalculados();
       
        mostrarCampo($baseCalcFederal);
        habilitarCampo($baseCalcFederal);

        mostrarCampo($aliqPIS);
        desabilitarCampo($aliqPIS);
        $aliqPIS.val('0,00');

        mostrarCampo($aliqCOFINS);
        desabilitarCampo($aliqCOFINS);
        $aliqCOFINS.val('0,00');

        mostrarCampo($valorPIS);
        desabilitarCampo($valorPIS);

        mostrarCampo($valorCOFINS);
        desabilitarCampo($valorCOFINS);

        $divValorCSLL.show();
        mostrarCampo($valorCSLL);
        habilitarCampo($valorCSLL);
                
        $divValorIRRF.show()
        mostrarCampo($valorIRRF);
        habilitarCampo($valorIRRF);

        $divValorCP.show();
        mostrarCampo($valorCP);
        habilitarCampo($valorCP);
    }
});
