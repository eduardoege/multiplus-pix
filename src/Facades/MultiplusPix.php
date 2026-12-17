<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Facades;

use FKRS\MultiplusPix\MultiplusPixManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \FKRS\MultiplusPix\Contracts\PixProviderInterface driver(?string $modalidade = null)
 * @method static \FKRS\MultiplusPix\Providers\MultiplusPayProvider multiplusPay(string $token, string $cnpj, string $cnpjPay, string $pdv = '001', ?string $integrador = null, ?string $parceiroLink = null, ?string $baseUrl = null)
 * @method static \FKRS\MultiplusPix\Providers\QrMultiplusProvider qrMultiplus(string $token, string $cnpj, string $caixaId, ?string $integrador = null, ?string $lojaId = null, ?string $nomeCaixa = null, ?string $parceiroLink = null, ?string $baseUrl = null)
 *
 * @see MultiplusPixManager
 */
final class MultiplusPix extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return MultiplusPixManager::class;
    }
}
