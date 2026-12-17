<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Console;

final class DiagnosticoCommand extends MultiplusPixCommand
{
    protected $signature = 'multiplus-pix:diagnostico {--modalidade=}';

    protected $description = 'Exibe o diagnóstico de configuração do Multiplus PIX (sem expor credenciais). Não faz requisições.';

    public function handle(): int
    {
        $config = $this->laravel->make('config');

        $provider = $this->provider();

        $this->info('Diagnóstico Multiplus PIX');
        $this->exibirContexto($provider);

        $this->newLine();
        $this->table(['Parâmetro', 'Valor'], [
            ['base_url', (string) $config->get('multiplus-pix.base_url')],
            ['timeout', (string) $config->get('multiplus-pix.timeout')],
            ['connect_timeout', (string) $config->get('multiplus-pix.connect_timeout')],
            ['retry.attempts', (string) $config->get('multiplus-pix.retry.attempts')],
            ['retry.delay_ms', (string) $config->get('multiplus-pix.retry.delay_ms')],
            ['integrador', (string) $config->get('multiplus-pix.integrador')],
            ['suporta_remocao', $provider->suportaRemocao() ? 'sim' : 'não'],
            ['suporta_estorno', $provider->suportaEstorno() ? 'sim' : 'não'],
            ['suporta_link', $provider->suportaLinkPagamento() ? 'sim' : 'não'],
            ['link.parceiro', $config->get('multiplus-pix.link.parceiro') ? 'configurado' : 'ausente'],
        ]);

        return self::SUCCESS;
    }
}
