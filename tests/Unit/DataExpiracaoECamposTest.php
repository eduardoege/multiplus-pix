<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests\Unit;

use DateTimeImmutable;
use FKRS\MultiplusPix\Enums\StatusCobranca;
use FKRS\MultiplusPix\Support\RespostaNormalizer;
use PHPUnit\Framework\TestCase;

/**
 * Cobre os campos adicionados após a homologação real QRMultiplus/GERENCIANET:
 * data de expiração, CNPJ do integrador, e a NÃO inferência de EndToEndId.
 *
 * Fixtures sanitizadas (valores com formato real, sem dados identificáveis).
 */
final class DataExpiracaoECamposTest extends TestCase
{
    /** Criação sanitizada, baseada na resposta real da homologação. */
    private function criacao(array $extra = []): array
    {
        return array_merge([
            'Codigo' => 123456789,
            'Controle' => 'Pix00000000000000aBx0000123456789',
            'Origem' => 'GERENCIANET',
            'CnpjIntegrador' => '00111222000133',
            'Valor' => '1,00',
            'DataExpiracaoTransacao' => '2026-12-14 13:41:48',
            'qr_code' => '00020101021226...EXEMPLO...6304AF10',
        ], $extra);
    }

    public function test_mapeia_data_expiracao_na_criacao(): void
    {
        $c = RespostaNormalizer::cobrancaDaCriacao($this->criacao(), '');

        $this->assertInstanceOf(DateTimeImmutable::class, $c->dataExpiracao);
        $this->assertSame('2026-12-14 13:41:48', $c->dataExpiracao->format('Y-m-d H:i:s'));
        $this->assertTrue($c->possuiDataExpiracao());
    }

    public function test_mapeia_data_expiracao_na_consulta(): void
    {
        $c = RespostaNormalizer::cobrancaDaConsulta(
            ['Status' => 'PENDENTE', 'StatusCode' => '77', 'DataExpiracaoTransacao' => '2026-12-14 13:41:48'],
            ''
        );

        $this->assertSame('2026-12-14 13:41:48', $c->dataExpiracao?->format('Y-m-d H:i:s'));
    }

    public function test_ausencia_de_data_expiracao_resulta_null(): void
    {
        $c = RespostaNormalizer::cobrancaDaConsulta(['Status' => 'APROVADO', 'StatusCode' => '00'], '');

        $this->assertNull($c->dataExpiracao);
        $this->assertFalse($c->possuiDataExpiracao());
        $this->assertNull($c->segundosParaExpiracao());
        $this->assertFalse($c->estaExpirada()); // sem data não se afirma expiração
    }

    public function test_data_expiracao_invalida_resulta_null(): void
    {
        $c = RespostaNormalizer::cobrancaDaCriacao($this->criacao(['DataExpiracaoTransacao' => '31/02/2026 99:99']), '');

        $this->assertNull($c->dataExpiracao);
    }

    public function test_preserva_valor_original_da_data(): void
    {
        $c = RespostaNormalizer::cobrancaDaCriacao($this->criacao(), '');

        $this->assertSame('2026-12-14 13:41:48', $c->respostaOriginal['DataExpiracaoTransacao']);
    }

    public function test_segundos_para_expiracao_com_referencia_explicita(): void
    {
        $c = RespostaNormalizer::cobrancaDaCriacao($this->criacao(), '');
        $ref = new DateTimeImmutable('2026-12-14 13:41:18'); // 30s antes

        $this->assertSame(30, $c->segundosParaExpiracao($ref));
        $this->assertFalse($c->estaExpirada($ref));
    }

    public function test_cobranca_dentro_do_prazo(): void
    {
        $c = RespostaNormalizer::cobrancaDaCriacao($this->criacao(), '');
        $ref = new DateTimeImmutable('2026-12-14 13:30:00');

        $this->assertFalse($c->estaExpirada($ref));
        $this->assertGreaterThan(0, $c->segundosParaExpiracao($ref));
    }

    public function test_cobranca_apos_o_prazo(): void
    {
        $c = RespostaNormalizer::cobrancaDaCriacao($this->criacao(), '');
        $ref = new DateTimeImmutable('2026-12-14 13:42:48'); // 60s depois

        $this->assertTrue($c->estaExpirada($ref));
        $this->assertSame(-60, $c->segundosParaExpiracao($ref));
    }

    public function test_cobranca_paga_com_expiracao_vencida_mantem_status(): void
    {
        $c = RespostaNormalizer::cobrancaDaConsulta(
            ['Status' => 'APROVADO', 'StatusCode' => '00', 'DataExpiracaoTransacao' => '2026-12-14 13:41:48'],
            ''
        );
        $ref = new DateTimeImmutable('2026-12-14 14:00:00'); // bem depois

        // Expiração temporal não altera o status remoto confirmado.
        $this->assertTrue($c->estaExpirada($ref));
        $this->assertSame(StatusCobranca::PAGO, $c->status);
        $this->assertTrue($c->estaPaga());
    }

    public function test_mapeia_cnpj_integrador_preservando_zeros(): void
    {
        $c = RespostaNormalizer::cobrancaDaCriacao($this->criacao(['CnpjIntegrador' => '00111222000133']), '');

        $this->assertSame('00111222000133', $c->cnpjIntegrador);
    }

    public function test_ausencia_de_cnpj_integrador_resulta_null(): void
    {
        $json = $this->criacao();
        unset($json['CnpjIntegrador']);

        $c = RespostaNormalizer::cobrancaDaCriacao($json, '');

        $this->assertNull($c->cnpjIntegrador);
    }

    public function test_preserva_pagamento_id_sem_inferir_end_to_end(): void
    {
        // PagamentoId com formato compatível com EndToEndId, mas sem chave
        // EndToEndId explícita: o pacote NÃO infere o e2e automaticamente.
        $c = RespostaNormalizer::cobrancaDaConsulta([
            'Status' => 'APROVADO', 'StatusCode' => '00',
            'PagamentoId' => 'E00111222202612141641ABCDEFGHIJK',
        ], '');

        $this->assertSame('E00111222202612141641ABCDEFGHIJK', $c->pagamentoId);
        $this->assertNull($c->endToEndId);
    }

    public function test_mapeia_end_to_end_quando_chave_explicita_presente(): void
    {
        $c = RespostaNormalizer::cobrancaDaConsulta([
            'Status' => 'APROVADO', 'StatusCode' => '00',
            'EndToEndId' => 'E00111222202612141641ABCDEFGHIJK',
        ], '');

        $this->assertSame('E00111222202612141641ABCDEFGHIJK', $c->endToEndId);
    }

    public function test_compatibilidade_com_respostas_anteriores(): void
    {
        // Resposta antiga (sem os novos campos) continua válida.
        $c = RespostaNormalizer::cobrancaDaCriacao(['codigo' => '1', 'valor' => '10,90', 'qr_code' => 'PIX'], '');

        $this->assertSame('1', $c->codigo);
        $this->assertNull($c->dataExpiracao);
        $this->assertNull($c->cnpjIntegrador);
    }
}
