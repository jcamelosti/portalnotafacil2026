<?php

namespace App\Mail;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AcessoCertificadoLiberadoMail extends Mailable
{
    use Queueable, SerializesModels;

    public Empresa $empresa;
    public User $usuario;

    public function __construct(Empresa $empresa, User $usuario)
    {
        $this->empresa = $empresa;
        $this->usuario = $usuario;
    }

    public function build()
    {
        return $this->subject('Novo acesso à empresa ' . $this->empresa->razao_social)
            ->markdown('emails.acesso-certificado-liberado');
    }
}
