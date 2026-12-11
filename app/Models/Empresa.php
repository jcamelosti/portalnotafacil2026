<?php

namespace App\Models;

use App\Utilitarios\Utilitarios;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Empresa extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'empresas';
    protected $fillable = [
        'id_integracao',
        'user_id',
        'razao_social',
        'nome_fantasia',
        'email',
        'cpf_cnpj',
        'inscricao_municipal',
        'telefone1',
        'telefone2',
        'cep',
        'logradouro',
        'numero',
        'complemento',
        'bairro',
        'cidade_id',
        'permite_deducao',
        'permite_desc_incond',
        'permite_desc_cond',
        'empresa_cnae_id',
        'empresa_atividade_id',
        'item_lc_id',
        'num_ultima_nota',
        'data_consulta_nota', //Ultima Data de Consulta de Nota
        'plano_id',
        'dados_cadastrais',
        'regime_esp_tributacao',
        'porte_empresa',
        'natureza_juridica',
        'serie_nota',
        'nbs_id',
        'num_ultimo_dps',
        'serie_dps',
        'sigla_provedor',
        'ambiente_emissao',
        'regime_tributario',
        'op_simp_nac',
        'tp_regime_esp_trib_mun',
        'tp_reg_apuracao_sn',
        'regime',
        'focunfe_id',
        'focunfe_token_hmg',
        'focunfe_token_prd',
        'is_mei',
        'is_optante_simples_nac',
        'disparar_email_tomador',
        'gateway_pagamento'
    ];

    // Gateways exibidos na tela de pagamento da licença (licenciamento.payment_method)
    public const GATEWAY_PADRAO = 'infinitepay';

    public static function getGatewaysPagamento(){
        return [
            'infinitepay' => 'InfinitePay',
            'mercadopago' => 'Mercado Pago',
            'ambos' => 'Ambos',
        ];
    }

    public function exibeGateway(string $gateway): bool
    {
        $configurado = array_key_exists($this->gateway_pagamento, self::getGatewaysPagamento())
            ? $this->gateway_pagamento
            : self::GATEWAY_PADRAO;

        return $configurado === 'ambos' || $configurado === $gateway;
    }

    /*public function getCepAttribute($value)
    {
        return Utilitarios::formatar('cep', $value);
    }*/

    public function getCidadeIdAttribute(){
        $cidade_id = $this->attributes['cidade_id'] ?? null;
        
        /*if($this->attributes['ambiente_emissao'] === 'HOMOLOGACAO' && $this->attributes['sigla_provedor'] === 'issnet'){
            $cidade_id = '5002704'; // Se estive setado $this->attributes['ambiente_emissao'] === 'HOMOLOGACAO', em hmg só funciona com campo grande
        }*/

        return $cidade_id;
    }

    public function getCpfCnpjFmtAttribute(){
        $doc = null;
        
        if(isset($this->attributes['cpf_cnpj'])){
            $doc = $this->attributes['cpf_cnpj'];
            if(strlen($doc) == 11){
                $doc = Utilitarios::formatar('cpf', $doc);
            }else{
                $doc = Utilitarios::formatar('cnpj', $doc);
            }
        }
        
        return $doc;
    }

    public function setCpfCnpjAttribute($value)
    {
        if ($value != null) {
            $this->attributes['cpf_cnpj'] = preg_replace('/[^0-9]/', '', $value);
        }
    }

    public function responsavel()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function getTipoPessoa($cpf_cnpj)
    {
        return (strlen($cpf_cnpj) <= 12) ? 1 : 2;
    }

    public function atividadesEmpresa()
    {
        return $this->hasMany(EmpresaAtividade::class, 'empresa_id', 'id');
    }

    public function cnaes()
    {
        return $this->hasMany(EmpresaCnae::class, 'empresa_id', 'id');
    }

    /*public function naturezaOperacoes()
    {
        return $this->hasMany(EmpresaNaturezaOperacao::class, 'empresa_id', 'id');
    }*/

    public function tomadores()
    {
        return $this->hasMany(Tomador::class, 'empresa_id', 'id');
    }

    public function licenca()
    {
        return $this->hasOne(License::class, 'empresa_id', 'id');
    }

    public function cidade()
    {
        return $this->belongsTo(Municipio::class, 'cidade_id', 'codigo');
    }

    public function certificado(){
        return $this->hasOne(Certificado::class);
    }

    public function correlacoesTribMunTribNac()
    {
        return $this->hasMany(CorrelacaoTribMunTribNac::class, 'empresa_id', 'id');
    }

    public function empresaNbs()
    {
        return $this->hasMany(EmpresaNbs::class, 'empresa_id', 'id');
    }

    public function empresaTributacoes()
    {
        return $this->hasMany(EmpresaTributacao::class, 'empresa_id', 'id');
    }

    /**
     * Itens de parametrização para emissão que ainda faltam na empresa.
     * Lista vazia = empresa configurada.
     */
    public function pendenciasParametrizacao(): array
    {
        $pendencias = [];

        if (!$this->certificado()->exists()) {
            $pendencias[] = 'Certificado digital';
        }
        if (!$this->atividadesEmpresa()->exists()) {
            $pendencias[] = 'Atividades (tributação municipal)';
        }
        if (!$this->correlacoesTribMunTribNac()->exists()) {
            $pendencias[] = 'Correlação Cód. Trib. Municipal x Cód. Trib. Nacional';
        }
        if (!$this->empresaNbs()->exists()) {
            $pendencias[] = 'NBS';
        }
        // 0 é válido (empresa que nunca emitiu DPS); só falta se não foi informado.
        if ($this->num_ultimo_dps === null || $this->num_ultimo_dps === '') {
            $pendencias[] = 'Número do último DPS';
        }
        if (empty($this->serie_dps)) {
            $pendencias[] = 'Série do DPS';
        }

        return $pendencias;
    }

    /**
     * Empresas que o usuário pode acessar na área do cliente: as próprias e as
     * compartilhadas com ele com autorização ('S'). Mesma regra de empresasList.
     */
    public function scopeAcessivelPor($query, $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('empresas.user_id', $userId)
                ->orWhereExists(function ($sub) use ($userId) {
                    $sub->select(DB::raw(1))
                        ->from('empresas_compartilhadas')
                        ->whereColumn('empresas_compartilhadas.empresa_id', 'empresas.id')
                        ->where('empresas_compartilhadas.solicitante_user_id', $userId)
                        ->where('empresas_compartilhadas.autorizado', 'S');
                });
        });
    }

    public function empresasList($userId = null){
        return ['' =>'Selecione a Empresa'] + $this
            ->select(
                'id',
                DB::raw("concat(cpf_cnpj, ' - ', IFNULL(razao_social, '')) as field1")
            )
            ->where(function($query) use ($userId) {
                if(!is_null($userId)){
                    //$query->where('user_id', $userId);
                    $query->where('user_id', $userId)
                    ->orWhereExists(function($sub) use ($userId) {
                        $sub->select(DB::raw(1))
                            ->from('empresas_compartilhadas')
                            ->whereColumn('empresas_compartilhadas.empresa_id', 'empresas.id')
                            ->where('empresas_compartilhadas.solicitante_user_id', $userId)
                            ->where('empresas_compartilhadas.autorizado', 'S');
                    });
                }
            })
            ->orderBy('razao_social', 'asc')
            ->pluck('field1', 'id')
            ->all();
    }

    public function getValidateLicencaAttribute()
    {
        $resultado = null;
        $licenca = $this->licenca()
            ->whereDate('validate', '>=', DB::raw('CURDATE()'))
            ->orderBy('id', 'DESC')
            ->first();
        
        if(!is_null($licenca)){
            $resultado = $licenca->validate_pt_br;
        }

        return $resultado;
    }

    public function plano(){
        return $this->belongsTo(Plano::class, 'plano_id', 'id');
    }

    public static function getProvedorEmissao(){
        return [
            '' => 'Nenhum Provedor Selecionado',
            'issnet' => 'Nota Control - ISSNET',
            'fiorilli' => 'Fiorilli',
            'nacional' => 'Ambiente Dados Nacional',
            'outros' => 'Outros Provedores',
        ];
    }

    public static function getAmbienteEmissao(){
        return [
            '' => 'Nenhum Ambiente Selecionado',
            'HOMOLOGACAO' => 'Homologação(Testes)',
            'PRODUCAO' => 'Produção'
        ];
    }

    //Situação perante Simples Nacional:
    public static function getOpcaoSimplesNacional(){
        return [
            '1' => 'Não Optante',
			'2' => 'Optante - Microempreendedor Individual (MEI)',
			'3' => 'Optante - Microempresa ou Empresa de Pequeno Porte (ME/EPP)'
        ];
    }

    public static function getRegimeApuracaoSimplesNacional(){
        return [
            '1' => 'Regime de apuração dos tributos federais e municipal pelo SN',
			'2' => 'Regime de apuração dos tributos federais pelo SN e o ISSQN pela NFS-e conforme respectiva legislação municipal do tributo',
			'3' => 'Regime de apuração dos tributos federais e municipal pela NFS-e conforme respectivas legilações federal e municipal de cada tributo'
        ];
    }

    public static function getTiposRegimeEspecialTributacaoMunicipio(){
        return [
            '0' => 'Nenhum',
			'1' => 'Ato Cooperado (Cooperativa)',
			'2' => 'Estimativa',
			'3' => 'Microempresa Municipal',
			'4' => 'Notário ou Registrador', 
			'5' => 'Profissional Autônomo',
			'6' => 'Sociedade de Profissionais'
        ];
    }

    //para Campo taxRegime - Spedy
    public static function getRegimeTributario(){
        return [
            'simplesNacional' => 'Simples Nacional',
            'simplesNacionalExcessoSublimite' => 'Simples Nacional - excesso de sublimite de receita bruta',
            'regimeNormal' => 'Regime Normal (Lucro Presumido ou Lucro Real)',
            'simplesNacionalMEI' => 'Simples Nacional — MEI'
        ];
    }

    public function getRegimeEspecialTributacao(){
        return [
            1 => 'Microempresa Municipal',
            2 => 'Estimativa',
            3 => 'Sociedade de Profissionais',
            4 => 'Cooperativa',
            5 => 'Microempresário Individual (MEI)',
            6 => 'Microempresa ou Empresa de Pequeno Porte (ME EPP)',
        ];
    }

    //campo tax Regime
    public function getRegimes(){
        return [
            'simplesNacional' => 'Simples Nacional',
            'simplesNacionalExcessoSublimite' => 'Simples Nacional — Excesso de sublimite de receita bruta',
            'regimeNormal' => 'Regime Normal (Lucro Presumido ou Lucro Real)',
            'simplesNacionalMEI' => 'Simples Nacional — MEI'
        ];
    }

    public function getRegimeEspecialTributacaoAttribute(){
        $campo = $this->attributes['regime_esp_tributacao'];
        $valorRetorno = '';

        switch($campo){
            case 1: //Microempresa Municipal
                $valorRetorno = 'municipalMicroenterprise';
                break;
            case 2: //Estimativa
                $valorRetorno = 'estimate';
                break;
            case 3: //Sociedade de Profissionais
                $valorRetorno = 'societyOfProfessionals';
                break;
            case 4: //Cooperativa
                $valorRetorno = 'cooperative';
                break;
            case 5: //Microempresário Individual (MEI)
                $valorRetorno = 'individualMicroenterprise';
                break;
            case 6: //Microempresa ou Empresa de Pequeno Porte (ME EPP)
                $valorRetorno = 'microenterpriseAndSmallBusiness';
                break;
            case 7: //Sem Regime Especial
                $valorRetorno = 'noSpecialRegime';
                break;
            default:
                $valorRetorno = 'others';
                break;
        }

        return $valorRetorno;
    }

    public function getSimplesNacionalRegimeAttribute(){
        $valorRetorno = 'federalAndMunicipalBySimplesNacional';
        $campo = $this->attributes['tp_reg_apuracao_sn'];

        switch($campo){
            case 1: //Microempresa Municipal
                $valorRetorno = 'federalAndMunicipalBySimplesNacional';
                break;
            case 2: //Estimativa
                $valorRetorno = 'federalBySimplesAndIssqnByNfse';
                break;
            case 3: //Sociedade de Profissionais
                $valorRetorno = 'federalAndMunicipalByNfse';
                break;
            default:
                $valorRetorno = 'federalAndMunicipalBySimplesNacional';
                break;
        }

        return $valorRetorno;
    }
}


