<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Vínculo explícito entre um CNPJ (lido do e-CNPJ) e o usuário que entra com ele.
 */
class AcessoCertificado extends Model
{
    protected $table = 'acessos_certificado';

    protected $fillable = ['user_id', 'cnpj', 'ultimo_acesso_em'];

    protected $casts = ['ultimo_acesso_em' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
