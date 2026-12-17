<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix;

use FKRS\MultiplusPix\Config\MultiplusPayConfig;
use FKRS\MultiplusPix\Config\QrMultiplusConfig;
use FKRS\MultiplusPix\Config\RetryConfig;
use FKRS\MultiplusPix\Contracts\PixProviderInterface;
use FKRS\MultiplusPix\Enums\Modalidade;
use FKRS\MultiplusPix\Http\MultiplusHttpClient;
use FKRS\MultiplusPix\Providers\MultiplusPayProvider;
use FKRS\MultiplusPix\Providers\QrMultiplusProvider;
use FKRS\MultiplusPix\Support\Sleeper;
use Illuminate\Http\Client\Factory;

/**
 * Ponto de entrada do pacote.
 *
 * Isolamento multi-tenant: cada chamada a driver()/multiplusPay()/qrMultiplus()
 * retorna uma instância NOVA e independente de provider, com sua própria
 * configuração imutável. Nenhum estado de autenticação é compartilhado ou
 * mantido globalmente, e a configuração dinâmica nunca altera a configuração
 * padrão do Laravel.
 */
final class MultiplusPixManager
{
    /**
     * @param  array<string,mixed>  $config  Conteúdo de config('multiplus-pix').
     */
    public function __construct(
        private readonly array $config = [],
        private readonly ?Factory $http = null,
        private readonly ?Sleeper $sleeper = null,
    ) {}

    /**
     * Resolve um provider a partir da configuração padrão do pacote.
     */
    public function driver(?string $modalidade = null): PixProviderInterface
    {
        $mod = Modalidade::resolver($modalidade ?? (string) ($this->config['provider'] ?? 'multiplus_pay'));

        return match ($mod) {
            Modalidade::QRMULTIPLUS => new QrMultiplusProvider(
                $this->httpClient(),
                QrMultiplusConfig::fromArray($this->config),
            ),
            Modalidade::MULTIPLUS_PAY => new MultiplusPayProvider(
                $this->httpClient(),
                MultiplusPayConfig::fromArray($this->config),
            ),
        };
    }

    /**
     * Cria um provider Multiplus Pay com configuração dinâmica (ex.: por tenant).
     */
    public function multiplusPay(
        string $token,
        string $cnpj,
        string $cnpjPay,
        string $pdv = '001',
        ?string $integrador = null,
        ?string $parceiroLink = null,
        ?string $baseUrl = null,
        ?RetryConfig $retry = null,
    ): MultiplusPayProvider {
        $config = new MultiplusPayConfig(
            token: $token,
            cnpjEstabelecimento: $cnpj,
            cnpjPay: $cnpjPay,
            pdv: $pdv,
            integrador: $integrador ?? (string) ($this->config['integrador'] ?? 'PIX'),
            parceiroLink: $parceiroLink ?? $this->parceiroPadrao(),
            linkBaseUrl: $this->linkBaseUrlPadrao(),
        );

        return new MultiplusPayProvider($this->httpClient($baseUrl, $retry), $config);
    }

    /**
     * Cria um provider QRMultiplus com configuração dinâmica (ex.: por tenant).
     */
    public function qrMultiplus(
        string $token,
        string $cnpj,
        string $caixaId,
        ?string $integrador = null,
        ?string $lojaId = null,
        ?string $nomeCaixa = null,
        ?string $parceiroLink = null,
        ?string $baseUrl = null,
        ?RetryConfig $retry = null,
    ): QrMultiplusProvider {
        $config = new QrMultiplusConfig(
            token: $token,
            cnpjEstabelecimento: $cnpj,
            caixaId: $caixaId,
            integrador: $integrador ?? (string) ($this->config['integrador'] ?? 'PIX'),
            lojaId: $lojaId,
            nomeCaixa: $nomeCaixa,
            parceiroLink: $parceiroLink ?? $this->parceiroPadrao(),
            linkBaseUrl: $this->linkBaseUrlPadrao(),
        );

        return new QrMultiplusProvider($this->httpClient($baseUrl, $retry), $config);
    }

    private function httpClient(?string $baseUrl = null, ?RetryConfig $retry = null): MultiplusHttpClient
    {
        return new MultiplusHttpClient(
            baseUrl: $baseUrl ?? (string) ($this->config['base_url'] ?? 'https://api.multipluscard.com.br/api/VendasQrCode'),
            timeout: (int) ($this->config['timeout'] ?? 20),
            connectTimeout: (int) ($this->config['connect_timeout'] ?? 10),
            retry: $retry ?? RetryConfig::fromArray($this->config),
            http: $this->http,
            sleeper: $this->sleeper,
        );
    }

    private function parceiroPadrao(): ?string
    {
        $link = (array) ($this->config['link'] ?? []);
        $parceiro = $link['parceiro'] ?? null;

        return $parceiro !== null && $parceiro !== '' ? (string) $parceiro : null;
    }

    private function linkBaseUrlPadrao(): string
    {
        $link = (array) ($this->config['link'] ?? []);

        return (string) ($link['base_url'] ?? 'https://portal.relatoriotef.com.br');
    }
}
