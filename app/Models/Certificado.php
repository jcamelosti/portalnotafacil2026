<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class Certificado extends Model
{
    use HasFactory;

    protected $table = 'certificados';
    protected $casts = [
        'data_validade' => 'date',
    ];
    
    protected $fillable = [
        'user_id',
        'empresa_id',
        'razao_social',
        'senha',
        'data_validade',
        'arquivo',
        'arquivo_conteudo'
    ];

    // O .pfx cifrado não deve aparecer em toArray()/JSON/logs
    protected $hidden = [
        'arquivo_conteudo',
    ];

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function getVencimentoValidoAttribute()
    {
       return (new \DateTime($this->data_validade)) >= new \DateTime();
    }

    /** Prefixo das senhas criptografadas. ':' não existe em base64, então não colide com o formato antigo. */
    public const PREFIXO_SENHA_CIFRADA = 'enc:v1:';

    protected const CIFRA_SENHA = 'AES-256-CBC';

    /**
     * Senha do certificado A1 em texto puro, para abrir o .pfx.
     *
     * Ponto único de leitura da senha. Aceita os dois formatos durante a transição:
     * - "enc:v1:<payload>": criptografada com CERTIFICADO_SENHA_CHAVE;
     * - qualquer outro valor: base64 (formato antigo), decodificado como sempre foi.
     * A chave só é exigida quando aparece um valor criptografado.
     * Não ler a coluna `senha` direto.
     */
    public function senhaDecifrada(): string
    {
        if (!$this->senhaEstaCifrada()) {
            return base64_decode($this->senha);
        }

        try {
            return static::encrypterSenha()->decryptString(
                substr($this->senha, strlen(self::PREFIXO_SENHA_CIFRADA))
            );
        } catch (DecryptException $e) {
            Log::error('Não foi possível decifrar a senha do certificado.', [
                'certificado_id' => $this->id,
                'empresa_id' => $this->empresa_id,
            ]);

            throw new RuntimeException(
                "A senha do certificado {$this->id} não pôde ser decifrada: "
                . 'CERTIFICADO_SENHA_CHAVE incorreta ou valor corrompido.',
                0,
                $e
            );
        }
    }

    public function senhaEstaCifrada(): bool
    {
        return is_string($this->senha)
            && strncmp($this->senha, self::PREFIXO_SENHA_CIFRADA, strlen(self::PREFIXO_SENHA_CIFRADA)) === 0;
    }

    /**
     * Senha em texto puro → valor criptografado (enc:v1:...). Lança exceção sem chave válida.
     */
    public static function cifrarSenha(string $senha): string
    {
        return self::PREFIXO_SENHA_CIFRADA . static::encrypterSenha()->encryptString($senha);
    }

    /**
     * Valor a gravar na coluna `senha`. Usar em toda gravação.
     *
     * Criptografa; se a chave estiver ausente ou inválida, grava em base64 (formato
     * antigo, que continua sendo lido) e registra alerta, para o cadastro do
     * certificado não parar por falta de configuração.
     */
    public static function valorParaGravarSenha(string $senha): string
    {
        try {
            return static::cifrarSenha($senha);
        } catch (RuntimeException $e) {
            Log::critical('Senha do certificado gravada em base64: chave de criptografia indisponível.', [
                'motivo' => $e->getMessage(),
            ]);

            return base64_encode($senha);
        }
    }

    /**
     * Confere, relendo do banco, se a senha gravada devolve a senha informada.
     *
     * Se não devolver (valor alterado no caminho até o banco), regrava em base64, que
     * sempre cabe na coluna e não depende da chave, em vez de deixar um certificado
     * que só falharia na próxima emissão. Não desfaz a gravação porque o .pfx novo
     * já foi salvo em disco: a senha precisa corresponder a ele.
     */
    public function garantirSenhaGravada(string $senha): void
    {
        if ($this->senhaGravadaConfere($senha)) {
            return;
        }

        Log::critical('Senha do certificado não conferiu após gravar; regravada em base64.', [
            'certificado_id' => $this->id,
            'empresa_id' => $this->empresa_id,
        ]);

        $this->forceFill(['senha' => base64_encode($senha)])->save();

        if (!$this->senhaGravadaConfere($senha)) {
            throw new RuntimeException("Não foi possível gravar a senha do certificado {$this->id}.");
        }
    }

    protected function senhaGravadaConfere(string $senha): bool
    {
        $gravado = $this->fresh();

        if (!$gravado) {
            return false;
        }

        try {
            return hash_equals($senha, $gravado->senhaDecifrada());
        } catch (RuntimeException $e) {
            return false;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Conteúdo do .pfx
    |--------------------------------------------------------------------------
    |
    | Guardado cifrado em `arquivo_conteudo` ("enc:v1:" + payload, mesma chave da
    | senha). NULL = ainda não importado: lê o arquivo em disco como antes.
    | A coluna `arquivo` continua guardando o nome (<cnpj>.pfx), usado como
    | nome de arquivo em integrações e no fallback.
    |
    */

    /**
     * Bytes do .pfx. Ponto único de leitura do certificado: não ler o arquivo direto.
     */
    public function conteudoPfx(): string
    {
        $valor = $this->valorArquivoConteudo();

        if ($valor !== null && $valor !== '') {
            return $this->decifrarConteudo($valor);
        }

        $caminho = $this->caminhoArquivoDisco();

        if ($caminho === null || !is_file($caminho)) {
            throw new RuntimeException(
                "O arquivo do certificado {$this->id} não foi encontrado no banco nem em disco."
            );
        }

        $conteudo = file_get_contents($caminho);

        if ($conteudo === false) {
            throw new RuntimeException("Não foi possível ler o arquivo do certificado {$this->id}.");
        }

        return $conteudo;
    }

    public function conteudoNoBanco(): bool
    {
        $valor = $this->valorArquivoConteudo();

        return $valor !== null && $valor !== '';
    }

    /** Evita repetir o mesmo alerta a cada uso dentro do mesmo processo. */
    protected static array $alertasPasta = [];

    /**
     * Pasta dos certificados em disco (.pfx legado e os .pem gerados pelo loadPfx).
     *
     * Lê CAMINHO_CERTIFICADO_LOCAL/PROD como os fluxos sempre fizeram, mas passa por
     * pastaSegura(): nunca devolve vazio, caminho relativo ou pasta dentro de public/.
     */
    public static function pastaCertificados(): string
    {
        return static::pastaSegura((string) (getenv('AMBIENTE_PRODUCAO') == 0
            ? getenv('CAMINHO_CERTIFICADO_LOCAL')
            : getenv('CAMINHO_CERTIFICADO_PROD')));
    }

    /**
     * Pasta onde é seguro gravar chave privada.
     *
     * Caminho vazio ou relativo era resolvido a partir do diretório atual, que nas
     * requisições web é public/: o <cnpj>_certKEY.pem (chave privada sem senha) ficava
     * baixável pela URL e chegou a entrar no git. Nesses casos, e para qualquer pasta
     * dentro de public/, usa storage/certificados e registra alerta.
     */
    public static function pastaSegura(?string $pasta): string
    {
        $pasta = trim((string) $pasta);
        $padrao = storage_path('certificados') . DIRECTORY_SEPARATOR;

        if ($pasta === '' || !static::caminhoAbsoluto($pasta)) {
            static::alertarPasta('warning', 'Pasta de certificados vazia ou relativa; usando storage/certificados.', $pasta);
            $pasta = $padrao;
        } elseif (static::dentroDePublic($pasta)) {
            static::alertarPasta('critical', 'Pasta de certificados dentro de public/ recusada; usando storage/certificados.', $pasta);
            $pasta = $padrao;
        }

        if (!in_array(substr($pasta, -1), ['/', '\\'], true)) {
            $pasta .= DIRECTORY_SEPARATOR;
        }

        if (!is_dir($pasta)) {
            @mkdir($pasta, 0700, true);
        }

        return $pasta;
    }

    protected static function caminhoAbsoluto(string $caminho): bool
    {
        return (bool) preg_match('#^([a-zA-Z]:)?[\\\\/]#', $caminho);
    }

    protected static function dentroDePublic(string $pasta): bool
    {
        $normalizar = function (string $caminho): string {
            $real = realpath($caminho);
            $caminho = str_replace('\\', '/', $real !== false ? $real : $caminho);

            return strtolower(rtrim($caminho, '/')) . '/';
        };

        return strncmp($normalizar($pasta), $normalizar(public_path()), strlen($normalizar(public_path()))) === 0;
    }

    protected static function alertarPasta(string $nivel, string $mensagem, string $pasta): void
    {
        $chave = $nivel . '|' . $pasta;

        if (!isset(static::$alertasPasta[$chave])) {
            static::$alertasPasta[$chave] = true;
            Log::{$nivel}($mensagem, ['pasta_configurada' => $pasta]);
        }
    }

    public function caminhoArquivoDisco(): ?string
    {
        $pasta = static::pastaCertificados();

        if (empty($this->arquivo)) {
            return null;
        }

        return $pasta . basename((string) $this->arquivo);
    }

    /**
     * Bytes do .pfx → valor cifrado (enc:v1:...). Lança exceção sem chave válida.
     */
    public static function cifrarConteudoPfx(string $conteudo): string
    {
        return self::PREFIXO_SENHA_CIFRADA . static::encrypterSenha()->encryptString($conteudo);
    }

    /**
     * Valor a gravar em `arquivo_conteudo` no upload.
     *
     * Sem chave válida: se o .pfx também vai para o disco, devolve null (fica no disco,
     * como antes) e registra alerta; se o disco está desligado, lança exceção, porque o
     * certificado não teria onde ficar.
     */
    public static function valorParaGravarConteudo(string $conteudo): ?string
    {
        try {
            return static::cifrarConteudoPfx($conteudo);
        } catch (RuntimeException $e) {
            if (!config('certificados.gravar_arquivo_disco')) {
                throw $e;
            }

            Log::critical('Certificado gravado só em disco: chave de criptografia indisponível.', [
                'motivo' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Confere, relendo do banco, se o conteúdo gravado devolve os bytes enviados.
     *
     * Se não devolver e o disco estiver ligado, limpa a coluna (o fallback lê o
     * arquivo recém-gravado). Com o disco desligado, lança exceção.
     */
    public function garantirConteudoGravado(string $conteudo): void
    {
        $gravado = $this->fresh();

        if (!$gravado || !$gravado->conteudoNoBanco()) {
            // Nada no banco: só é válido se o arquivo foi para o disco
            if (!config('certificados.gravar_arquivo_disco')) {
                throw new RuntimeException("O conteúdo do certificado {$this->id} não foi gravado no banco.");
            }

            return;
        }

        if ($this->conteudoGravadoConfere($gravado, $conteudo)) {
            return;
        }

        Log::critical('Conteúdo do certificado não conferiu após gravar.', [
            'certificado_id' => $this->id,
            'empresa_id' => $this->empresa_id,
        ]);

        if (!config('certificados.gravar_arquivo_disco')) {
            throw new RuntimeException("Não foi possível gravar o conteúdo do certificado {$this->id}.");
        }

        $this->forceFill(['arquivo_conteudo' => null])->save();
    }

    protected function conteudoGravadoConfere(self $gravado, string $conteudo): bool
    {
        try {
            return hash_equals(hash('sha256', $conteudo), hash('sha256', $gravado->conteudoPfx()));
        } catch (RuntimeException $e) {
            return false;
        }
    }

    protected function decifrarConteudo(string $valor): string
    {
        if (strncmp($valor, self::PREFIXO_SENHA_CIFRADA, strlen(self::PREFIXO_SENHA_CIFRADA)) !== 0) {
            throw new RuntimeException("O conteúdo do certificado {$this->id} está em formato desconhecido.");
        }

        try {
            return static::encrypterSenha()->decryptString(
                substr($valor, strlen(self::PREFIXO_SENHA_CIFRADA))
            );
        } catch (DecryptException $e) {
            Log::error('Não foi possível decifrar o conteúdo do certificado.', [
                'certificado_id' => $this->id,
                'empresa_id' => $this->empresa_id,
            ]);

            throw new RuntimeException(
                "O certificado {$this->id} não pôde ser decifrado: "
                . 'CERTIFICADO_SENHA_CHAVE incorreta ou valor corrompido.',
                0,
                $e
            );
        }
    }

    /**
     * Valor da coluna. Se a consulta não selecionou a coluna (select parcial),
     * busca no banco em vez de cair para o disco por engano.
     */
    protected function valorArquivoConteudo(): ?string
    {
        if (!array_key_exists('arquivo_conteudo', $this->attributes) && $this->exists && $this->getKey()) {
            try {
                $this->attributes['arquivo_conteudo'] = static::query()
                    ->whereKey($this->getKey())
                    ->value('arquivo_conteudo');
            } catch (QueryException $e) {
                // Coluna ainda não criada (código publicado antes da migration): segue pelo disco
                $this->attributes['arquivo_conteudo'] = null;
            }
        }

        return $this->attributes['arquivo_conteudo'] ?? null;
    }

    protected static function encrypterSenha(): Encrypter
    {
        $chave = (string) config('certificados.senha_chave');

        if ($chave === '') {
            throw new RuntimeException('CERTIFICADO_SENHA_CHAVE não está configurada no .env.');
        }

        // Separada da APP_KEY de propósito: trocar a APP_KEY não pode inutilizar as senhas
        if ($chave === (string) config('app.key')) {
            throw new RuntimeException('CERTIFICADO_SENHA_CHAVE não pode ser igual à APP_KEY.');
        }

        if (strncmp($chave, 'base64:', 7) === 0) {
            $chave = base64_decode(substr($chave, 7), true);
        }

        if ($chave === false || !Encrypter::supported($chave, self::CIFRA_SENHA)) {
            throw new RuntimeException(
                'CERTIFICADO_SENHA_CHAVE inválida: precisa ter 32 bytes. Gere com php artisan key:generate --show.'
            );
        }

        return new Encrypter($chave, self::CIFRA_SENHA);
    }
}
