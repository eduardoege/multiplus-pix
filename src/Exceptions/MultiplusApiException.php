<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Exceptions;

use Throwable;

/**
 * Erro de negócio retornado explicitamente pela API Multiplus, tipicamente
 * em corpo de texto iniciado por "[ERRO]: ...".
 *
 * Preserva a mensagem do provedor e o corpo bruto (já sanitizado — a API não
 * ecoa credenciais no corpo), sem jamais expor o token da requisição.
 */
class MultiplusApiException extends MultiplusPixException
{
    public function __construct(
        string $mensagem,
        public readonly string $mensagemProvedor = '',
        public readonly string $corpoBruto = '',
        public readonly ?int $statusHttp = null,
        ?Throwable $anterior = null,
    ) {
        parent::__construct($mensagem, 0, $anterior);
    }
}
