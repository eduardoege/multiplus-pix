<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests\Feature;

use FKRS\MultiplusPix\Exceptions\UnsupportedOperationException;
use FKRS\MultiplusPix\Facades\MultiplusPix;
use FKRS\MultiplusPix\Tests\TestCase;
use Illuminate\Support\Facades\Http;

final class EstornoBloqueadoTest extends TestCase
{
    public function test_multiplus_pay_bloqueia_estorno_sem_enviar_http(): void
    {
        Http::fake();

        $provider = MultiplusPix::driver('multiplus_pay');

        try {
            $provider->estornarCobranca('1');
            $this->fail('Esperava UnsupportedOperationException.');
        } catch (UnsupportedOperationException $e) {
            $this->assertStringContainsStringIgnoringCase('estorno', $e->getMessage());
        }

        // Nenhuma requisição HTTP pode ter sido enviada.
        Http::assertNothingSent();
    }

    public function test_multiplus_pay_nao_usa_remocao_como_estorno(): void
    {
        // A remoção existe, mas é operação distinta de estorno. Garantimos que
        // estornarCobranca() não aciona o endpoint de remoção.
        Http::fake();

        $provider = MultiplusPix::driver('multiplus_pay');

        $this->expectException(UnsupportedOperationException::class);

        try {
            $provider->estornarCobranca('1');
        } finally {
            Http::assertNothingSent();
        }
    }
}
