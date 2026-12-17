<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Config;

use FKRS\MultiplusPix\Exceptions\ConfiguracaoInvalidaException;
use SensitiveParameter;

/**
 * Configuração imutável da modalidade Multiplus Pay. Cada instância é
 * independente (isolamento multi-tenant). O token nunca é exposto em
 * var_dump/print_r (ver __debugInfo).
 */
final readonly class MultiplusPayConfig
{
    public function __construct(
        #[SensitiveParameter] public string $token,
        public string $cnpjEstabelecimento,
        public string $cnpjPay,
        public string $pdv = '001',
        public string $integrador = 'PIX',
        public ?string $parceiroLink = null,
        public string $linkBaseUrl = 'https://portal.relatoriotef.com.br',
    ) {
        if (trim($token) === '') {
            throw new ConfiguracaoInvalidaException('Token Multiplus PIX (Multiplus Pay) não configurado.');
        }

        if (trim($cnpjEstabelecimento) === '') {
            throw new ConfiguracaoInvalidaException('CNPJ do estabelecimento (Multiplus Pay) não configurado.');
        }

        if (trim($cnpjPay) === '') {
            throw new ConfiguracaoInvalidaException(
                'CNPJ da Multiplus Pay não configurado (MULTIPLUS_PIX_CNPJ_PAY). '
                .'Esse valor deve ser confirmado junto à Multiplus Card.'
            );
        }

        if (trim($pdv) === '') {
            throw new ConfiguracaoInvalidaException('Número do PDV (Multiplus Pay) não configurado.');
        }
    }

    /**
     * Constrói a configuração a partir do array de config('multiplus-pix').
     *
     * @param  array<string,mixed>  $config
     */
    public static function fromArray(array $config): self
    {
        $pay = (array) ($config['multiplus_pay'] ?? []);
        $link = (array) ($config['link'] ?? []);

        return new self(
            token: (string) ($config['token'] ?? ''),
            cnpjEstabelecimento: (string) ($config['cnpj'] ?? ''),
            cnpjPay: (string) ($pay['cnpj_pay'] ?? ''),
            pdv: (string) ($pay['pdv'] ?? '001'),
            integrador: (string) ($config['integrador'] ?? 'PIX'),
            parceiroLink: isset($link['parceiro']) && $link['parceiro'] !== ''
                ? (string) $link['parceiro']
                : null,
            linkBaseUrl: (string) ($link['base_url'] ?? 'https://portal.relatoriotef.com.br'),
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
            'cnpjPay' => $this->cnpjPay,
            'pdv' => $this->pdv,
            'integrador' => $this->integrador,
            'parceiroLink' => $this->parceiroLink,
            'linkBaseUrl' => $this->linkBaseUrl,
        ];
    }
}
