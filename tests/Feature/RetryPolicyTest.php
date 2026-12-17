<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests\Feature;

use FKRS\MultiplusPix\Config\RetryConfig;
use FKRS\MultiplusPix\DTO\CobrancaData;
use FKRS\MultiplusPix\Enums\ResultadoOperacao;
use FKRS\MultiplusPix\Exceptions\AutenticacaoException;
use FKRS\MultiplusPix\Exceptions\ComunicacaoException;
use FKRS\MultiplusPix\Exceptions\MultiplusApiException;
use FKRS\MultiplusPix\Exceptions\ResultadoIndeterminadoException;
use FKRS\MultiplusPix\Exceptions\UnsupportedOperationException;
use FKRS\MultiplusPix\MultiplusPixManager;
use FKRS\MultiplusPix\Tests\Support\FakeSleeper;
use FKRS\MultiplusPix\Tests\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class RetryPolicyTest extends TestCase
{
    // 1.
    public function test_sucesso_na_primeira_tentativa(): void
    {
        $sleeper = new FakeSleeper;
        Http::fake(['*' => Http::response(['Codigo' => 1, 'Status' => 'APROVADO', 'StatusCode' => '00', 'Valor' => '1,00'])]);

        $this->managerComSleeper($sleeper)->driver('multiplus_pay')->consultarCobranca('1');

        $this->assertSame(0, $sleeper->quantidade());
        Http::assertSentCount(1);
    }

    // 2 / 11.
    public function test_transitorio_503_depois_sucesso_na_segunda(): void
    {
        $sleeper = new FakeSleeper;
        Http::fakeSequence()
            ->push('', 503)
            ->push(['Codigo' => 1, 'Status' => 'APROVADO', 'StatusCode' => '00']);

        $cobranca = $this->managerComSleeper($sleeper)->driver('multiplus_pay')->consultarCobranca('1');

        $this->assertTrue($cobranca->estaPaga());
        $this->assertSame([500], $sleeper->esperas);
        Http::assertSentCount(2);
    }

    // 3.
    public function test_duas_falhas_depois_sucesso_na_terceira(): void
    {
        $sleeper = new FakeSleeper;
        Http::fakeSequence()
            ->push('', 503)
            ->push('', 500)
            ->push(['Codigo' => 1, 'Status' => 'APROVADO', 'StatusCode' => '00']);

        $cobranca = $this->managerComSleeper($sleeper)->driver('multiplus_pay')->consultarCobranca('1');

        $this->assertTrue($cobranca->estaPaga());
        $this->assertSame([500, 500], $sleeper->esperas);
        Http::assertSentCount(3);
    }

    // 4 / 5 / 6 / 7.
    public function test_tres_falhas_lancam_excecao_sem_quarta_tentativa(): void
    {
        $sleeper = new FakeSleeper;
        Http::fakeSequence()->push('', 503)->push('', 503)->push('', 503);

        try {
            $this->managerComSleeper($sleeper)->driver('multiplus_pay')->consultarCobranca('1');
            $this->fail('Esperava ComunicacaoException.');
        } catch (ComunicacaoException $e) {
            $this->assertSame(3, $e->contexto?->tentativas);
        }

        // Sem quarta tentativa; sem espera após a última; intervalo padrão 500 ms.
        Http::assertSentCount(3);
        $this->assertSame([500, 500], $sleeper->esperas);
    }

    // 8.
    public function test_sem_retry_para_autenticacao(): void
    {
        $sleeper = new FakeSleeper;
        Http::fake(['*' => Http::response('[ERRO]: token inválido.', 200, ['Content-Type' => 'text/plain'])]);

        $this->expectException(AutenticacaoException::class);

        try {
            $this->managerComSleeper($sleeper)->driver('multiplus_pay')->consultarCobranca('1');
        } finally {
            Http::assertSentCount(1);
            $this->assertSame(0, $sleeper->quantidade());
        }
    }

    // 9.
    public function test_sem_retry_para_erro_de_negocio_definitivo(): void
    {
        $sleeper = new FakeSleeper;
        Http::fake(['*' => Http::response('[ERRO]: Caixa não encontrado.', 200, ['Content-Type' => 'text/plain'])]);

        try {
            $this->managerComSleeper($sleeper)->driver('multiplus_pay')->consultarCobranca('1');
            $this->fail('Esperava MultiplusApiException.');
        } catch (MultiplusApiException $e) {
            $this->assertStringContainsString('Caixa', $e->getMessage());
        }

        Http::assertSentCount(1);
        $this->assertSame(0, $sleeper->quantidade());
    }

    // 10.
    public function test_retry_de_consulta_apos_timeout(): void
    {
        $sleeper = new FakeSleeper;
        $n = 0;
        Http::fake(function () use (&$n) {
            $n++;
            if ($n === 1) {
                throw new ConnectionException('Operation timed out');
            }

            return Http::response(['Codigo' => 1, 'Status' => 'APROVADO', 'StatusCode' => '00']);
        });

        $cobranca = $this->managerComSleeper($sleeper)->driver('multiplus_pay')->consultarCobranca('1');

        $this->assertTrue($cobranca->estaPaga());
        $this->assertSame(2, $n);
        $this->assertSame([500], $sleeper->esperas);
    }

    // 12.
    public function test_respeita_retry_after(): void
    {
        $sleeper = new FakeSleeper;
        Http::fakeSequence()
            ->push('', 503, ['Retry-After' => '2'])
            ->push(['Codigo' => 1, 'Status' => 'APROVADO', 'StatusCode' => '00']);

        $this->managerComSleeper($sleeper)->driver('multiplus_pay')->consultarCobranca('1');

        // Retry-After de 2s prevalece sobre os 500 ms configurados.
        $this->assertSame([2000], $sleeper->esperas);
    }

    // 13.
    public function test_retry_de_criacao_quando_comprovadamente_nao_houve_envio(): void
    {
        $sleeper = new FakeSleeper;
        $n = 0;
        Http::fake(function () use (&$n) {
            $n++;
            if ($n === 1) {
                throw new ConnectionException('cURL error 6: Could not resolve host: api.multipluscard.com.br');
            }

            return Http::response(['codigo' => '1', 'valor' => '1,00', 'qr_code' => 'PIX']);
        });

        $cobranca = $this->managerComSleeper($sleeper)->driver('multiplus_pay')
            ->criarCobranca(new CobrancaData(valorCentavos: 100));

        $this->assertSame(ResultadoOperacao::COBRANCA_CRIADA, $cobranca->resultado);
        $this->assertSame(2, $n);
        $this->assertSame([500], $sleeper->esperas);
    }

    // 14.
    public function test_sem_retry_de_criacao_apos_timeout_indeterminado(): void
    {
        $sleeper = new FakeSleeper;
        $n = 0;
        Http::fake(function () use (&$n) {
            $n++;
            throw new ConnectionException('cURL error 28: Operation timed out after 20000 ms');
        });

        try {
            $this->managerComSleeper($sleeper)->driver('multiplus_pay')
                ->criarCobranca(new CobrancaData(valorCentavos: 100));
            $this->fail('Esperava ResultadoIndeterminadoException.');
        } catch (ResultadoIndeterminadoException $e) {
            $this->assertTrue($e->contexto?->resultadoIndeterminado);
            $this->assertSame(1, $e->contexto?->tentativas);
        }

        $this->assertSame(1, $n);
        $this->assertSame(0, $sleeper->quantidade());
    }

    // 15.
    public function test_sem_retry_de_remocao_e_estorno_quando_indeterminado(): void
    {
        $sleeper = new FakeSleeper;
        Http::fake(function () {
            throw new ConnectionException('cURL error 28: Operation timed out');
        });

        $manager = $this->managerComSleeper($sleeper);

        try {
            $manager->driver('multiplus_pay')->removerCobranca('1');
            $this->fail('Esperava indeterminado na remoção.');
        } catch (ResultadoIndeterminadoException) {
            // esperado
        }

        try {
            $manager->driver('qrmultiplus')->estornarCobranca('1');
            $this->fail('Esperava indeterminado no estorno.');
        } catch (ResultadoIndeterminadoException) {
            // esperado
        }

        $this->assertSame(0, $sleeper->quantidade());
    }

    // 16.
    public function test_bloqueio_estorno_multiplus_pay_sem_http(): void
    {
        $sleeper = new FakeSleeper;
        Http::fake();

        $this->expectException(UnsupportedOperationException::class);

        try {
            $this->managerComSleeper($sleeper)->driver('multiplus_pay')->estornarCobranca('1');
        } finally {
            Http::assertNothingSent();
            $this->assertSame(0, $sleeper->quantidade());
        }
    }

    // 17.
    public function test_isolamento_de_retry_entre_tenants(): void
    {
        Http::fake(['*' => Http::response('', 503)]);

        $sleeperA = new FakeSleeper;
        $sleeperB = new FakeSleeper;

        $config = config('multiplus-pix');

        $tenantA = (new MultiplusPixManager($config, null, $sleeperA))
            ->multiplusPay(token: 'A', cnpj: '11111111000111', cnpjPay: '99999999000199', retry: new RetryConfig(2, 500));
        $tenantB = (new MultiplusPixManager($config, null, $sleeperB))
            ->multiplusPay(token: 'B', cnpj: '22222222000122', cnpjPay: '99999999000199', retry: new RetryConfig(3, 500));

        try {
            $tenantA->consultarCobranca('1');
        } catch (ComunicacaoException) {
        }
        try {
            $tenantB->consultarCobranca('1');
        } catch (ComunicacaoException) {
        }

        // A: 2 tentativas => 1 espera. B: 3 tentativas => 2 esperas.
        $this->assertSame(1, $sleeperA->quantidade());
        $this->assertSame(2, $sleeperB->quantidade());
    }

    // 18.
    public function test_credenciais_nao_expostas_na_excecao_e_contexto(): void
    {
        $sleeper = new FakeSleeper;
        Http::fakeSequence()->push('', 503)->push('', 503)->push('', 503);

        try {
            $this->managerComSleeper($sleeper)->driver('multiplus_pay')->consultarCobranca('1');
            $this->fail('Esperava ComunicacaoException.');
        } catch (ComunicacaoException $e) {
            $contexto = (string) json_encode($e->contexto?->toArray());

            $this->assertStringNotContainsString('TESTE_TOKEN_PADRAO', $e->getMessage());
            $this->assertStringNotContainsString('TESTE_TOKEN_PADRAO', $contexto);
            $this->assertSame('GetInformacoesVendaQrCode', $e->contexto?->endpoint);
            $this->assertSame('consultarCobranca', $e->contexto?->operacao);
            $this->assertSame('transitorio_esgotado', $e->contexto?->classificacao);
        }
    }
}
