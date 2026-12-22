<?php

namespace App\Http\Controllers;

use App\Models\CreditoUser;
use App\Models\Fatura;
use App\Models\HistoricoCredito;
use App\Models\License;
use App\Models\NotificacaoGatewayPagamento;
use App\Utilitarios\Utilitarios;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class InfinitePayWebHookController extends Controller
{
    private $faturaModel;
    private $creditoModel;
    private $historicoCreditoModel;
    private $notGwPagModel;

    public function __construct(
        Fatura $faturaModel,
        CreditoUser $creditoModel,
        HistoricoCredito $historicoCreditoModel,
        NotificacaoGatewayPagamento $notGwPagModel
    ) {
        $this->faturaModel =  $faturaModel;
        $this->creditoModel = $creditoModel;
        $this->historicoCreditoModel = $historicoCreditoModel;
        $this->notGwPagModel = $notGwPagModel;
    }
    
    public function webHookResponse(Request $request){
        $dados = $request->all();
        $num_doc = $dados['order_nsu'] ?? null;
        $transaction_id = $dados['transaction_nsu'] ?? null;

        if(is_null($num_doc) || is_null($transaction_id)){
            Log::info($dados);
            return [];
        }
        
        // A coluna notificacao_gateway_pagamentos.transacao_id é varchar(30) e o
        // transaction_nsu da InfinitePay é um UUID (36 chars). Usa-se o order_nsu
        // (num_doc da fatura) como chave da notificação; o UUID completo fica
        // preservado em conteudo_notificacao e em faturas.transacao_id (text).
        $notificacao = $this->notGwPagModel->create([
            'metodo_origem' => 'InfinitePayWebHookController::index',
            'transacao_id' => mb_substr((string) $num_doc, 0, 30),
            'conteudo_notificacao' => json_encode($dados, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);

        $fatura = $this->faturaModel->with(['empresa'])
            ->where('fatura_status_id', 1)
            ->where('num_doc', $num_doc)
            ->first();

        if (!is_null($fatura)) {
            $faturaQtdItens = $fatura->items()->count();

            if ($faturaQtdItens == 1) {
                $l = License::where('empresa_id', $fatura->empresa_id)
                    //->whereDate('validate', '>=', DB::raw('CURDATE()'))
                    ->orderBy('id', 'DESC')
                    ->first();

                if (is_null($l)) {
                    Log::warning('InfinitePay webhook: licença não encontrada', [
                        'fatura_id' => $fatura->id,
                        'empresa_id' => $fatura->empresa_id,
                    ]);
                    return [];
                }

                $variacaoPlano = $fatura->items()->first()->variacaoPlano()->first();

                $estaVencido = Carbon::parse($l->validate)->isPast();
                
                if ($estaVencido) {
                    $dataRenovacao = Carbon::now()->format('Y-m-d');
                    $dataVencimento = Carbon::createFromFormat('Y-m-d', $dataRenovacao)
                        ->addDay($variacaoPlano->fator_vigencia)//->subDay(1)
                        ->format('Y-m-d');
                } else {
                    $dataRenovacao = $l->validate;
                    $dataVencimento = Carbon::createFromFormat('Y-m-d', $dataRenovacao)
                        ->addDay($variacaoPlano->fator_vigencia)//->subDay(1)
                        ->format('Y-m-d');
                }     

                $l->validate = $dataVencimento;
                $l->save();

                $fatura->fatura_status_id = 3; 
                $fatura->transacao_id = $transaction_id;
                $fatura->save();

                $notificacao->processado = 'S';
                $notificacao->save();
            }else{
                //inserir crédito somente
                $credito = $this->creditoModel
                    ->where('user_id', $fatura->user_id)
                    ->first();

                $credito->credito += $fatura->total;

                $this->historicoCreditoModel->create([
                    'user_id' => $credito->user_id,
                    'valor' => $fatura->total,
                    'operacao' => 'A' //ADIÇÃO DE CRÉDITO
                ]);

                $credito->save();

                $fatura->fatura_status_id = 3; //paga
                $fatura->transacao_id = $transaction_id;
                $fatura->save();
            }
            //Utilitarios::sendMessage('InfinitePay webhook: fatura paga');
        }else{
            Log::warning('InfinitePay webhook: fatura já foi paga/fatura não encontrada', [
                'num_doc' => $num_doc,
                'transaction_id' => $transaction_id,
            ]);
        }
    }
}
