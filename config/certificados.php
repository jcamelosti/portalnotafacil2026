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

    /*
    |--------------------------------------------------------------------------
    | Gravar o .pfx também em disco
    |--------------------------------------------------------------------------
    |
    | O .pfx é guardado cifrado em certificados.arquivo_conteudo (mesma chave
    | acima). Enquanto true, o upload continua gravando o arquivo em
    | storage/certificados, como rede de segurança durante a transição.
    | Com false, o upload só grava no banco e exige a chave válida.
    |
    | .env: CERTIFICADO_GRAVAR_ARQUIVO_DISCO=false
    |
    */

    'gravar_arquivo_disco' => env('CERTIFICADO_GRAVAR_ARQUIVO_DISCO', true),

];
