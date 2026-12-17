<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAcessosCertificadoTable extends Migration
{
    public function up()
    {
        Schema::create('acessos_certificado', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('cnpj', 14)->unique();
            $table->timestamp('ultimo_acesso_em')->nullable();
            $table->timestamps();
        });

        Schema::table('empresas', function (Blueprint $table) {
            $table->boolean('cadastro_pendente')->default(false);
        });
    }

    public function down()
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn('cadastro_pendente');
        });

        Schema::dropIfExists('acessos_certificado');
    }
}
