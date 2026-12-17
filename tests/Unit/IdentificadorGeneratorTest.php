<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests\Unit;

use FKRS\MultiplusPix\Support\IdentificadorGenerator;
use PHPUnit\Framework\TestCase;

final class IdentificadorGeneratorTest extends TestCase
{
    // Exemplo oficial: CNPJ 12345678000195, PDV 099.

    public function test_loja_id_usa_ultimos_seis_caracteres(): void
    {
        $this->assertSame('000195', IdentificadorGenerator::lojaId('12345678000195'));
    }

    public function test_loja_id_preserva_zeros(): void
    {
        $this->assertSame('000100', IdentificadorGenerator::lojaId('12345678000100'));
    }

    public function test_caixa_id_concatena_pdv_tres_digitos_e_cnpj(): void
    {
        $this->assertSame('09912345678000195', IdentificadorGenerator::caixaId('099', '12345678000195'));
    }

    public function test_caixa_id_normaliza_pdv_para_tres_digitos(): void
    {
        $this->assertSame('00112345678000195', IdentificadorGenerator::caixaId('1', '12345678000195'));
        $this->assertSame('09912345678000195', IdentificadorGenerator::caixaId('99', '12345678000195'));
    }

    public function test_nome_caixa_segue_padrao_documentado(): void
    {
        $this->assertSame('CAIXA 099|12345678000195', IdentificadorGenerator::nomeCaixa('099', '12345678000195'));
        $this->assertSame('CAIXA 099|12345678000195', IdentificadorGenerator::nomeCaixa('99', '12345678000195'));
    }

    public function test_identificadores_permanecem_string(): void
    {
        $this->assertIsString(IdentificadorGenerator::lojaId('12345678000195'));
        $this->assertIsString(IdentificadorGenerator::caixaId('099', '12345678000195'));
        $this->assertIsString(IdentificadorGenerator::nomeCaixa('099', '12345678000195'));
    }
}
