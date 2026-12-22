@component('mail::message')
# Novo acesso à empresa {{ $empresa->razao_social }}

{{ $usuario->name }} ({{ $usuario->email }}) entrou com o certificado digital do CNPJ {{ $empresa->cpf_cnpj_fmt }} e passou a ter acesso a esta empresa.

A empresa continua na sua conta, e as suas outras empresas não foram compartilhadas.

@component('mail::button', ['url' => route('empresas.list-solicitar-acesso-empresa')])
Gerenciar acessos
@endcomponent

Se você não reconhece este acesso, bloqueie-o na tela acima.
@endcomponent
