<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Chave de criptografia da senha do certificado A1
    |--------------------------------------------------------------------------
    |
    | Usada por App\Models\Certificado para cifrar/decifrar certificados.senha
    | (AES-256-CBC). É separada da APP_KEY de propósito: trocar a APP_KEY não
    | pode inutilizar as senhas salvas.
    |
    | .env: CERTIFICADO_SENHA_CHAVE=base64:...
    | Gerar com: php artisan key:generate --show  (só exibe; não altera a APP_KEY)
    |
    | Perder ou trocar esta chave torna ilegíveis as senhas já criptografadas.
    | Manter backup fora do servidor e fora do backup do banco.
    |
    */

    'senha_chave' => env('CERTIFICADO_SENHA_CHAVE'),

];
