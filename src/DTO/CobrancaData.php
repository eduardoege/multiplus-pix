<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\DTO;

/**
 * Dados para criação de uma cobrança PIX (SetVendaQrCode).
 */
final readonly class CobrancaData
{
    /**
     * @param  int  $valorCentavos  Valor em centavos (ex.: 1090 = R$ 10,90). Deve ser positivo.
     * @param  string|null  $mensagemPix  Mensagem no PIX (apenas Efí Bank, conforme documentação).
     * @param  string|null  $caixaId  Sobrescreve o caixaid configurado (opcional).
     * @param  string|null  $integrador  Sobrescreve o PSP/integrador configurado (opcional).
     * @param  bool  $gerarLinkPagamento  Se true, tenta compor o link de checkout na resposta.
     */
    public function __construct(
        public int $valorCentavos,
        public ?string $mensagemPix = null,
        public ?string $caixaId = null,
        public ?string $integrador = null,
        public bool $gerarLinkPagamento = false,
    ) {}

    public static function de(int $valorCentavos): self
    {
        return new self($valorCentavos);
    }
}
