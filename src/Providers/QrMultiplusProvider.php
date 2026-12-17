<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Providers;

use FKRS\MultiplusPix\Config\QrMultiplusConfig;
use FKRS\MultiplusPix\Enums\Modalidade;
use FKRS\MultiplusPix\Http\MultiplusHttpClient;

/**
 * Modalidade QRMultiplus (padrão).
 *
 * - Header `cnpj` recebe o CNPJ do estabelecimento.
 * - NÃO envia o header `cnpjec`.
 * - Suporta estorno (SetEstornaVendaQrCode), ressalvadas eventuais restrições
 *   do PSP contratado.
 */
final class QrMultiplusProvider extends AbstractPixProvider
{
    public function __construct(
        MultiplusHttpClient $http,
        private readonly QrMultiplusConfig $config,
    ) {
        parent::__construct($http);
    }

    public function modalidade(): Modalidade
    {
        return Modalidade::QRMULTIPLUS;
    }

    public function suportaEstorno(): bool
    {
        // Suportado pela modalidade. O PSP contratado pode impor restrições
        // próprias, sinalizadas pela API em tempo de execução.
        return true;
    }

    public function suportaLinkPagamento(): bool
    {
        // Checkout hospedado documentado para a modalidade padrão.
        return true;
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
        // QRMultiplus: apenas `cnpj` (estabelecimento). Sem `cnpjec`.
        return ['cnpj' => $this->cnpjEstabelecimentoSanitizado()];
    }

    protected function lojaId(): string
    {
        return $this->config->lojaIdEfetivo();
    }

    protected function caixaId(): string
    {
        return $this->config->caixaId;
    }

    protected function nomeCaixa(): string
    {
        return $this->config->nomeCaixa ?? 'CaixaPrincipal';
    }

    protected function identificadoresFixos(): bool
    {
        return false;
    }
}
