<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Auditoria do login com certificado: vínculos, logins, revogações e contestações.
 */
class AcessoCertificadoLog extends Model
{
    public const UPDATED_AT = null;

    public const LOGIN = 'login';
    public const VINCULO = 'vinculo';
    public const REVOGACAO = 'revogacao';
    public const CONTESTACAO = 'contestacao';

    public const EVENTOS = [
        self::LOGIN => 'Login',
        self::VINCULO => 'Vínculo criado',
        self::REVOGACAO => 'Vínculo removido',
        self::CONTESTACAO => 'Contestação de titularidade',
    ];

    protected $table = 'acessos_certificado_logs';

    protected $fillable = ['cnpj', 'user_id', 'evento', 'ip', 'user_agent', 'detalhes'];

    protected $casts = ['detalhes' => 'array'];

    public static function registrar(string $evento, string $cnpj, ?User $user, array $detalhes = []): self
    {
        return self::create([
            'cnpj' => $cnpj,
            'user_id' => optional($user)->id,
            'evento' => $evento,
            'ip' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 255, ''),
            'detalhes' => $detalhes ?: null,
        ]);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
