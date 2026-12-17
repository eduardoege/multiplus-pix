<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests\Unit;

use FKRS\MultiplusPix\Enums\StatusCobranca;
use PHPUnit\Framework\TestCase;

final class StatusCobrancaTest extends TestCase
{
    public function test_mapeia_status_textual(): void
    {
        $this->assertSame(StatusCobranca::PAGO, StatusCobranca::fromApi('APROVADO'));
        $this->assertSame(StatusCobranca::PENDENTE, StatusCobranca::fromApi('PENDENTE'));
        $this->assertSame(StatusCobranca::ESTORNADO, StatusCobranca::fromApi('CANCELADA'));
        $this->assertSame(StatusCobranca::REMOVIDO, StatusCobranca::fromApi('DESFEITA'));
        $this->assertSame(StatusCobranca::REJEITADO, StatusCobranca::fromApi('NEGADA'));
    }

    public function test_mapeia_por_status_code_quando_sem_texto(): void
    {
        $this->assertSame(StatusCobranca::PAGO, StatusCobranca::fromApi(null, '00'));
        $this->assertSame(StatusCobranca::PENDENTE, StatusCobranca::fromApi(null, '77'));
        $this->assertSame(StatusCobranca::ESTORNADO, StatusCobranca::fromApi(null, '78'));
        $this->assertSame(StatusCobranca::REMOVIDO, StatusCobranca::fromApi(null, '86'));
    }

    public function test_status_desconhecido_nunca_vira_pago(): void
    {
        $status = StatusCobranca::fromApi('QUALQUERCOISA', '99');
        $this->assertSame(StatusCobranca::DESCONHECIDO, $status);
        $this->assertFalse($status->estaPaga());
    }

    public function test_texto_tem_prioridade_sobre_codigo(): void
    {
        // Texto APROVADO prevalece mesmo com um código incoerente.
        $this->assertSame(StatusCobranca::PAGO, StatusCobranca::fromApi('APROVADO', '77'));
    }

    public function test_helpers_de_estado(): void
    {
        $this->assertTrue(StatusCobranca::PAGO->estaPaga());
        $this->assertTrue(StatusCobranca::PENDENTE->estaPendente());
        $this->assertTrue(StatusCobranca::REMOVIDO->estaRemovida());
        $this->assertTrue(StatusCobranca::ESTORNADO->estaEstornada());
    }

    public function test_status_final(): void
    {
        $this->assertTrue(StatusCobranca::PAGO->possuiStatusFinal());
        $this->assertTrue(StatusCobranca::ESTORNADO->possuiStatusFinal());
        $this->assertTrue(StatusCobranca::REMOVIDO->possuiStatusFinal());
        $this->assertTrue(StatusCobranca::REJEITADO->possuiStatusFinal());
        $this->assertTrue(StatusCobranca::EXPIRADO->possuiStatusFinal());

        $this->assertFalse(StatusCobranca::PENDENTE->possuiStatusFinal());
        $this->assertFalse(StatusCobranca::DESCONHECIDO->possuiStatusFinal());
    }
}
