<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\DTO;

/**
 * Dados para cadastro/atualização de estabelecimento (SetEmpresaQrCode).
 *
 * latitude/longitude são strings com ponto decimal (ex.: "-23.550520").
 * Campos nulos usam os valores configurados na modalidade, quando aplicável.
 */
final readonly class EmpresaData
{
    /**
     * @param  string|null  $horarios  Horários no formato documentado "dia|hora inicio|hora fim¬".
     */
    public function __construct(
        public ?string $latitude = null,
        public ?string $longitude = null,
        public ?string $lojaId = null,
        public ?string $integrador = null,
        public ?string $horarios = null,
    ) {}
}
