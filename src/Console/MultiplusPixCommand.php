<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Console;

use FKRS\MultiplusPix\Contracts\PixProviderInterface;
use FKRS\MultiplusPix\MultiplusPixManager;
use Illuminate\Console\Command;

/**
 * Base dos comandos de homologação manual. Reutiliza exclusivamente a
 * interface pública da biblioteca.
 *
 * Regras de segurança (comuns a todos os comandos):
 *  - NUNCA exibem o token, nem o aceitam como argumento de linha de comando.
 *  - Credenciais vêm da configuração (config/multiplus-pix.php / env).
 *  - Operações que alteram estado exigem confirmação explícita.
 *  - Nenhum dado financeiro é persistido.
 */
abstract class MultiplusPixCommand extends Command
{
    protected function provider(): PixProviderInterface
    {
        /** @var MultiplusPixManager $manager */
        $manager = $this->laravel->make(MultiplusPixManager::class);

        $modalidade = $this->hasOption('modalidade') ? $this->option('modalidade') : null;

        return $manager->driver(is_string($modalidade) && $modalidade !== '' ? $modalidade : null);
    }

    /**
     * Exibe o contexto de forma segura (sem token e com CNPJ mascarado).
     */
    protected function exibirContexto(PixProviderInterface $provider): void
    {
        $this->line("Modalidade: <info>{$provider->modalidade()->rotulo()}</info>");
        $this->line('Estabelecimento (CNPJ): <info>'.$this->mascararCnpj($this->cnpjConfigurado()).'</info>');
        $this->line('Token: <info>'.($this->tokenConfigurado() ? 'configurado' : 'AUSENTE').'</info>');
    }

    protected function cnpjConfigurado(): string
    {
        return (string) ($this->laravel->make('config')->get('multiplus-pix.cnpj') ?? '');
    }

    protected function tokenConfigurado(): bool
    {
        $token = (string) ($this->laravel->make('config')->get('multiplus-pix.token') ?? '');

        return trim($token) !== '';
    }

    protected function mascararCnpj(string $cnpj): string
    {
        $limpo = preg_replace('/\s+/', '', $cnpj) ?? '';
        $tamanho = strlen($limpo);

        if ($tamanho <= 6) {
            return $limpo === '' ? '(não configurado)' : str_repeat('*', $tamanho);
        }

        return substr($limpo, 0, 2).str_repeat('*', $tamanho - 6).substr($limpo, -4);
    }

    /**
     * Confirmação obrigatória para operações que alteram estado. Pode ser
     * dispensada com --force (uso consciente em scripts controlados).
     */
    protected function confirmarEscrita(string $aviso): bool
    {
        $this->warn($aviso);

        if ((bool) $this->option('force')) {
            return true;
        }

        return $this->confirm('Deseja prosseguir com esta operação que ALTERA ESTADO?', false);
    }

    /**
     * @param  array<string,mixed>  $dados
     */
    protected function exibirResposta(array $dados): void
    {
        $this->line('<comment>Resposta (sanitizada):</comment>');
        $this->line((string) json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
