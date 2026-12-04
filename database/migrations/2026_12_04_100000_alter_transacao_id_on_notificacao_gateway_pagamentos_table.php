<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Amplia notificacao_gateway_pagamentos.transacao_id de varchar(30) para varchar(64).
 *
 * O transaction_nsu da InfinitePay é um UUID (36 chars) e estourava a coluna
 * (SQLSTATE 22001). SQL bruto porque o projeto não tem doctrine/dbal (->change()).
 * Mantém NOT NULL e a collation atual.
 */
class AlterTransacaoIdOnNotificacaoGatewayPagamentosTable extends Migration
{
    public function up()
    {
        DB::statement(
            'ALTER TABLE `notificacao_gateway_pagamentos`
             MODIFY `transacao_id` VARCHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL'
        );
    }

    public function down()
    {
        // Reduzir para 30 truncaria (ou falharia em strict mode) registros com UUID.
        $maior = (int) DB::table('notificacao_gateway_pagamentos')
            ->selectRaw('COALESCE(MAX(CHAR_LENGTH(transacao_id)), 0) AS maior')
            ->value('maior');

        if ($maior > 30) {
            throw new RuntimeException(
                "Rollback abortado: existem transacao_id com {$maior} caracteres (> 30)."
            );
        }

        DB::statement(
            'ALTER TABLE `notificacao_gateway_pagamentos`
             MODIFY `transacao_id` VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL'
        );
    }
}
