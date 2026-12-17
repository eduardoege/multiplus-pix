<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Providers;

use FKRS\MultiplusPix\Config\MultiplusPayConfig;
use FKRS\MultiplusPix\Enums\Modalidade;
use FKRS\MultiplusPix\Http\MultiplusHttpClient;
use FKRS\MultiplusPix\Support\Documento;
use FKRS\MultiplusPix\Support\IdentificadorGenerator;

/**
 * Modalidade Multiplus Pay.
 *
 * - Header `cnpj` recebe o CNPJ da Multiplus Pay.
 * - Header `cnpjec` recebe o CNPJ do estabelecimento (enviado em TODAS as
 *   requisições).
 * - Identificadores (lojaid/caixaid/nomecaixa) são derivados automaticamente.
 * - NÃO suporta estorno de pagamentos aprovados (apenas remoção de cobranças
 *   pendentes).
 */
final class MultiplusPayProvider extends AbstractPixProvider
{
    public function __construct(
        MultiplusHttpClient $http,
        private readonly MultiplusPayConfig $config,
    ) {
        parent::__construct($http);
    }

    public function modalidade(): Modalidade
    {
        return Modalidade::MULTIPLUS_PAY;
    }

    public function suportaEstorno(): bool
    {
        // Multiplus Pay não possui funcionalidade de cancelamento/estorno.
        return false;
    }

    public function suportaLinkPagamento(): bool
    {
        // Contrato de link para Multiplus Pay não documentado (ver homologação).
        return false;
    }

    protected function token(): string
    {
        return $this->config->token;
    }

    protected function cnpjEstabelecimento(): string
    {
        return $this->config->cnpjEstabelecimento;
    }

    protected function integrador(): string
    {
        return $this->config->integrador;
    }

    protected function parceiroLink(): ?string
    {
        return $this->config->parceiroLink;
    }

    protected function linkBaseUrl(): string
    {
        return $this->config->linkBaseUrl;
    }

    protected function cnpjHeaders(): array
    {
        // Multiplus Pay: `cnpj` = CNPJ da Multiplus Pay; `cnpjec` = estabelecimento.
        return [
            'cnpj' => Documento::apenasAlfanumerico($this->config->cnpjPay),
            'cnpjec' => $this->cnpjEstabelecimentoSanitizado(),
        ];
    }

    protected function lojaId(): string
    {
        return IdentificadorGenerator::lojaId($this->cnpjEstabelecimentoSanitizado());
    }

    protected function caixaId(): string
    {
        return IdentificadorGenerator::caixaId(
            $this->config->pdv,
            $this->cnpjEstabelecimentoSanitizado(),
        );
    }

    protected function nomeCaixa(): string
    {
        return IdentificadorGenerator::nomeCaixa(
            $this->config->pdv,
            $this->cnpjEstabelecimentoSanitizado(),
        );
    }

    protected function identificadoresFixos(): bool
    {
        return true;
    }
}
