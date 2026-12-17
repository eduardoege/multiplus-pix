<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests\Feature;

use FKRS\MultiplusPix\DTO\CobrancaData;
use FKRS\MultiplusPix\Facades\MultiplusPix;
use FKRS\MultiplusPix\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

final class QrMultiplusProviderTest extends TestCase
{
    public function test_nao_envia_cnpjec_e_usa_cnpj_estabelecimento(): void
    {
        Http::fake(['*/SetVendaQrCode' => Http::response(['codigo' => '1', 'valor' => '10,90', 'qr_code' => 'PIX'])]);

        MultiplusPix::driver('qrmultiplus')->criarCobranca(new CobrancaData(valorCentavos: 1090));

        Http::assertSent(function (Request $r): bool {
            return $r->hasHeader('cnpj', '12345678000195')
                && ! $r->hasHeader('cnpjec')
                && $r->hasHeader('caixaid', 'CX01')
                && $r->hasHeader('integrador', 'PIX');
        });
    }

    public function test_estorno_envia_requisicao(): void
    {
        Http::fake([
            '*/SetEstornaVendaQrCode' => Http::response([
                'Codigo' => 1,
                'StatusCode' => '78',
                'Status' => 'CANCELADA',
            ]),
        ]);

        $cobranca = MultiplusPix::driver('qrmultiplus')->estornarCobranca('1');

        $this->assertTrue($cobranca->estaEstornada());
        Http::assertSent(fn (Request $r): bool => str_ends_with($r->url(), '/SetEstornaVendaQrCode') && $r->hasHeader('codigo', '1'));
    }

    public function test_suporta_estorno(): void
    {
        $this->assertTrue(MultiplusPix::driver('qrmultiplus')->suportaEstorno());
    }

    public function test_gerar_link_pagamento(): void
    {
        $provider = MultiplusPix::driver('qrmultiplus');

        $link = $provider->gerarLinkPagamento('123456');

        // hash = base64("12345678000195:123456")
        $hashEsperado = base64_encode('12345678000195:123456');
        $this->assertSame("https://portal.relatoriotef.com.br/meuparceiro/pix/{$hashEsperado}", $link);
    }
}
