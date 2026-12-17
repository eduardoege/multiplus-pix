<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests\Feature;

use FKRS\MultiplusPix\DTO\CobrancaData;
use FKRS\MultiplusPix\Enums\Modalidade;
use FKRS\MultiplusPix\Exceptions\ConfiguracaoInvalidaException;
use FKRS\MultiplusPix\Facades\MultiplusPix;
use FKRS\MultiplusPix\Providers\MultiplusPayProvider;
use FKRS\MultiplusPix\Providers\QrMultiplusProvider;
use FKRS\MultiplusPix\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

final class ManagerEMultiTenantTest extends TestCase
{
    public function test_driver_usa_modalidade_padrao(): void
    {
        $this->assertInstanceOf(MultiplusPayProvider::class, MultiplusPix::driver());
        $this->assertSame(Modalidade::MULTIPLUS_PAY, MultiplusPix::driver()->modalidade());
    }

    public function test_factory_methods_dinamicos(): void
    {
        $pay = MultiplusPix::multiplusPay(token: 't', cnpj: '12345678000195', cnpjPay: '99999999000199', pdv: '001');
        $qr = MultiplusPix::qrMultiplus(token: 't', cnpj: '12345678000195', caixaId: 'CX1');

        $this->assertInstanceOf(MultiplusPayProvider::class, $pay);
        $this->assertInstanceOf(QrMultiplusProvider::class, $qr);
    }

    public function test_isolamento_entre_tenants(): void
    {
        Http::fake(['*/SetVendaQrCode' => Http::response(['codigo' => '1', 'valor' => '1,00', 'qr_code' => 'PIX'])]);

        // Dois tenants com tokens e CNPJs distintos, instâncias independentes.
        $tenantA = MultiplusPix::multiplusPay(token: 'TOKEN_A', cnpj: '11111111000111', cnpjPay: '99999999000199', pdv: '001');
        $tenantB = MultiplusPix::multiplusPay(token: 'TOKEN_B', cnpj: '22222222000122', cnpjPay: '99999999000199', pdv: '002');

        $tenantA->criarCobranca(new CobrancaData(valorCentavos: 100));
        $tenantB->criarCobranca(new CobrancaData(valorCentavos: 100));

        Http::assertSent(fn (Request $r): bool => $r->hasHeader('token', 'TOKEN_A') && $r->hasHeader('cnpjec', '11111111000111'));
        Http::assertSent(fn (Request $r): bool => $r->hasHeader('token', 'TOKEN_B') && $r->hasHeader('cnpjec', '22222222000122'));

        // A configuração global do Laravel não foi alterada pela config dinâmica.
        $this->assertSame('TESTE_TOKEN_PADRAO', config('multiplus-pix.token'));
        $this->assertSame('12345678000195', config('multiplus-pix.cnpj'));
    }

    public function test_modalidade_invalida_lanca_configuracao(): void
    {
        $this->expectException(ConfiguracaoInvalidaException::class);
        MultiplusPix::driver('inexistente');
    }
}
