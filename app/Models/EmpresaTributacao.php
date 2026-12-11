<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmpresaTributacao extends Model
{
    use HasFactory;

    protected $table = 'empresa_tributacoes';

    protected $fillable = [
        'empresa_id',
        'cst_ibs_cbs_id',
        'classificacao_tributaria_id',
        'c_trib_nac',
        'c_trib_mun',
        'empresa_nbs_id',
        'indicador_operacao_id',
        'vigencia_inicio',
        'vigencia_fim',
        'ativo',
    ];

    protected $casts = [
        'vigencia_inicio' => 'date',
        'vigencia_fim' => 'date',
        'ativo' => 'boolean',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function cstIbsCbs(): BelongsTo
    {
        return $this->belongsTo(CstIbsCbs::class, 'cst_ibs_cbs_id');
    }

    public function classificacaoTributaria(): BelongsTo
    {
        return $this->belongsTo(ClassificacaoTributaria::class, 'classificacao_tributaria_id');
    }

    public function indicadorOperacao(): BelongsTo
    {
        return $this->belongsTo(IndOpIbsCbs::class, 'indicador_operacao_id');
    }

    public function empresaNbs(): BelongsTo
    {
        return $this->belongsTo(EmpresaNbs::class, 'empresa_nbs_id');
    }
}
