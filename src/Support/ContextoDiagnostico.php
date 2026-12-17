<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Support;

/**
 * Informações de diagnóstico anexadas às exceções do cliente HTTP.
 *
 * NUNCA contém token ou headers sensíveis — apenas metadados seguros para log
 * e telemetria pela aplicação consumidora.
 */
final readonly class ContextoDiagnostico
{
    public function __construct(
        public ?string $endpoint = null,
        public ?string $operacao = null,
        public ?string $modalidade = null,
        public int $tentativas = 0,
        public ?int $statusHttp = null,
        public ?string $codigoErroProvedor = null,
        public ?string $mensagemSanitizada = null,
        public ?string $classificacao = null,
        public bool $resultadoIndeterminado = false,
    ) {}

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'endpoint' => $this->endpoint,
            'operacao' => $this->operacao,
            'modalidade' => $this->modalidade,
            'tentativas' => $this->tentativas,
            'status_http' => $this->statusHttp,
            'codigo_erro_provedor' => $this->codigoErroProvedor,
            'mensagem_sanitizada' => $this->mensagemSanitizada,
            'classificacao' => $this->classificacao,
            'resultado_indeterminado' => $this->resultadoIndeterminado,
        ];
    }
}
