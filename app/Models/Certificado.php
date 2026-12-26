<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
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
        'arquivo'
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
