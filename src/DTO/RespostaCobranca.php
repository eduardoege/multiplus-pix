<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\DTO;

use DateTimeImmutable;
use DateTimeInterface;
use FKRS\MultiplusPix\Enums\ResultadoOperacao;
use FKRS\MultiplusPix\Enums\StatusCobranca;

/**
 * Representação normalizada de uma cobrança, usada como retorno de criação,
 * consulta, remoção e estorno. Todos os campos são opcionais, pois cada
 * endpoint retorna um subconjunto diferente.
 *
 * O status ORIGINAL ($statusOriginal / $statusCode) é sempre preservado ao
 * lado do status normalizado ($status). Campos financeiros não retornados
 * pela API permanecem null — jamais são preenchidos com valores fictícios.
 *
 * $resultado distingue o que foi SOLICITADO do que foi CONFIRMADO.
 * $recomendaReconsulta sinaliza que a situação final exige nova consulta
 * (ex.: remoção, por causa da condição de concorrência com o pagamento).
 *
 * FUSO HORÁRIO de $dataExpiracao: a API Multiplus NÃO documenta o fuso. O valor
 * é interpretado como o horário "de parede" retornado (sem conversão). As
 * comparações (estaExpirada/segundosParaExpiracao) usam uma data de referência
 * explícita e opcional — por padrão `now` no mesmo fuso em que a data foi
 * construída. A aplicação consumidora deve alinhar o fuso conforme seu ambiente.
 */
final readonly class RespostaCobranca
{
    /**
     * @param  array<string,mixed>  $respostaOriginal  Resposta bruta da API (sanitizada; não contém credenciais).
     */
    public function __construct(
        public StatusCobranca $status,
        public ?string $codigo = null,
        public ?string $controle = null,
        public ?int $valorCentavos = null,
        public ?string $pixCopiaECola = null,
        public ?string $statusOriginal = null,
        public ?string $statusCode = null,
        public ?string $nsu = null,
        public ?string $codigoAutorizacao = null,
        public ?string $pagamentoId = null,
        public ?string $endToEndId = null,
        public ?string $dataPagamento = null,
        public ?string $origemPsp = null,
        public ?string $caixaId = null,
        public ?DateTimeImmutable $dataExpiracao = null,
        public ?string $cnpjIntegrador = null,
        public ?string $linkPagamento = null,
        public ?ResultadoOperacao $resultado = null,
        public bool $recomendaReconsulta = false,
        public array $respostaOriginal = [],
    ) {}

    public function estaPaga(): bool
    {
        return $this->status->estaPaga();
    }

    public function estaPendente(): bool
    {
        return $this->status->estaPendente();
    }

    public function estaRemovida(): bool
    {
        return $this->status->estaRemovida();
    }

    public function estaEstornada(): bool
    {
        return $this->status->estaEstornada();
    }

    public function possuiStatusFinal(): bool
    {
        return $this->status->possuiStatusFinal();
    }

    public function possuiDataExpiracao(): bool
    {
        return $this->dataExpiracao !== null;
    }

    /**
     * Indica se o QR Code já passou da sua data de expiração TEMPORAL.
     *
     * Isto é distinto do status confirmado pela API: uma cobrança expirada
     * NÃO deve ser tratada automaticamente como cancelada/removida/não paga.
     * Sem data de expiração, não há como afirmar expiração: retorna false.
     */
    public function estaExpirada(?DateTimeInterface $referencia = null): bool
    {
        if ($this->dataExpiracao === null) {
            return false;
        }

        $referencia ??= new DateTimeImmutable('now', $this->dataExpiracao->getTimezone());

        return $referencia->getTimestamp() > $this->dataExpiracao->getTimestamp();
    }

    /**
     * Segundos até a expiração (negativo se já passou). Null se não houver data.
     */
    public function segundosParaExpiracao(?DateTimeInterface $referencia = null): ?int
    {
        if ($this->dataExpiracao === null) {
            return null;
        }

        $referencia ??= new DateTimeImmutable('now', $this->dataExpiracao->getTimezone());

        return $this->dataExpiracao->getTimestamp() - $referencia->getTimestamp();
    }

    /**
     * Retorna uma nova instância com o link de pagamento preenchido.
     */
    public function comLinkPagamento(string $link): self
    {
        return $this->copiarCom(['linkPagamento' => $link]);
    }

    /**
     * @param  array<string,mixed>  $alteracoes
     */
    private function copiarCom(array $alteracoes): self
    {
        return new self(
            status: $alteracoes['status'] ?? $this->status,
            codigo: $alteracoes['codigo'] ?? $this->codigo,
            controle: $alteracoes['controle'] ?? $this->controle,
            valorCentavos: $alteracoes['valorCentavos'] ?? $this->valorCentavos,
            pixCopiaECola: $alteracoes['pixCopiaECola'] ?? $this->pixCopiaECola,
            statusOriginal: $alteracoes['statusOriginal'] ?? $this->statusOriginal,
            statusCode: $alteracoes['statusCode'] ?? $this->statusCode,
            nsu: $alteracoes['nsu'] ?? $this->nsu,
            codigoAutorizacao: $alteracoes['codigoAutorizacao'] ?? $this->codigoAutorizacao,
            pagamentoId: $alteracoes['pagamentoId'] ?? $this->pagamentoId,
            endToEndId: $alteracoes['endToEndId'] ?? $this->endToEndId,
            dataPagamento: $alteracoes['dataPagamento'] ?? $this->dataPagamento,
            origemPsp: $alteracoes['origemPsp'] ?? $this->origemPsp,
            caixaId: $alteracoes['caixaId'] ?? $this->caixaId,
            dataExpiracao: $alteracoes['dataExpiracao'] ?? $this->dataExpiracao,
            cnpjIntegrador: $alteracoes['cnpjIntegrador'] ?? $this->cnpjIntegrador,
            linkPagamento: $alteracoes['linkPagamento'] ?? $this->linkPagamento,
            resultado: $alteracoes['resultado'] ?? $this->resultado,
            recomendaReconsulta: $alteracoes['recomendaReconsulta'] ?? $this->recomendaReconsulta,
            respostaOriginal: $alteracoes['respostaOriginal'] ?? $this->respostaOriginal,
        );
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status->value,
            'codigo' => $this->codigo,
            'controle' => $this->controle,
            'valor_centavos' => $this->valorCentavos,
            'pix_copia_e_cola' => $this->pixCopiaECola,
            'status_original' => $this->statusOriginal,
            'status_code' => $this->statusCode,
            'nsu' => $this->nsu,
            'codigo_autorizacao' => $this->codigoAutorizacao,
            'pagamento_id' => $this->pagamentoId,
            'end_to_end_id' => $this->endToEndId,
            'data_pagamento' => $this->dataPagamento,
            'origem_psp' => $this->origemPsp,
            'caixa_id' => $this->caixaId,
            'data_expiracao' => $this->dataExpiracao?->format('Y-m-d H:i:s'),
            'segundos_para_expiracao' => $this->segundosParaExpiracao(),
            'expirada' => $this->estaExpirada(),
            'cnpj_integrador' => $this->cnpjIntegrador,
            'link_pagamento' => $this->linkPagamento,
            'resultado' => $this->resultado?->value,
            'recomenda_reconsulta' => $this->recomendaReconsulta,
            'resposta_original' => $this->respostaOriginal,
        ];
    }
}
