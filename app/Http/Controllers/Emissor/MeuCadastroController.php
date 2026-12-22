<?php

namespace App\Http\Controllers\Emissor;

use App\Http\Controllers\Controller;
use App\Models\AcessoCertificado;
use App\Models\User;
use App\Services\CertificadoDigital\AcessoCertificadoService;
use Illuminate\Http\Request;

class MeuCadastroController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();

        return view('meu-cadastro.editar', [
            'user' => $user,
            'precisaAtualizar' => $user->precisaAtualizarWhatsapp(),
            'validadeDias' => User::WHATSAPP_VALIDADE_DIAS,
            'certificadosVinculados' => filled(config('services.certificado_login.url'))
                ? AcessoCertificado::where('user_id', $user->id)->orderBy('cnpj')->get()
                : collect(),
        ]);
    }

    /** Remove o vínculo de um certificado com a própria conta. */
    public function removerCertificado(Request $request, AcessoCertificadoService $acessos, $acesso)
    {
        $acesso = AcessoCertificado::where('user_id', $request->user()->id)->findOrFail($acesso);

        if (!$acessos->podeRevogar($acesso)) {
            return redirect()->route('meu-cadastro.edit')
                ->with('danger', 'O responsável pela empresa bloqueou este acesso. Fale com o suporte para remover o vínculo.');
        }

        $acessos->revogar($acesso, $request->user());

        return redirect()->route('meu-cadastro.edit')
            ->with('success', 'Vínculo removido. Este certificado não entra mais na sua conta.');
    }

    public function update(Request $request)
    {
        // Normaliza para DDD + número (11 dígitos), aceitando entrada com máscara ou com DDI 55.
        $digitos = preg_replace('/\D/', '', (string) $request->input('whatsapp'));
        if (strlen($digitos) === 13 && strpos($digitos, '55') === 0) {
            $digitos = substr($digitos, 2);
        }
        $request->merge(['whatsapp_digitos' => $digitos]);

        $request->validate([
            'whatsapp_digitos' => ['required', 'regex:/^[1-9]{2}9\d{8}$/'],
        ], [
            'whatsapp_digitos.required' => 'Informe o número de WhatsApp.',
            'whatsapp_digitos.regex' => 'Informe um celular válido com DDD, ex.: (62) 99999-8888.',
        ]);

        $user = $request->user();
        $user->forceFill([
            'whatsapp' => '55' . $digitos,
            'whatsapp_atualizado_em' => now(),
        ])->save();

        // Empresa adicionada pelo login com certificado: volta para completar o cadastro.
        $empresaPendente = filled(config('services.certificado_login.url'))
            ? $user->empresas()->where('cadastro_pendente', true)->first()
            : null;

        if ($empresaPendente) {
            return redirect()
                ->route('empresas.edit', $empresaPendente->id)
                ->with('success', 'WhatsApp atualizado. Agora complete o cadastro da empresa.');
        }

        // Se ainda não possui empresa, o middleware de onboarding o levará ao cadastro por CNPJ.
        return redirect()
            ->route('dashboard')
            ->with('success', 'Número de WhatsApp atualizado com sucesso.');
    }
}
