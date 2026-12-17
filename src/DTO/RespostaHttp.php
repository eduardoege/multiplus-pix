<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\DTO;

/**
 * Resultado interno de uma requisição HTTP bem-sucedida (não é erro da API).
 * Encapsula o corpo bruto (texto) e o JSON decodificado, quando aplicável.
 *
 * Uso interno do pacote (entre MultiplusHttpClient e os providers).
 */
final readonly class RespostaHttp
{
    /**
     * @param  array<string,mixed>|null  $json
     */
    public function __construct(
        public int $statusHttp,
        public string $corpo,
        public ?array $json = null,
    ) {}
}
