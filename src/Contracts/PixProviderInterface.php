<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Contracts;

use FKRS\MultiplusPix\DTO\CaixaData;
use FKRS\MultiplusPix\DTO\CobrancaData;
use FKRS\MultiplusPix\DTO\EmpresaData;
use FKRS\MultiplusPix\DTO\RespostaCadastro;
use FKRS\MultiplusPix\DTO\RespostaCobranca;
use FKRS\MultiplusPix\Enums\Modalidade;
use FKRS\MultiplusPix\Exceptions\ConfiguracaoInvalidaException;
use FKRS\MultiplusPix\Exceptions\UnsupportedOperationException;

/**
 * Contrato comum às modalidades QRMultiplus e Multiplus Pay.
 */
interface PixProviderInterface
{
    public function modalidade(): Modalidade;

    public function cadastrarEmpresa(EmpresaData $dados): RespostaCadastro;

    public function cadastrarCaixa(CaixaData $dados): RespostaCadastro;

    public function criarCobranca(CobrancaData $dados): RespostaCobranca;

    public function consultarCobranca(string $codigo): RespostaCobranca;

    public function removerCobranca(string $codigo): RespostaCobranca;

    /**
     * @throws UnsupportedOperationException
     *                                       quando a modalidade não suporta estorno (ex.: Multiplus Pay).
     *                                       Lançada ANTES de qualquer requisição HTTP.
     */
    public function estornarCobranca(string $codigo): RespostaCobranca;

    public function suportaRemocao(): bool;

    public function suportaEstorno(): bool;

    /**
     * Indica se a modalidade possui contrato de link de pagamento documentado.
     * Multiplus Pay: false (indisponível/sem documentação suficiente).
     */
    public function suportaLinkPagamento(): bool;

    /**
     * Compõe o link de checkout hospedado para pagamento remoto.
     *
     * @throws UnsupportedOperationException
     *                                       quando a modalidade não possui contrato de link documentado.
     * @throws ConfiguracaoInvalidaException
     *                                       quando o parceiro de link não está configurado.
     */
    public function gerarLinkPagamento(string $codigo): string;
}
