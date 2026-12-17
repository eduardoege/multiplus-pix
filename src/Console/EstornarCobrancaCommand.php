<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Console;

use FKRS\MultiplusPix\Exceptions\UnsupportedOperationException;

final class EstornarCobrancaCommand extends MultiplusPixCommand
{
    protected $signature = 'multiplus-pix:estornar-cobranca
        {codigo : Código da cobrança}
        {--modalidade=}
        {--force : Não solicitar confirmação}';

    protected $description = 'Estorna um pagamento aprovado (SetEstornaVendaQrCode). Bloqueado em Multiplus Pay.';

    public function handle(): int
    {
        $provider = $this->provider();
        $this->exibirContexto($provider);

        if (! $provider->suportaEstorno()) {
            $this->error("A modalidade {$provider->modalidade()->rotulo()} NÃO permite estorno. Nenhuma requisição será enviada.");

            return self::FAILURE;
        }

        if (! $this->confirmarEscrita('Esta operação estorna um pagamento APROVADO.')) {
            $this->comment('Operação cancelada.');

            return self::SUCCESS;
        }

        try {
            $resposta = $provider->estornarCobranca((string) $this->argument('codigo'));
        } catch (UnsupportedOperationException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->exibirResposta($resposta->toArray());

        return self::SUCCESS;
    }
}
