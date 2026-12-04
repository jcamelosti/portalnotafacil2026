<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Auditoria das alterações manuais de status de fatura feitas pelo admin.
 *
 * - fatura_id: CASCADE, para não bloquear a exclusão de faturas (ExclusaoUsuarioService).
 * - user_id (autor): SET NULL, preservando o histórico se o admin for excluído.
 */
class CreateFaturaStatusHistoricosTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('fatura_status_historicos')) {
            return;
        }

        Schema::create('fatura_status_historicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fatura_id')->constrained('faturas')->onDelete('cascade');
            $table->foreignId('status_anterior_id')->nullable()->constrained('fatura_status');
            $table->foreignId('status_novo_id')->constrained('fatura_status');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('observacao', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('fatura_status_historicos');
    }
}
