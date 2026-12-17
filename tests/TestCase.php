<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Tests;

use FKRS\MultiplusPix\MultiplusPixManager;
use FKRS\MultiplusPix\MultiplusPixServiceProvider;
use FKRS\MultiplusPix\Tests\Support\FakeSleeper;
use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * Manager construído com um Sleeper simulado, para testar retry sem
     * atrasos reais. Reusa a configuração padrão do app de teste.
     */
    protected function managerComSleeper(FakeSleeper $sleeper): MultiplusPixManager
    {
        return new MultiplusPixManager(config('multiplus-pix'), null, $sleeper);
    }

    /**
     * @param  Application  $app
     * @return array<int,class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [MultiplusPixServiceProvider::class];
    }

    /**
     * Configuração padrão usada pela maioria dos testes.
     *
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('multiplus-pix', [
            'provider' => 'multiplus_pay',
            'base_url' => 'https://api.multipluscard.com.br/api/VendasQrCode',
            'timeout' => 20,
            'connect_timeout' => 10,
            'retry' => [
                'attempts' => 3,
                'delay_ms' => 500,
            ],
            'token' => 'TESTE_TOKEN_PADRAO',
            'cnpj' => '12345678000195',
            'integrador' => 'PIX',
            'link' => [
                'base_url' => 'https://portal.relatoriotef.com.br',
                'parceiro' => 'meuparceiro',
            ],
            'multiplus_pay' => [
                'cnpj_pay' => '99999999000199',
                'pdv' => '099',
            ],
            'qrmultiplus' => [
                'loja_id' => null,
                'caixa_id' => 'CX01',
                'nome_caixa' => 'CaixaPrincipal',
                'latitude' => '-23.550520',
                'longitude' => '-46.633308',
            ],
        ]);
    }
}
