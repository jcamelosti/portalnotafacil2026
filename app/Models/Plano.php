<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plano extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'planos';
    protected $fillable = [
        'plano_nome',
        'plano_descricao',
        'plano_detalhes',
        'exibir_site',
        'emitir_nfse',
        'consulta_dfe',
    ];

    //Accessor - Na Visualização
    public function getPlanoDescricao2Attribute($value)
    {
        $data = explode(';', $value);
        return $data;
    }
    
    public function variacoes()
    {
        return $this->hasMany(PlanoVariacao::class);
    }

    public function empresas()
    {
        return $this->hasMany(Empresa::class, 'plano_id');
    }

    /**
     * Empresas vinculadas ao plano, incluindo as excluídas (soft delete):
     * uma empresa restaurada precisa continuar encontrando o seu plano.
     */
    public function totalEmpresasVinculadas(bool $incluirExcluidas = true): int
    {
        $query = Empresa::query();
        if ($incluirExcluidas) {
            $query->withTrashed();
        }

        return $query->where('plano_id', $this->id)->count();
    }

    public function list(){
        return ['' =>'Selecione o Plano'] + $this
            ->orderBy('id', 'desc')
            ->pluck('plano_nome', 'id')
            ->all();
    }
}
