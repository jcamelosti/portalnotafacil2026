<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Certificado extends Model
{
    use HasFactory;

    protected $table = 'certificados';
    protected $casts = [
        'data_validade' => 'date',
    ];
    
    protected $fillable = [
        'user_id',
        'empresa_id',
        'razao_social',
        'senha',
        'data_validade',
        'arquivo'
    ];

    public function getVencimentoValidoAttribute()
    {
       return (new \DateTime($this->data_validade)) >= new \DateTime();
    }

    /**
     * Senha do certificado A1 em texto puro, para abrir o .pfx.
     *
     * Ponto único de leitura da senha: hoje ela é gravada em base64; quando passar
     * a ser criptografada, só este método muda. Não ler a coluna `senha` direto.
     */
    public function senhaDecifrada(): string
    {
        return base64_decode($this->senha);
    }
}
