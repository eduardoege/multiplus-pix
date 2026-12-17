<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Console;

use FKRS\MultiplusPix\DTO\CaixaData;

final class CadastrarCaixaCommand extends MultiplusPixCommand
{
    protected $signature = 'multiplus-pix:cadastrar-caixa
        {--modalidade=}
        {--nome=}
        {--caixaid=}
        {--integrador=}
        {--force : Não solicitar confirmação}';

    protected $description = 'Cadastra um caixa (SetCaixaQrCode). Operação que altera estado.';

    public function handle(): int
    {
        $provider = $this->provider();
        $this->exibirContexto($provider);

        if (! $this->confirmarEscrita('Esta operação cadastra um caixa na Multiplus.')) {
            $this->comment('Operação cancelada.');

            return self::SUCCESS;
        }

        $resposta = $provider->cadastrarCaixa(new CaixaData(
            nomeCaixa: $this->opcao('nome'),
            caixaId: $this->opcao('caixaid'),
            integrador: $this->opcao('integrador'),
        ));

        $this->exibirResposta($resposta->toArray());

        return self::SUCCESS;
    }

    private function opcao(string $nome): ?string
    {
        $valor = $this->option($nome);

        return is_string($valor) && $valor !== '' ? $valor : null;
    }
}
