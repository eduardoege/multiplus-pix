<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests\Support;

use FKRS\MultiplusPix\Support\Sleeper;

/**
 * Sleeper simulado: registra as esperas solicitadas sem dormir de fato.
 */
final class FakeSleeper implements Sleeper
{
    /** @var array<int,int> milissegundos de cada espera, em ordem */
    public array $esperas = [];

    public function sleepMs(int $milissegundos): void
    {
        $this->esperas[] = $milissegundos;
    }

    public function quantidade(): int
    {
        return count($this->esperas);
    }
}
