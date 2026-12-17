<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Console;

final class ConsultarCobrancaCommand extends MultiplusPixCommand
{
    protected $signature = 'multiplus-pix:consultar-cobranca
        {codigo : Código da cobrança}
        {--modalidade=}';

    protected $description = 'Consulta o status de uma cobrança (GetInformacoesVendaQrCode). Operação de leitura.';

    public function handle(): int
    {
        $provider = $this->provider();
        $this->exibirContexto($provider);

        $resposta = $provider->consultarCobranca((string) $this->argument('codigo'));

        $this->exibirResposta($resposta->toArray());

        return self::SUCCESS;
    }
}
