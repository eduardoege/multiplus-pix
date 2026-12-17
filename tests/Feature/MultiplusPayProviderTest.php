<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests\Feature;

use FKRS\MultiplusPix\DTO\CaixaData;
use FKRS\MultiplusPix\DTO\CobrancaData;
use FKRS\MultiplusPix\DTO\EmpresaData;
use FKRS\MultiplusPix\Enums\ResultadoOperacao;
use FKRS\MultiplusPix\Enums\StatusCobranca;
use FKRS\MultiplusPix\Exceptions\UnsupportedOperationException;
use FKRS\MultiplusPix\Facades\MultiplusPix;
use FKRS\MultiplusPix\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

final class MultiplusPayProviderTest extends TestCase
{
    public function test_cadastrar_empresa(): void
    {
        Http::fake([
            '*/SetEmpresaQrCode' => Http::response(['id' => '1', 'lojaid' => '000195']),
        ]);

        $cadastro = MultiplusPix::driver('multiplus_pay')->cadastrarEmpresa(
            new EmpresaData(latitude: '-23.55', longitude: '-46.63')
        );

        $this->assertSame('1', $cadastro->id);
        $this->assertSame('000195', $cadastro->lojaId);

        Http::assertSent(function (Request $r): bool {
            return str_ends_with($r->url(), '/SetEmpresaQrCode')
                && $r->hasHeader('cnpj', '99999999000199')      // CNPJ Multiplus Pay
                && $r->hasHeader('cnpjec', '12345678000195')    // estabelecimento
                && $r->hasHeader('lojaid', '000195');
        });
    }

    public function test_cadastrar_caixa_deriva_identificadores(): void
    {
        Http::fake(['*/SetCaixaQrCode' => Http::response(['id' => '1', 'lojaid' => '000195'])]);

        MultiplusPix::driver('multiplus_pay')->cadastrarCaixa(new CaixaData);

        Http::assertSent(function (Request $r): bool {
            return $r->hasHeader('caixaid', '09912345678000195')
                && $r->hasHeader('nomecaixa', 'CAIXA 099|12345678000195');
        });
    }

    public function test_criar_cobranca_envia_valor_com_virgula(): void
    {
        Http::fake([
            '*/SetVendaQrCode' => Http::response([
                'codigo' => '1',
                'controle' => '12345',
                'valor' => '10,90',
                'qr_code' => '00020126BR.GOV.BCB.PIX',
            ]),
        ]);

        $cobranca = MultiplusPix::driver('multiplus_pay')->criarCobranca(new CobrancaData(valorCentavos: 1090));

        $this->assertSame('1', $cobranca->codigo);
        $this->assertSame(1090, $cobranca->valorCentavos);
        $this->assertSame('00020126BR.GOV.BCB.PIX', $cobranca->pixCopiaECola);
        $this->assertSame(StatusCobranca::PENDENTE, $cobranca->status);

        Http::assertSent(fn (Request $r): bool => $r->hasHeader('valor', '10,90') && $r->hasHeader('caixaid', '09912345678000195'));
    }

    public function test_consultar_cobranca_aprovada(): void
    {
        Http::fake([
            '*/GetInformacoesVendaQrCode' => Http::response([
                'Codigo' => 999428888,
                'Valor' => '0,01',
                'StatusCode' => '00',
                'Status' => 'APROVADO',
                'Origem' => 'BB',
            ]),
        ]);

        $cobranca = MultiplusPix::driver('multiplus_pay')->consultarCobranca('1');

        $this->assertTrue($cobranca->estaPaga());
        $this->assertSame('APROVADO', $cobranca->statusOriginal);
        $this->assertSame('BB', $cobranca->origemPsp);
    }

    public function test_remover_cobranca_texto_puro(): void
    {
        Http::fake([
            '*/SetRemoveVendaQrCode' => Http::response('transacao: 123456789, status: 86', 200, ['Content-Type' => 'text/plain']),
        ]);

        $cobranca = MultiplusPix::driver('multiplus_pay')->removerCobranca('123456789');

        $this->assertTrue($cobranca->estaRemovida());
        $this->assertSame('123456789', $cobranca->codigo);
    }

    public function test_suporta_remocao_mas_nao_estorno(): void
    {
        $provider = MultiplusPix::driver('multiplus_pay');

        $this->assertTrue($provider->suportaRemocao());
        $this->assertFalse($provider->suportaEstorno());
    }

    public function test_nao_suporta_link_e_bloqueia_geracao(): void
    {
        $provider = MultiplusPix::driver('multiplus_pay');

        $this->assertFalse($provider->suportaLinkPagamento());

        $this->expectException(UnsupportedOperationException::class);
        $provider->gerarLinkPagamento('1');
    }

    public function test_criar_cobranca_com_pedido_de_link_nao_gera_link_presumido(): void
    {
        Http::fake(['*/SetVendaQrCode' => Http::response(['codigo' => '1', 'valor' => '1,00', 'qr_code' => 'PIX'])]);

        $cobranca = MultiplusPix::driver('multiplus_pay')->criarCobranca(
            new CobrancaData(valorCentavos: 100, gerarLinkPagamento: true)
        );

        // Multiplus Pay não possui contrato de link: nenhum endereço presumido.
        $this->assertNull($cobranca->linkPagamento);
    }

    public function test_remocao_recomenda_reconsulta(): void
    {
        Http::fake([
            '*/SetRemoveVendaQrCode' => Http::response('transacao: 123, status: 86', 200, ['Content-Type' => 'text/plain']),
        ]);

        $cobranca = MultiplusPix::driver('multiplus_pay')->removerCobranca('123');

        $this->assertTrue($cobranca->recomendaReconsulta);
        $this->assertSame(ResultadoOperacao::REMOCAO_SOLICITADA, $cobranca->resultado);
    }
}
