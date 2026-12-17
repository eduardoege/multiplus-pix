<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Console;

use FKRS\MultiplusPix\DTO\CobrancaData;

final class CriarCobrancaCommand extends MultiplusPixCommand
{
    protected $signature = 'multiplus-pix:criar-cobranca
        {valor-centavos : Valor em centavos (ex.: 1090 = R$ 10,90)}
        {--modalidade=}
        {--mensagem=}
        {--link : Tentar gerar o link de pagamento}
        {--force : Não solicitar confirmação}';

    protected $description = 'Cria uma cobrança PIX (SetVendaQrCode). ATENÇÃO: pode gerar uma COBRANÇA REAL.';

    public function handle(): int
    {
        $provider = $this->provider();
        $this->exibirContexto($provider);

        $centavos = (int) $this->argument('valor-centavos');
        if ($centavos <= 0) {
            $this->error('O valor em centavos deve ser um inteiro positivo.');

            return self::FAILURE;
        }

        $this->line('Valor: <info>R$ '.number_format($centavos / 100, 2, ',', '.').'</info>');

        if (! $this->confirmarEscrita('ATENÇÃO: esta operação pode gerar uma COBRANÇA PIX REAL no ambiente configurado.')) {
            $this->comment('Operação cancelada.');

            return self::SUCCESS;
        }

        $mensagem = $this->option('mensagem');

        $resposta = $provider->criarCobranca(new CobrancaData(
            valorCentavos: $centavos,
            mensagemPix: is_string($mensagem) && $mensagem !== '' ? $mensagem : null,
            gerarLinkPagamento: (bool) $this->option('link'),
        ));

        $this->exibirResposta($resposta->toArray());

        return self::SUCCESS;
    }
}
