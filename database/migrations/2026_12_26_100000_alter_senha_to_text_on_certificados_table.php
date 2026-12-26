<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Amplia certificados.senha de varchar(255) para TEXT.
 *
 * A senha do A1 vai passar a ser gravada criptografada (prefixo enc:v1: + payload
 * do Encrypter), que ocupa ~210 caracteres para uma senha curta e estoura 255 a
 * partir de ~30. SQL bruto porque o projeto não tem doctrine/dbal (->change()).
 * Mantém NOT NULL e a collation atual.
 */
class AlterSenhaToTextOnCertificadosTable extends Migration
{
    public function up()
    {
        DB::statement(
            'ALTER TABLE `certificados`
             MODIFY `senha` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL'
        );
    }

    public function down()
    {
        // Reduzir para 255 truncaria (ou falharia em strict mode) senhas já criptografadas.
        $maior = (int) DB::table('certificados')
            ->selectRaw('COALESCE(MAX(CHAR_LENGTH(senha)), 0) AS maior')
            ->value('maior');

        if ($maior > 255) {
            throw new RuntimeException(
                "Rollback abortado: existem senhas com {$maior} caracteres (> 255)."
            );
        }

        DB::statement(
            'ALTER TABLE `certificados`
             MODIFY `senha` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL'
        );
    }
}
