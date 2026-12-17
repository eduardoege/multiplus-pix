<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Support;

/**
 * Abstração de espera entre tentativas de retry. Permite substituir a espera
 * real por uma implementação simulada nos testes, evitando atrasos.
 */
interface Sleeper
{
    public function sleepMs(int $milissegundos): void;
}
