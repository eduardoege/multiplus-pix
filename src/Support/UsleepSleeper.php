<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Support;

/**
 * Implementação padrão da espera, baseada em usleep().
 */
final class UsleepSleeper implements Sleeper
{
    public function sleepMs(int $milissegundos): void
    {
        if ($milissegundos > 0) {
            usleep($milissegundos * 1000);
        }
    }
}
