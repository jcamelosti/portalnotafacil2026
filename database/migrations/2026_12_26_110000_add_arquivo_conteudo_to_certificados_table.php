<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Conteúdo do .pfx no banco, cifrado ("enc:v1:" + payload do Encrypter, só ASCII).
 * NULL = ainda não importado: o sistema continua lendo o arquivo em disco.
 * Raw SQL porque o projeto não tem doctrine/dbal.
 */
class AddArquivoConteudoToCertificadosTable extends Migration
{
    public function up()
    {
        DB::statement(
            'ALTER TABLE certificados ADD arquivo_conteudo MEDIUMTEXT CHARACTER SET ascii COLLATE ascii_bin NULL AFTER arquivo'
        );
    }

    public function down()
    {
        // Sem os arquivos em disco, apagar a coluna perde os certificados
        $comConteudo = DB::table('certificados')->whereNotNull('arquivo_conteudo')->count();

        if ($comConteudo > 0) {
            throw new RuntimeException(
                "{$comConteudo} certificado(s) com conteúdo no banco. Rode antes "
                . 'php artisan certificados:importar-arquivos --reverter (devolve os arquivos ao disco e limpa a coluna).'
            );
        }

        DB::statement('ALTER TABLE certificados DROP COLUMN arquivo_conteudo');
    }
}
