<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix;

use FKRS\MultiplusPix\Console\CadastrarCaixaCommand;
use FKRS\MultiplusPix\Console\CadastrarEmpresaCommand;
use FKRS\MultiplusPix\Console\ConsultarCobrancaCommand;
use FKRS\MultiplusPix\Console\CriarCobrancaCommand;
use FKRS\MultiplusPix\Console\DiagnosticoCommand;
use FKRS\MultiplusPix\Console\EstornarCobrancaCommand;
use FKRS\MultiplusPix\Console\RemoverCobrancaCommand;
use FKRS\MultiplusPix\Support\Sleeper;
use FKRS\MultiplusPix\Support\UsleepSleeper;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class MultiplusPixServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/multiplus-pix.php', 'multiplus-pix');

        $this->app->bind(Sleeper::class, UsleepSleeper::class);

        $this->app->singleton(MultiplusPixManager::class, function (Application $app): MultiplusPixManager {
            /** @var array<string,mixed> $config */
            $config = $app->make('config')->get('multiplus-pix', []);

            // http = null: o cliente usará a instância do HTTP Factory do Laravel
            // (compartilhada com o facade Http), garantindo compatibilidade com
            // Http::fake() e sem manter estado de autenticação global.
            return new MultiplusPixManager($config, null, $app->make(Sleeper::class));
        });

        $this->app->alias(MultiplusPixManager::class, 'multiplus-pix');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/multiplus-pix.php' => $this->app->configPath('multiplus-pix.php'),
            ], 'multiplus-pix-config');

            $this->commands([
                DiagnosticoCommand::class,
                CadastrarEmpresaCommand::class,
                CadastrarCaixaCommand::class,
                CriarCobrancaCommand::class,
                ConsultarCobrancaCommand::class,
                RemoverCobrancaCommand::class,
                EstornarCobrancaCommand::class,
            ]);
        }
    }

    /**
     * @return array<int,string>
     */
    public function provides(): array
    {
        return [MultiplusPixManager::class, 'multiplus-pix'];
    }
}
