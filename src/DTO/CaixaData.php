<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\DTO;

/**
 * Dados para cadastro de caixa (SetCaixaQrCode).
 *
 * Em Multiplus Pay, nomecaixa e caixaid são SEMPRE derivados automaticamente
 * do CNPJ do estabelecimento e do PDV (conforme documentação), e os valores
 * informados aqui são ignorados. Em QRMultiplus, usam-se os valores informados
 * ou os configurados na modalidade.
 */
final readonly class CaixaData
{
    public function __construct(
        public ?string $nomeCaixa = null,
        public ?string $caixaId = null,
        public ?string $integrador = null,
    ) {}
}
