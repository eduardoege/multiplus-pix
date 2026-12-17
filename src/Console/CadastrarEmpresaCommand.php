<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Console;

use FKRS\MultiplusPix\DTO\EmpresaData;

final class CadastrarEmpresaCommand extends MultiplusPixCommand
{
    protected $signature = 'multiplus-pix:cadastrar-empresa
        {--modalidade=}
        {--latitude=}
        {--longitude=}
        {--lojaid=}
        {--integrador=}
        {--force : Não solicitar confirmação}';

    protected $description = 'Cadastra/atualiza o estabelecimento (SetEmpresaQrCode). Operação que altera estado.';

    public function handle(): int
    {
        $provider = $this->provider();
        $this->exibirContexto($provider);

        if (! $this->confirmarEscrita('Esta operação cadastra/atualiza o estabelecimento na Multiplus.')) {
            $this->comment('Operação cancelada.');

            return self::SUCCESS;
        }

        $resposta = $provider->cadastrarEmpresa(new EmpresaData(
            latitude: $this->opcao('latitude'),
            longitude: $this->opcao('longitude'),
            lojaId: $this->opcao('lojaid'),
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
