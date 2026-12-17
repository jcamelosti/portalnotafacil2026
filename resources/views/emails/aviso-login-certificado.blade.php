@component('mail::message')
# {{ $vinculo ? 'Certificado digital vinculado' : 'Novo login com certificado digital' }}

Olá, {{ $usuario->name }}.

@if ($vinculo)
O certificado digital do CNPJ {{ $cnpj }} foi vinculado à sua conta. Quem tiver este certificado poderá entrar nela sem a sua senha.
@else
Sua conta foi acessada com o certificado digital do CNPJ {{ $cnpj }} a partir de um endereço ainda não utilizado.
@endif

- Data: {{ $quando }}
- IP: {{ $ip }}

@component('mail::button', ['url' => route('meu-cadastro.edit')])
Gerenciar certificados vinculados
@endcomponent

Se você não reconhece esta ação, remova o vínculo na tela acima e fale com o suporte.
@endcomponent
