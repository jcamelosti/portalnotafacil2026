<?php
namespace App\Traits;

use App\Models\CreditoUser;
use App\Models\PlanoVariacao;
use Illuminate\Support\Facades\Auth;

trait TipoCobrancaTrait
{
    public function checaSaldoEmissaoPorNota(){
        $empresaSessao = request()->session()->get('empresa_selecionada');
        $credito = CreditoUser::where('user_id', Auth::user()->id)->first();
        // Variação de menor vigência (normalmente a mensal) como valor mínimo de emissão
        $valorPlano = PlanoVariacao::where('plano_id', $empresaSessao->plano_id)
            ->orderBy('fator_vigencia')
            ->orderBy('id')
            ->first();

        if(getenv("TIPO_COBRANCA_POR_NOTA") == 1){
            //se o crédito que tenho é menor que o valor minímo da emissao - negar
            if($credito->credito <= $valorPlano->valor){
                return false;
            }
        }
        return true;
    }
}