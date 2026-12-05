<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FaturaItem extends Model
{
    use HasFactory;

    protected $table = 'fatura_itens';
    protected $fillable = [
        'plano_id',
        'variacao_plano_id',
        'fatura_id',
        'valor',
        'qtd'
    ];

    public function plano(){
        // withTrashed: faturas antigas continuam exibindo plano/variação excluídos
        return $this->belongsTo(Plano::class)->withTrashed();
    }
    
    public function variacaoPlano(){
        return $this->belongsTo(PlanoVariacao::class)->withTrashed();
    }
    
    public function fatura(){
        return $this->belongsTo(Fatura::class);
    }
}
