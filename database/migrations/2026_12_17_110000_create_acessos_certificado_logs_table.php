<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAcessosCertificadoLogsTable extends Migration
{
    public function up()
    {
        Schema::create('acessos_certificado_logs', function (Blueprint $table) {
            $table->id();
            $table->string('cnpj', 14)->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('evento', 20);
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->text('detalhes')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('acessos_certificado_logs');
    }
}
