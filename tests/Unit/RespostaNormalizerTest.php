<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests\Unit;

use FKRS\MultiplusPix\Enums\StatusCobranca;
use FKRS\MultiplusPix\Support\RespostaNormalizer;
use PHPUnit\Framework\TestCase;

final class RespostaNormalizerTest extends TestCase
{
    public function test_normaliza_criacao(): void
    {
        $json = [
            'codigo' => '1',
            'controle' => '12345',
            'valor' => '10,90',
            'qr_code' => '00020126...EMV',
        ];

        $cobranca = RespostaNormalizer::cobrancaDaCriacao($json, json_encode($json));

        $this->assertSame('1', $cobranca->codigo);
        $this->assertSame('12345', $cobranca->controle);
        $this->assertSame(1090, $cobranca->valorCentavos);
        $this->assertSame('00020126...EMV', $cobranca->pixCopiaECola);
        $this->assertSame(StatusCobranca::PENDENTE, $cobranca->status);
        $this->assertNull($cobranca->statusOriginal);
    }

    public function test_normaliza_consulta_aprovada(): void
    {
        $json = [
            'Codigo' => 999428888,
            'NSU' => '123',
            'CodigoAutorizacao' => 'AUT-1',
            'DataHora' => '2025-04-23 17:57:31',
            'Valor' => '0,01',
            'StatusCode' => '00',
            'PagamentoId' => 'PAG-1',
            'Status' => 'APROVADO',
            'Origem' => 'BB',
            'CaixaId' => 'CX1',
        ];

        $cobranca = RespostaNormalizer::cobrancaDaConsulta($json, json_encode($json));

        $this->assertSame('999428888', $cobranca->codigo);
        $this->assertSame('123', $cobranca->nsu);
        $this->assertSame('AUT-1', $cobranca->codigoAutorizacao);
        $this->assertSame('2025-04-23 17:57:31', $cobranca->dataPagamento);
        $this->assertSame(1, $cobranca->valorCentavos);
        $this->assertSame('00', $cobranca->statusCode);
        $this->assertSame('APROVADO', $cobranca->statusOriginal);
        $this->assertSame('BB', $cobranca->origemPsp);
        $this->assertSame(StatusCobranca::PAGO, $cobranca->status);
        $this->assertTrue($cobranca->estaPaga());
        // Campo não retornado pela API permanece null (não inventado).
        $this->assertNull($cobranca->endToEndId);
    }

    public function test_normaliza_remocao_texto_puro(): void
    {
        $corpo = 'transacao: 123456789, status: 86';

        $cobranca = RespostaNormalizer::cobrancaDaRemocao($corpo);

        $this->assertSame('123456789', $cobranca->codigo);
        $this->assertSame('86', $cobranca->statusCode);
        $this->assertSame(StatusCobranca::REMOVIDO, $cobranca->status);
        $this->assertSame($corpo, $cobranca->statusOriginal);
    }

    public function test_normaliza_cadastro(): void
    {
        $json = ['id' => '1', 'lojaid' => '000169'];

        $cadastro = RespostaNormalizer::cadastro($json, json_encode($json));

        $this->assertSame('1', $cadastro->id);
        $this->assertSame('000169', $cadastro->lojaId);
    }
}
