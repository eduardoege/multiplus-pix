<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Config;

use FKRS\MultiplusPix\Exceptions\ConfiguracaoInvalidaException;

/**
 * Política de retry centralizada, compartilhada pelos dois providers.
 *
 * - `tentativas`: número MÁXIMO de tentativas no total (inclui a inicial).
 * - `intervaloMs`: espera entre tentativas, em milissegundos.
 */
final readonly class RetryConfig
{
    public function __construct(
        public int $tentativas = 3,
        public int $intervaloMs = 500,
    ) {
        if ($tentativas < 1) {
            throw new ConfiguracaoInvalidaException(
                "multiplus-pix.retry.attempts deve ser >= 1 (recebido: {$tentativas})."
            );
        }

        if ($intervaloMs < 0) {
            throw new ConfiguracaoInvalidaException(
                "multiplus-pix.retry.delay_ms deve ser >= 0 (recebido: {$intervaloMs})."
            );
        }
    }

    /**
     * @param  array<string,mixed>  $config  Conteúdo de config('multiplus-pix').
     */
    public static function fromArray(array $config): self
    {
        $retry = (array) ($config['retry'] ?? []);

        return new self(
            tentativas: (int) ($retry['attempts'] ?? 3),
            intervaloMs: (int) ($retry['delay_ms'] ?? 500),
        );
    }

    public function possuiRetry(): bool
    {
        return $this->tentativas > 1;
    }
}
