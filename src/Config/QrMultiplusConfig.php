<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Config;

use FKRS\MultiplusPix\Exceptions\ConfiguracaoInvalidaException;
use FKRS\MultiplusPix\Support\Documento;
use SensitiveParameter;

/**
 * Configuração imutável da modalidade QRMultiplus. Cada instância é
 * independente (isolamento multi-tenant). O token nunca é exposto em
 * var_dump/print_r (ver __debugInfo).
 */
final readonly class QrMultiplusConfig
{
    public function __construct(
        #[SensitiveParameter] public string $token,
        public string $cnpjEstabelecimento,
        public string $caixaId,
        public string $integrador = 'PIX',
        public ?string $lojaId = null,
        public ?string $nomeCaixa = null,
        public ?string $latitude = null,
        public ?string $longitude = null,
        public ?string $parceiroLink = null,
        public string $linkBaseUrl = 'https://portal.relatoriotef.com.br',
    ) {
        if (trim($token) === '') {
            throw new ConfiguracaoInvalidaException('Token Multiplus PIX (QRMultiplus) não configurado.');
        }

        if (trim($cnpjEstabelecimento) === '') {
            throw new ConfiguracaoInvalidaException('CNPJ do estabelecimento (QRMultiplus) não configurado.');
        }
    }

    /**
     * Constrói a configuração a partir do array de config('multiplus-pix').
     *
     * @param  array<string,mixed>  $config
     */
    public static function fromArray(array $config): self
    {
        $qr = (array) ($config['qrmultiplus'] ?? []);
        $link = (array) ($config['link'] ?? []);

        $cnpj = (string) ($config['cnpj'] ?? '');
        $lojaId = isset($qr['loja_id']) && $qr['loja_id'] !== ''
            ? (string) $qr['loja_id']
            : null;

        return new self(
            token: (string) ($config['token'] ?? ''),
            cnpjEstabelecimento: $cnpj,
            caixaId: (string) ($qr['caixa_id'] ?? ''),
            integrador: (string) ($config['integrador'] ?? 'PIX'),
            lojaId: $lojaId,
            nomeCaixa: isset($qr['nome_caixa']) ? (string) $qr['nome_caixa'] : null,
            latitude: isset($qr['latitude']) ? (string) $qr['latitude'] : null,
            longitude: isset($qr['longitude']) ? (string) $qr['longitude'] : null,
            parceiroLink: isset($link['parceiro']) && $link['parceiro'] !== ''
                ? (string) $link['parceiro']
                : null,
            linkBaseUrl: (string) ($link['base_url'] ?? 'https://portal.relatoriotef.com.br'),
        );
    }

    /**
     * lojaid efetivo: configurado ou derivado (últimos 6 dígitos do CNPJ).
     */
    public function lojaIdEfetivo(): string
    {
        return $this->lojaId ?? Documento::ultimosCaracteres(
            Documento::apenasAlfanumerico($this->cnpjEstabelecimento),
            6
        );
    }

    /**
     * @return array<string,mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'token' => '***REDACTED***',
            'cnpjEstabelecimento' => $this->cnpjEstabelecimento,
            'caixaId' => $this->caixaId,
            'integrador' => $this->integrador,
            'lojaId' => $this->lojaId,
            'nomeCaixa' => $this->nomeCaixa,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'parceiroLink' => $this->parceiroLink,
            'linkBaseUrl' => $this->linkBaseUrl,
        ];
    }
}
