<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Console;

final class RemoverCobrancaCommand extends MultiplusPixCommand
{
    protected $signature = 'multiplus-pix:remover-cobranca
        {codigo : Código da cobrança}
        {--modalidade=}
        {--force : Não solicitar confirmação}';

    protected $description = 'Remove uma cobrança pendente (SetRemoveVendaQrCode). Operação que altera estado.';

    public function handle(): int
    {
        $provider = $this->provider();
        $this->exibirContexto($provider);

        if (! $this->confirmarEscrita('Esta operação remove uma cobrança pendente. Não é reembolso; recomenda-se reconsultar o estado final.')) {
            $this->comment('Operação cancelada.');

            return self::SUCCESS;
        }

        $resposta = $provider->removerCobranca((string) $this->argument('codigo'));

        $this->exibirResposta($resposta->toArray());

        if ($resposta->recomendaReconsulta) {
            $this->warn('Recomenda-se reconsultar a cobrança para confirmar o estado final (condição de concorrência com o pagamento).');
        }

        return self::SUCCESS;
    }
}
