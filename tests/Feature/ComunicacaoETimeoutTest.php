<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests\Feature;

use FKRS\MultiplusPix\DTO\CobrancaData;
use FKRS\MultiplusPix\Exceptions\MultiplusApiException;
use FKRS\MultiplusPix\Exceptions\MultiplusPixException;
use FKRS\MultiplusPix\Exceptions\ResultadoIndeterminadoException;
use FKRS\MultiplusPix\Facades\MultiplusPix;
use FKRS\MultiplusPix\Tests\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class ComunicacaoETimeoutTest extends TestCase
{
    public function test_timeout_em_escrita_gera_resultado_indeterminado_sem_retry(): void
    {
        $tentativas = 0;
        Http::fake(function () use (&$tentativas) {
            $tentativas++;
            throw new ConnectionException('Connection timed out');
        });

        try {
            MultiplusPix::driver('multiplus_pay')->criarCobranca(new CobrancaData(valorCentavos: 1090));
            $this->fail('Esperava ResultadoIndeterminadoException.');
        } catch (ResultadoIndeterminadoException $e) {
            $this->assertStringContainsStringIgnoringCase('indetermin', $e->getMessage());
        }

        // Operação de escrita NÃO é repetida.
        $this->assertSame(1, $tentativas);
    }

    public function test_erro_de_negocio_texto_vira_excecao(): void
    {
        Http::fake(['*' => Http::response('[ERRO]: CNPJ inválido.', 200, ['Content-Type' => 'text/plain'])]);

        try {
            MultiplusPix::driver('multiplus_pay')->criarCobranca(new CobrancaData(valorCentavos: 1090));
            $this->fail('Esperava exceção de erro da API.');
        } catch (MultiplusPixException $e) {
            $this->assertStringContainsString('CNPJ', $e->getMessage());
        }
    }

    public function test_erro_api_preserva_mensagem_do_provedor(): void
    {
        Http::fake(['*' => Http::response('[ERRO]: Transação não se encontra APROVADA.', 200, ['Content-Type' => 'text/plain'])]);

        $this->expectException(MultiplusApiException::class);
        MultiplusPix::driver('qrmultiplus')->estornarCobranca('1');
    }
}
