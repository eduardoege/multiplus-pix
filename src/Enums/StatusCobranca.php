<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Enums;

/**
 * Status normalizado de uma cobrança PIX.
 *
 * O status ORIGINAL retornado pela API é sempre preservado separadamente
 * (ver RespostaCobranca::$statusOriginal / $statusCode). Este enum é apenas
 * uma interpretação semântica conservadora.
 *
 * REGRA DE SEGURANÇA: um status desconhecido NUNCA é tratado como pago.
 */
enum StatusCobranca: string
{
    case PENDENTE = 'pendente';
    case PAGO = 'pago';
    case REMOVIDO = 'removido';
    case ESTORNADO = 'estornado';
    case EXPIRADO = 'expirado';
    case REJEITADO = 'rejeitado';
    case DESCONHECIDO = 'desconhecido';

    /**
     * Mapeia o status textual e/ou o StatusCode retornados pela API Multiplus
     * para o status normalizado.
     *
     * Valores observados na documentação:
     *  - Status: APROVADO, PENDENTE, CANCELADA, DESFEITA, NEGADA
     *  - StatusCode: 00 = Aprovada, 77 = Pendente, 78 = Cancelada, 86 = Desfeita
     *
     * O texto de Status tem prioridade; o StatusCode é usado como fallback.
     */
    public static function fromApi(?string $status, ?string $statusCode = null): self
    {
        $texto = $status !== null ? strtoupper(trim($status)) : '';

        $porTexto = match ($texto) {
            'APROVADO', 'APROVADA' => self::PAGO,
            'PENDENTE' => self::PENDENTE,
            'CANCELADA', 'CANCELADO', 'ESTORNADA', 'ESTORNADO' => self::ESTORNADO,
            'DESFEITA', 'DESFEITO', 'REMOVIDA', 'REMOVIDO' => self::REMOVIDO,
            'NEGADA', 'NEGADO', 'REJEITADA', 'REJEITADO' => self::REJEITADO,
            'EXPIRADA', 'EXPIRADO' => self::EXPIRADO,
            default => null,
        };

        if ($porTexto !== null) {
            return $porTexto;
        }

        $codigo = $statusCode !== null ? trim($statusCode) : '';

        return match ($codigo) {
            '00' => self::PAGO,
            '77' => self::PENDENTE,
            '78' => self::ESTORNADO,
            '86' => self::REMOVIDO,
            default => self::DESCONHECIDO,
        };
    }

    public function estaPaga(): bool
    {
        return $this === self::PAGO;
    }

    public function estaPendente(): bool
    {
        return $this === self::PENDENTE;
    }

    public function estaRemovida(): bool
    {
        return $this === self::REMOVIDO;
    }

    public function estaEstornada(): bool
    {
        return $this === self::ESTORNADO;
    }

    /**
     * Indica se o status é terminal (não deve mudar mais).
     * DESCONHECIDO nunca é terminal — exige nova consulta.
     */
    public function possuiStatusFinal(): bool
    {
        return match ($this) {
            self::PAGO, self::REMOVIDO, self::ESTORNADO, self::EXPIRADO, self::REJEITADO => true,
            self::PENDENTE, self::DESCONHECIDO => false,
        };
    }

    public function rotulo(): string
    {
        return match ($this) {
            self::PENDENTE => 'Pendente',
            self::PAGO => 'Pago',
            self::REMOVIDO => 'Removido',
            self::ESTORNADO => 'Estornado',
            self::EXPIRADO => 'Expirado',
            self::REJEITADO => 'Rejeitado',
            self::DESCONHECIDO => 'Desconhecido',
        };
    }
}
