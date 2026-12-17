<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Exceptions;

use FKRS\MultiplusPix\Support\ContextoDiagnostico;
use RuntimeException;

/**
 * Exceção base do pacote. Todas as exceções específicas a estendem,
 * permitindo que o consumidor capture tudo com um único catch.
 *
 * Nenhuma mensagem de exceção deste pacote deve conter o token ou outras
 * credenciais — apenas corpo de resposta, códigos e mensagens do provedor.
 */
class MultiplusPixException extends RuntimeException
{
    /**
     * Metadados de diagnóstico (sem credenciais) anexados pelo cliente HTTP.
     */
    public ?ContextoDiagnostico $contexto = null;

    /**
     * Anexa o contexto de diagnóstico e devolve a própria exceção (fluente).
     */
    public function comContexto(ContextoDiagnostico $contexto): static
    {
        $this->contexto = $contexto;

        return $this;
    }
}
