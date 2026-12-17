<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\DTO;

/**
 * Resultado de cadastro de estabelecimento (SetEmpresaQrCode) ou de caixa
 * (SetCaixaQrCode).
 */
final readonly class RespostaCadastro
{
    /**
     * @param  array<string,mixed>  $respostaOriginal
     */
    public function __construct(
        public ?string $id = null,
        public ?string $lojaId = null,
        public ?string $nomeCaixa = null,
        public ?string $caixaId = null,
        public array $respostaOriginal = [],
    ) {}

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'loja_id' => $this->lojaId,
            'nome_caixa' => $this->nomeCaixa,
            'caixa_id' => $this->caixaId,
            'resposta_original' => $this->respostaOriginal,
        ];
    }
}
