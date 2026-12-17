<?php

namespace App\Services\CertificadoDigital;

use App\Mail\AcessoCertificadoLiberadoMail;
use App\Mail\AvisoLoginCertificadoMail;
use App\Models\AcessoCertificado;
use App\Models\AcessoCertificadoLog;
use App\Models\Empresa;
use App\Models\EmpresaCompartilhada;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * O certificado prova a posse de UM CNPJ, mas a sessão é do usuário inteiro. Por isso só há
 * login direto quando o usuário aderiu (vínculo) e não alcança nenhuma outra empresa.
 */
class AcessoCertificadoService
{
    /**
     * Decide quem entra com o CNPJ do certificado.
     *
     * @return array{user: ?User, erro: ?string, bloqueado: bool} Sem user e sem erro: pedir identificação.
     */
    public function resolver(string $cnpj): array
    {
        $empresas = Empresa::withTrashed()->where('cpf_cnpj', $cnpj)->get();
        $empresa = $empresas->first();

        if ($empresas->count() > 1 || ($empresa && $empresa->trashed())) {
            return $this->resultado(null, 'Não foi possível identificar a empresa deste certificado. Fale com o suporte.');
        }

        $acesso = AcessoCertificado::with('user')->where('cnpj', $cnpj)->first();

        if (!$acesso) {
            return $this->resultado();
        }

        if ($this->ehAdmin($acesso->user)) {
            return $this->resultado(null, 'Contas administrativas devem entrar com e-mail e senha.');
        }

        if ($empresa && !$this->podeAcessar($acesso->user, $empresa)) {
            return $this->resultado(null, 'O acesso a esta empresa foi bloqueado pelo usuário responsável.', true);
        }

        // Reavaliado a cada login: o usuário pode ter ganhado outras empresas depois do vínculo.
        return $this->alcancaOutrasEmpresas($acesso->user, $cnpj)
            ? $this->resultado()
            : $this->resultado($acesso->user);
    }

    /** Cria um usuário para o CNPJ. Se a empresa já existe, libera só ela por compartilhamento. */
    public function criarUsuario(string $cnpj, string $nome, string $email): User
    {
        return DB::transaction(function () use ($cnpj, $nome, $email) {
            $user = User::create([
                'name' => $nome,
                'email' => $email,
                'password' => Hash::make(Str::random(40)), // o usuário define a sua em "Esqueceu sua senha?"
            ]);

            $this->vincular($user, $cnpj);

            return $user;
        });
    }

    /**
     * Garante o acesso do usuário à empresa do certificado, se ela existir, e grava o vínculo
     * que permite o login direto. Quem alcança outras empresas continua entrando só por senha.
     *
     * @throws ValidationException Quando o responsável ainda não liberou (ou bloqueou) este usuário.
     */
    public function vincular(User $user, string $cnpj): void
    {
        DB::transaction(function () use ($user, $cnpj) {
            $empresa = Empresa::with('responsavel')->where('cpf_cnpj', $cnpj)->first();

            if ($empresa && !$this->podeAcessar($user, $empresa)) {
                $this->compartilhar($user, $empresa);
            }

            if ($this->alcancaOutrasEmpresas($user, $cnpj)) {
                return;
            }

            // Só substitui um vínculo de outro usuário se ele já não permite login direto.
            $acesso = AcessoCertificado::with('user')->where('cnpj', $cnpj)->lockForUpdate()->first()
                ?? new AcessoCertificado(['cnpj' => $cnpj]);

            if ($acesso->exists && !$acesso->user->is($user) && !$this->alcancaOutrasEmpresas($acesso->user, $cnpj)) {
                throw ValidationException::withMessages(['certificado' => 'Este certificado já está vinculado a outro usuário.']);
            }

            $acesso->fill(['user_id' => $user->id, 'ultimo_acesso_em' => null])->save();
            AcessoCertificadoLog::registrar(AcessoCertificadoLog::VINCULO, $cnpj, $user);

            // Conta recém-criada já recebe o e-mail de verificação.
            if (!$user->wasRecentlyCreated) {
                $aviso = new AvisoLoginCertificadoMail($user, $cnpj, request()->ip(), true);
                DB::afterCommit(function () use ($user, $aviso) {
                    Mail::to($user->email)->queue($aviso);
                });
            }
        });
    }

    /** Usuário bloqueado pelo dono não remove o próprio vínculo: recriá-lo contornaria o bloqueio. */
    public function podeRevogar(AcessoCertificado $acesso): bool
    {
        $empresa = Empresa::where('cpf_cnpj', $acesso->cnpj)->first();

        return !$empresa || $this->podeAcessar($acesso->user, $empresa);
    }

    public function revogar(AcessoCertificado $acesso, User $autor): void
    {
        DB::transaction(function () use ($acesso, $autor) {
            AcessoCertificadoLog::registrar(AcessoCertificadoLog::REVOGACAO, $acesso->cnpj, $acesso->user, ['removido_por' => $autor->id]);
            $acesso->delete();
        });
    }

    public function ehAdmin(User $user): bool
    {
        return (string) $user->is_admin === '1';
    }

    /** Empresas próprias e compartilhadas, exceto a do certificado. */
    public function alcancaOutrasEmpresas(User $user, string $cnpj): bool
    {
        return Empresa::acessivelPor($user->id)->where('empresas.cpf_cnpj', '<>', $cnpj)->exists();
    }

    public function podeAcessar(User $user, Empresa $empresa): bool
    {
        return Empresa::acessivelPor($user->id)->whereKey($empresa->id)->exists();
    }

    private function compartilhar(User $user, Empresa $empresa): void
    {
        // Solicitação existente e não autorizada: pendente ou bloqueada. A decisão é do responsável.
        $solicitacaoExiste = EmpresaCompartilhada::where('empresa_id', $empresa->id)
            ->where('solicitante_user_id', $user->id)
            ->exists();

        if ($solicitacaoExiste) {
            throw ValidationException::withMessages([
                'certificado' => 'O responsável por esta empresa ainda não liberou, ou bloqueou, o seu acesso.',
            ]);
        }

        EmpresaCompartilhada::create([
            'empresa_id' => $empresa->id,
            'solicitante_user_id' => $user->id,
            'proprietario_user_id' => $empresa->user_id,
            'autorizado' => 'S',
        ]);

        DB::afterCommit(function () use ($empresa, $user) {
            Mail::to($empresa->responsavel->email)->queue(new AcessoCertificadoLiberadoMail($empresa, $user));
        });
    }

    private function resultado(?User $user = null, ?string $erro = null, bool $bloqueado = false): array
    {
        return ['user' => $user, 'erro' => $erro, 'bloqueado' => $bloqueado];
    }
}
