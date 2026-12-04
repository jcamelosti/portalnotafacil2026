<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaturaStatusHistorico extends Model
{
    protected $table = 'fatura_status_historicos';

    protected $fillable = [
        'fatura_id',
        'status_anterior_id',
        'status_novo_id',
        'user_id',
        'observacao',
    ];

    public function fatura()
    {
        return $this->belongsTo(Fatura::class);
    }

    public function statusAnterior()
    {
        return $this->belongsTo(FaturaStatus::class, 'status_anterior_id');
    }

    public function statusNovo()
    {
        return $this->belongsTo(FaturaStatus::class, 'status_novo_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
