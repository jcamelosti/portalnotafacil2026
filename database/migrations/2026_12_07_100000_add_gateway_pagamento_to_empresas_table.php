<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddGatewayPagamentoToEmpresasTable extends Migration
{
    public function up()
    {
        Schema::table('empresas', function (Blueprint $table) {
            if (!Schema::hasColumn('empresas', 'gateway_pagamento')) {
                // Gateways exibidos na renovação de licença: infinitepay | mercadopago | ambos
                $table->string('gateway_pagamento', 20)->default('infinitepay');
            }
        });
    }

    public function down()
    {
        Schema::table('empresas', function (Blueprint $table) {
            if (Schema::hasColumn('empresas', 'gateway_pagamento')) {
                $table->dropColumn('gateway_pagamento');
            }
        });
    }
}
