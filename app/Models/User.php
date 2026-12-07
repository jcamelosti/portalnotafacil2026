<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Jetstream\HasTeams;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use HasFactory;
    use HasProfilePhoto;
    use HasTeams;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'email', 'password', 'is_admin', 'profile_photo_path'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'whatsapp_atualizado_em' => 'datetime',
    ];

    /** Prazo (dias) para o usuário reconfirmar o WhatsApp. */
    public const WHATSAPP_VALIDADE_DIAS = 90;

    /** Prazo (horas desde o cadastro) para cadastrar empresa antes da exclusão automática. */
    public const PERIODO_TESTE_HORAS = 48;

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'profile_photo_url',
    ];

    public function cliente(){
        return $this->hasOne(Cliente::class, 'user_id', 'id');
    }

    public function list(){
        return ['' =>'Selecione o Usuário Responsável'] + $this
            ->orderBy('name', 'asc')
            ->pluck('name', 'id')
            ->all();
    }


    public function listEmpresasCountByUser()
    {
        return ['' => 'Selecione o Usuário Responsável'] + $this
            /*->leftJoin('empresas', 'empresas.user_id', '=', 'users.id')
            ->selectRaw('users.id, users.name, COUNT(empresas.id) as total_empresas')
            ->groupBy('users.id', 'users.name')
            ->orderBy('users.name', 'asc')*/
            ->leftJoin('empresas', 'empresas.user_id', '=', 'users.id')
            ->leftJoin('empresas_compartilhadas', function ($join) {
                $join->on('empresas_compartilhadas.solicitante_user_id', '=', 'users.id');
            })
            ->selectRaw("
                users.id,
                users.name,
                COUNT(DISTINCT COALESCE(empresas.id, empresas_compartilhadas.empresa_id)) as total_empresas
            ")
            ->groupBy('users.id', 'users.name')
            ->orderBy('users.name', 'asc')
            ->get()
            ->mapWithKeys(function ($user) {
                return [
                    $user->id => "{$user->name} ({$user->total_empresas})"
                ];
            })
            ->toArray();
    }

    public function empresas()
    {
        return $this->hasMany(Empresa::class);
    }

    public function creditosUser(){
        return $this->hasOne(CreditoUser::class);
    }

    public function empresasCompartilhadas(){
        return $this->hasMany(EmpresaCompartilhada::class, 'solicitante_user_id', 'id');
    }

    /**
     * WhatsApp ausente ou não confirmado nos últimos WHATSAPP_VALIDADE_DIAS dias.
     */
    public function precisaAtualizarWhatsapp(): bool
    {
        if (empty($this->whatsapp) || is_null($this->whatsapp_atualizado_em)) {
            return true;
        }

        return $this->whatsapp_atualizado_em->lte(now()->subDays(self::WHATSAPP_VALIDADE_DIAS));
    }

    /**
     * Usuário sem empresa própria e sem nenhum compartilhamento autorizado.
     */
    public function semEmpresaVinculada(): bool
    {
        if ($this->empresas()->exists()) {
            return false;
        }

        return !$this->empresasCompartilhadas()->where('autorizado', 'S')->exists();
    }

    /**
     * Usuários não-admin cadastrados há mais de $horas que não possuem nenhuma
     * empresa própria (inclusive soft-deleted) nem qualquer solicitação de
     * compartilhamento (autorizada, pendente ou bloqueada).
     * Usado pela rotina de exclusão de usuários sem empresa no período de teste.
     */
    public function scopeSemEmpresaAposPeriodoTeste($query, int $horas)
    {
        return $query
            ->where(function ($q) {
                $q->whereNull('users.is_admin')->orWhere('users.is_admin', '<>', '1');
            })
            ->whereNotNull('users.created_at')
            ->where('users.created_at', '<=', now()->subHours($horas))
            ->whereNotExists(function ($q) {
                $q->selectRaw('1')->from('empresas')->whereColumn('empresas.user_id', 'users.id');
            })
            ->whereNotExists(function ($q) {
                $q->selectRaw('1')->from('empresas_compartilhadas')
                    ->whereColumn('empresas_compartilhadas.solicitante_user_id', 'users.id');
            });
    }

    /**
     * Usuário cadastrado há menos de PERIODO_TESTE_HORAS: empresas cadastradas
     * por ele nesse período recebem licença de teste.
     */
    public function emPeriodoTeste(): bool
    {
        return !is_null($this->created_at)
            && $this->created_at->copy()->addHours(self::PERIODO_TESTE_HORAS)->isFuture();
    }

    /**
     * Data/hora em que o usuário será excluído por não ter empresa, ou null se
     * ele não está sujeito à exclusão (admin, tem empresa ou solicitou compartilhamento).
     * Mesma regra de scopeSemEmpresaAposPeriodoTeste.
     */
    public function prazoExclusaoPeriodoTeste(): ?\Illuminate\Support\Carbon
    {
        if ((string) $this->is_admin === '1' || is_null($this->created_at)) {
            return null;
        }

        $sujeito = static::query()
            ->whereKey($this->getKey())
            ->semEmpresaAposPeriodoTeste(0)
            ->exists();

        return $sujeito ? $this->created_at->copy()->addHours(self::PERIODO_TESTE_HORAS) : null;
    }

    /**
     * WhatsApp formatado para exibição: (62) 99999-8888.
     */
    public function getWhatsappFormatadoAttribute(): ?string
    {
        if (empty($this->whatsapp)) {
            return null;
        }

        $local = substr($this->whatsapp, 2); // remove DDI 55

        return sprintf('(%s) %s-%s', substr($local, 0, 2), substr($local, 2, 5), substr($local, 7));
    }
}
