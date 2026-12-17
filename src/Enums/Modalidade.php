<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Enums;

use FKRS\MultiplusPix\Exceptions\ConfiguracaoInvalidaException;

/**
 * Modalidades de integração suportadas pela Multiplus Card.
 */
enum Modalidade: string
{
    case QRMULTIPLUS = 'qrmultiplus';
    case MULTIPLUS_PAY = 'multiplus_pay';

    /**
     * Resolve a modalidade a partir de uma string de configuração,
     * aceitando alguns aliases comuns. Lança exceção de configuração
     * (não \ValueError) em caso de valor inválido.
     */
    public static function resolver(string $valor): self
    {
        $normalizado = strtolower(trim($valor));

        return match ($normalizado) {
            'qrmultiplus', 'qr_multiplus', 'qr-multiplus', 'qr' => self::QRMULTIPLUS,
            'multiplus_pay', 'multipluspay', 'multiplus-pay', 'pay' => self::MULTIPLUS_PAY,
            default => throw new ConfiguracaoInvalidaException(
                "Modalidade Multiplus PIX inválida: '{$valor}'. Use 'qrmultiplus' ou 'multiplus_pay'."
            ),
        };
    }

    public function rotulo(): string
    {
        return match ($this) {
            self::QRMULTIPLUS => 'QRMultiplus',
            self::MULTIPLUS_PAY => 'Multiplus Pay',
        };
    }
}
