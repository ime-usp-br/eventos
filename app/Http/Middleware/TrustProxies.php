<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * Endereços de proxy reverso confiáveis.
     *
     * A lista vem de TRUSTED_PROXIES (IP ou CIDR, separados por vírgula).
     * Sem configuração, nenhum proxy é confiável e os cabeçalhos encaminhados
     * são ignorados, impedindo a falsificação de origem.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies = [];

    /**
     * Cabeçalhos aceitos somente quando a requisição parte de um proxy listado.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO;

    /**
     * Converte TRUSTED_PROXIES em uma lista estrita de endereços confiáveis.
     *
     * Curingas amplos ({@see '*'}) são descartados para impedir confiança
     * irrestrita acidental em qualquer origem.
     *
     * @return array<int, string>
     */
    public static function configuredProxies(): array
    {
        return array_values(array_filter(
            array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))),
            static function (string $proxy): bool {
                return $proxy !== ''
                    && $proxy !== '*'
                    && $proxy !== '**'
                    && strtolower($proxy) !== 'all';
            }
        ));
    }

    /**
     * @return array<int, string>|string|null
     */
    protected function proxies()
    {
        return static::$alwaysTrustProxies ?: static::configuredProxies();
    }
}
