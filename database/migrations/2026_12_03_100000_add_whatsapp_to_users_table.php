<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddWhatsappToUsersTable extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'whatsapp')) {
                // Somente dígitos, com DDI 55 (ex.: 5562999998888)
                $table->string('whatsapp', 20)->nullable()->after('email');
            }

            if (!Schema::hasColumn('users', 'whatsapp_atualizado_em')) {
                $table->timestamp('whatsapp_atualizado_em')->nullable()->after('whatsapp');
            }
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'whatsapp_atualizado_em')) {
                $table->dropColumn('whatsapp_atualizado_em');
            }

            if (Schema::hasColumn('users', 'whatsapp')) {
                $table->dropColumn('whatsapp');
            }
        });
    }
}
