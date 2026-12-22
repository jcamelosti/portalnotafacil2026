<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Endpoint de emissão por município (tabela sem migration; codigo_municipio é UNIQUE).
 * A existência do registro libera o município no cadastro de empresa (Municipio::municipiosComEndPoint);
 * as URLs são lidas na emissão SOAP (WebServicesManager / IssnetTrait).
 */
class EndPoint extends Model
{
    use HasFactory;

    protected $table = 'endpoints';

    // A tabela não tem created_at/updated_at
    public $timestamps = false;

    /** Provedores aceitos no cadastro (mesmos valores de empresas.sigla_provedor). */
    public const PROVEDORES = [
        'issnet' => 'ISSNet',
        'fiorilli' => 'Fiorilli',
        'nacional' => 'Nacional',
        'outros' => 'Outros (FocusNFe)',
    ];

    /** Provedores que emitem via webservice SOAP próprio e, por isso, exigem as URLs. */
    public const PROVEDORES_WEBSERVICE = ['issnet', 'fiorilli'];

    /** Valor gravado nas colunas de URL (NOT NULL) quando o provedor não usa webservice. */
    public const URL_NAO_UTILIZADA = 'https://localhost';

    protected $fillable = [
        'codigo_municipio',
        'url_endpoint',
        'url_endpoint2',
        'status',
        'provedor',
    ];

    public function municipio()
    {
        return $this->belongsTo(Municipio::class, 'codigo_municipio', 'codigo');
    }

    public function empresas()
    {
        return $this->hasMany(Empresa::class, 'cidade_id', 'codigo_municipio');
    }

    public function usaWebservice(): bool
    {
        return in_array($this->provedor, self::PROVEDORES_WEBSERVICE, true);
    }

    public static function urlUtilizada(?string $url): bool
    {
        return $url !== null && $url !== '' && $url !== self::URL_NAO_UTILIZADA;
    }
}
