<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests\Unit;

use FKRS\MultiplusPix\Exceptions\ValidacaoException;
use FKRS\MultiplusPix\Support\DinheiroConverter;
use PHPUnit\Framework\TestCase;

final class DinheiroConverterTest extends TestCase
{
    public function test_converte_centavos_para_reais_com_virgula(): void
    {
        $this->assertSame('10,90', DinheiroConverter::centavosParaReais(1090));
        $this->assertSame('150,00', DinheiroConverter::centavosParaReais(15000));
        $this->assertSame('1,00', DinheiroConverter::centavosParaReais(100));
        $this->assertSame('0,01', DinheiroConverter::centavosParaReais(1));
        $this->assertSame('0,99', DinheiroConverter::centavosParaReais(99));
        $this->assertSame('1234,56', DinheiroConverter::centavosParaReais(123456));
    }

    public function test_valor_zero_ou_negativo_lanca_excecao(): void
    {
        $this->expectException(ValidacaoException::class);
        DinheiroConverter::centavosParaReais(0);
    }

    public function test_valor_negativo_lanca_excecao(): void
    {
        $this->expectException(ValidacaoException::class);
        DinheiroConverter::centavosParaReais(-5);
    }

    public function test_converte_reais_com_virgula_para_centavos(): void
    {
        $this->assertSame(1090, DinheiroConverter::reaisParaCentavos('10,90'));
        $this->assertSame(1099, DinheiroConverter::reaisParaCentavos('10,99'));
        $this->assertSame(1, DinheiroConverter::reaisParaCentavos('0,01'));
        $this->assertSame(15000, DinheiroConverter::reaisParaCentavos('150,00'));
    }

    public function test_converte_reais_com_ponto_decimal(): void
    {
        $this->assertSame(1090, DinheiroConverter::reaisParaCentavos('10.90'));
    }

    public function test_trata_separador_de_milhar(): void
    {
        $this->assertSame(123456, DinheiroConverter::reaisParaCentavos('1.234,56'));
    }

    public function test_valor_irreconhecivel_retorna_null(): void
    {
        $this->assertNull(DinheiroConverter::reaisParaCentavos(''));
        $this->assertNull(DinheiroConverter::reaisParaCentavos('abc'));
    }

    public function test_nao_usa_float_preserva_precisao(): void
    {
        // 0,07 historicamente problemático com float.
        $this->assertSame('0,07', DinheiroConverter::centavosParaReais(7));
        $this->assertSame(7, DinheiroConverter::reaisParaCentavos('0,07'));
    }
}
