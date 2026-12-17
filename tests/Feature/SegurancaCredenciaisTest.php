<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests\Feature;

use FKRS\MultiplusPix\Config\MultiplusPayConfig;
use FKRS\MultiplusPix\DTO\CobrancaData;
use FKRS\MultiplusPix\Exceptions\MultiplusPixException;
use FKRS\MultiplusPix\Facades\MultiplusPix;
use FKRS\MultiplusPix\Tests\TestCase;
use Illuminate\Support\Facades\Http;

final class SegurancaCredenciaisTest extends TestCase
{
    public function test_token_nao_aparece_em_debug_da_config(): void
    {
        $config = new MultiplusPayConfig(
            token: 'SEGREDO_SUPER_SECRETO',
            cnpjEstabelecimento: '12345678000195',
            cnpjPay: '99999999000199',
        );

        $dump = print_r($config->__debugInfo(), true);

        $this->assertStringNotContainsString('SEGREDO_SUPER_SECRETO', $dump);
        $this->assertStringContainsString('REDACTED', $dump);
    }

    public function test_token_nao_vaza_em_excecao_de_erro_da_api(): void
    {
        Http::fake(['*' => Http::response('[ERRO]: Falha genérica.', 200, ['Content-Type' => 'text/plain'])]);

        try {
            MultiplusPix::driver('multiplus_pay')->criarCobranca(new CobrancaData(valorCentavos: 1090));
            $this->fail('Esperava exceção.');
        } catch (MultiplusPixException $e) {
            $this->assertStringNotContainsString('TESTE_TOKEN_PADRAO', $e->getMessage());
            $this->assertStringNotContainsString('TESTE_TOKEN_PADRAO', (string) $e);
        }
    }

    public function test_verificacao_ssl_permanece_habilitada(): void
    {
        // Garante que o pacote nunca desabilita a verificação SSL.
        // (Busca defensiva no código-fonte do pacote.)
        $arquivos = [
            __DIR__.'/../../src/Http/MultiplusHttpClient.php',
        ];

        foreach ($arquivos as $arquivo) {
            $conteudo = (string) file_get_contents($arquivo);
            $this->assertStringNotContainsString('withoutVerifying', $conteudo);
        }
    }
}
