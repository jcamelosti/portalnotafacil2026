<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Onboarding obrigatório da área do cliente:
 *  1. WhatsApp do usuário informado e confirmado nos últimos 90 dias;
 *  2. Usuário com ao menos uma empresa própria ou compartilhada (autorizada).
 * Administradores não passam por essas exigências.
 */
class EnsureOnboardingCliente
{
    /** Rotas liberadas durante a atualização do WhatsApp. */
    private const ROTAS_WHATSAPP = [
        'meu-cadastro.edit',
        'meu-cadastro.update',
    ];

    /** Rotas liberadas enquanto o usuário não cadastra a primeira empresa. */
    private const ROTAS_EMPRESA = [
        'meu-cadastro.edit',
        'meu-cadastro.update',
        'empresas.adicionar',
        'empresas.create',
        'empresas.store',
    ];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user || (string) $user->is_admin === '1') {
            return $next($request);
        }

        if ($user->precisaAtualizarWhatsapp()) {
            if ($request->routeIs(...self::ROTAS_WHATSAPP)) {
                return $next($request);
            }

            return $this->bloquear(
                $request,
                'meu-cadastro.edit',
                empty($user->whatsapp)
                    ? 'Informe seu número de WhatsApp para continuar.'
                    : 'Confirme se seu número de WhatsApp continua o mesmo para continuar.'
            );
        }

        if (!$request->routeIs(...self::ROTAS_EMPRESA) && $user->semEmpresaVinculada()) {
            return $this->bloquear(
                $request,
                'empresas.adicionar',
                'Para começar, cadastre sua empresa informando o CNPJ.'
            );
        }

        return $next($request);
    }

    private function bloquear(Request $request, string $rota, string $mensagem)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $mensagem,
                'redirect' => route($rota),
            ], 409);
        }

        return redirect()->route($rota)->with('info', $mensagem);
    }
}
