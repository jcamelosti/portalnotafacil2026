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

    /**
     * Ativas e com vigência cobrindo a data (vigência em branco = sem limite naquele extremo).
     */
    public function scopeVigentesEm($query, $data = null)
    {
        $data = ($data ? \Illuminate\Support\Carbon::parse($data) : now())->toDateString();

        return $query->where('ativo', true)
            ->where(fn ($q) => $q->whereNull('vigencia_inicio')->orWhere('vigencia_inicio', '<=', $data))
            ->where(fn ($q) => $q->whereNull('vigencia_fim')->orWhere('vigencia_fim', '>=', $data));
    }

    public function vigenteEm($data = null): bool
    {
        $data = ($data ? \Illuminate\Support\Carbon::parse($data) : now())->startOfDay();

        return $this->ativo
            && (!$this->vigencia_inicio || $this->vigencia_inicio->lte($data))
            && (!$this->vigencia_fim || $this->vigencia_fim->gte($data));
    }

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
