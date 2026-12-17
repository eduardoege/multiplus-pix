<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests\Feature;

use FKRS\MultiplusPix\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

final class ConsoleCommandsTest extends TestCase
{
    public function test_diagnostico_nao_expoe_token_e_nao_faz_http(): void
    {
        Http::fake();

        $codigo = Artisan::call('multiplus-pix:diagnostico');
        $saida = Artisan::output();

        $this->assertSame(0, $codigo);
        $this->assertStringNotContainsString('TESTE_TOKEN_PADRAO', $saida);
        $this->assertStringContainsString('configurado', $saida);
        Http::assertNothingSent();
    }

    public function test_consultar_cobranca_leitura(): void
    {
        Http::fake(['*/GetInformacoesVendaQrCode' => Http::response(['Codigo' => 1, 'Status' => 'APROVADO', 'StatusCode' => '00'])]);

        $codigo = Artisan::call('multiplus-pix:consultar-cobranca', ['codigo' => '1']);
        $saida = Artisan::output();

        $this->assertSame(0, $codigo);
        $this->assertStringNotContainsString('TESTE_TOKEN_PADRAO', $saida);
        $this->assertStringContainsString('pago', $saida);
    }

    public function test_criar_cobranca_exige_confirmacao_e_cancela_quando_negada(): void
    {
        Http::fake(); // intercepta tudo (nada deve ser enviado)

        // Confirmação respondida como "não" => nada é enviado.
        $this->artisan('multiplus-pix:criar-cobranca', ['valor-centavos' => '1090'])
            ->expectsConfirmation('Deseja prosseguir com esta operação que ALTERA ESTADO?', 'no')
            ->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_criar_cobranca_com_force_envia(): void
    {
        Http::fake(['*/SetVendaQrCode' => Http::response(['codigo' => '1', 'valor' => '10,90', 'qr_code' => 'PIX'])]);

        $codigo = Artisan::call('multiplus-pix:criar-cobranca', ['valor-centavos' => '1090', '--force' => true]);
        $saida = Artisan::output();

        $this->assertSame(0, $codigo);
        Http::assertSent(fn ($r) => $r->hasHeader('valor', '10,90'));
        $this->assertStringNotContainsString('TESTE_TOKEN_PADRAO', $saida);
    }

    public function test_estornar_multiplus_pay_bloqueado_sem_http(): void
    {
        Http::fake();

        $codigo = Artisan::call('multiplus-pix:estornar-cobranca', [
            'codigo' => '1',
            '--modalidade' => 'multiplus_pay',
            '--force' => true,
        ]);

        $this->assertSame(1, $codigo); // FAILURE
        Http::assertNothingSent();
    }

    public function test_remover_cobranca_com_force(): void
    {
        Http::fake(['*/SetRemoveVendaQrCode' => Http::response('transacao: 1, status: 86', 200, ['Content-Type' => 'text/plain'])]);

        $codigo = Artisan::call('multiplus-pix:remover-cobranca', ['codigo' => '1', '--force' => true]);
        $saida = Artisan::output();

        $this->assertSame(0, $codigo);
        $this->assertStringContainsString('reconsultar', $saida);
    }
}
