<?php

namespace App\Mail;

use App\Models\User;
use App\Utilitarios\Utilitarios;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Avisa o titular da conta sobre vínculo de certificado ou login a partir de um IP novo. */
class AvisoLoginCertificadoMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $usuario;
    public string $cnpj;
    public string $ip;
    public string $quando;
    public bool $vinculo;

    public function __construct(User $usuario, string $cnpj, ?string $ip, bool $vinculo)
    {
        $this->usuario = $usuario;
        $this->cnpj = Utilitarios::formatar('cnpj', $cnpj);
        $this->ip = (string) $ip;
        $this->quando = now()->format('d/m/Y H:i');
        $this->vinculo = $vinculo;
    }

    public function build()
    {
        return $this->subject($this->vinculo ? 'Certificado digital vinculado à sua conta' : 'Novo login com certificado digital')
            ->markdown('emails.aviso-login-certificado');
    }
}
