<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests\Feature;

use FKRS\MultiplusPix\DTO\CobrancaData;
use FKRS\MultiplusPix\Facades\MultiplusPix;
use FKRS\MultiplusPix\Support\IdentificadorGenerator;
use FKRS\MultiplusPix\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

final class MultiTenantAvancadoTest extends TestCase
{
    public function test_tres_empresas_pdv_igual_tokens_e_psps_diferentes_intercaladas(): void
    {
        Http::fake(['*/SetVendaQrCode' => Http::response(['codigo' => '1', 'valor' => '1,00', 'qr_code' => 'PIX'])]);

        // A e C compartilham o mesmo número de PDV (001), mas tudo o mais difere.
        $a = MultiplusPix::multiplusPay(token: 'TOKEN_A', cnpj: '11111111000111', cnpjPay: '99999999000199', pdv: '001', integrador: 'PIX');
        $b = MultiplusPix::qrMultiplus(token: 'TOKEN_B', cnpj: '22222222000122', caixaId: 'CXB', integrador: 'BB');
        $c = MultiplusPix::multiplusPay(token: 'TOKEN_C', cnpj: '33333333000133', cnpjPay: '99999999000199', pdv: '001', integrador: 'SICREDI');

        // Chamadas intercaladas no mesmo processo PHP.
        $a->criarCobranca(new CobrancaData(valorCentavos: 100));
        $b->criarCobranca(new CobrancaData(valorCentavos: 100));
        $c->criarCobranca(new CobrancaData(valorCentavos: 100));
        $a->criarCobranca(new CobrancaData(valorCentavos: 100));

        $caixaA = IdentificadorGenerator::caixaId('001', '11111111000111');
        $caixaC = IdentificadorGenerator::caixaId('001', '33333333000133');

        // Tenant A: PDV 001 + estab A, token A, sem vazamento de C.
        Http::assertSent(fn (Request $r): bool => $r->hasHeader('token', 'TOKEN_A')
            && $r->hasHeader('cnpjec', '11111111000111')
            && $r->hasHeader('caixaid', $caixaA)
            && $r->hasHeader('integrador', 'PIX'));

        // Tenant B: QRMultiplus, sem cnpjec, PSP BB.
        Http::assertSent(fn (Request $r): bool => $r->hasHeader('token', 'TOKEN_B')
            && $r->hasHeader('cnpj', '22222222000122')
            && ! $r->hasHeader('cnpjec')
            && $r->hasHeader('caixaid', 'CXB')
            && $r->hasHeader('integrador', 'BB'));

        // Tenant C: mesmo PDV 001, mas estab C, token C, PSP SICREDI.
        Http::assertSent(fn (Request $r): bool => $r->hasHeader('token', 'TOKEN_C')
            && $r->hasHeader('cnpjec', '33333333000133')
            && $r->hasHeader('caixaid', $caixaC)
            && $r->hasHeader('integrador', 'SICREDI'));

        Http::assertSentCount(4);
    }

    public function test_manager_nao_mantem_cache_de_provider(): void
    {
        $p1 = MultiplusPix::driver('multiplus_pay');
        $p2 = MultiplusPix::driver('multiplus_pay');

        // Instâncias independentes — nenhum estado (credenciais) compartilhado.
        $this->assertNotSame($p1, $p2);
    }

    public function test_worker_longa_duracao_nao_vaza_credenciais(): void
    {
        Http::fake(['*/SetVendaQrCode' => Http::response(['codigo' => '1', 'valor' => '1,00', 'qr_code' => 'PIX'])]);

        // Simula um worker processando cobranças de tenants diferentes em sequência.
        for ($i = 0; $i < 5; $i++) {
            $token = 'WORKER_'.$i;
            $cnpj = str_pad((string) ($i + 1), 14, '0', STR_PAD_LEFT);

            MultiplusPix::multiplusPay(token: $token, cnpj: $cnpj, cnpjPay: '99999999000199', pdv: '001')
                ->criarCobranca(new CobrancaData(valorCentavos: 100));

            Http::assertSent(fn (Request $r): bool => $r->hasHeader('token', $token) && $r->hasHeader('cnpjec', $cnpj));
        }

        Http::assertSentCount(5);
    }
}
