<?php

namespace App\Listeners;

use App\Http\Controllers\Auth\CertificadoLoginController;
use App\Mail\AvisoLoginCertificadoMail;
use App\Models\AcessoCertificado;
use App\Models\AcessoCertificadoLog;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Mail;

/**
 * Audita o login no momento em que ele ocorre, inclusive depois do desafio de 2FA (feito pelo Fortify).
 * Logins por senha não têm certificado com user_id na sessão e são ignorados.
 */
class RegistrarLoginCertificado
{
    public function handle(Login $event): void
    {
        if (!request()->hasSession()) {
            return;
        }

        $certificado = request()->session()->get(CertificadoLoginController::SESSAO_CERTIFICADO);

        if (!is_array($certificado) || (int) ($certificado['user_id'] ?? 0) !== (int) $event->user->getAuthIdentifier()) {
            return;
        }

        $cnpj = $certificado['cnpj'];
        $ipConhecido = AcessoCertificadoLog::where('cnpj', $cnpj)
            ->where('user_id', $event->user->id)
            ->where('ip', request()->ip())
            ->exists();

        AcessoCertificado::where('cnpj', $cnpj)->update(['ultimo_acesso_em' => now()]);
        AcessoCertificadoLog::registrar(AcessoCertificadoLog::LOGIN, $cnpj, $event->user);

        if (!$ipConhecido) {
            Mail::to($event->user->email)->queue(new AvisoLoginCertificadoMail($event->user, $cnpj, request()->ip(), false));
        }
    }
}
