<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Support;

/**
 * Geração dos identificadores da modalidade Multiplus Pay, conforme o padrão
 * documentado. Todos os identificadores são preservados como string.
 *
 * Exemplo oficial (CNPJ do estabelecimento 12345678000195, PDV 099):
 *  - lojaid    = 000195            (últimos 6 caracteres do CNPJ)
 *  - caixaid   = 09912345678000195 (PDV com 3 dígitos + CNPJ)
 *  - nomecaixa = CAIXA 099|12345678000195
 */
final class IdentificadorGenerator
{
    /**
     * Últimos 6 caracteres do CNPJ do estabelecimento.
     */
    public static function lojaId(string $cnpjEstabelecimento): string
    {
        return Documento::ultimosCaracteres($cnpjEstabelecimento, 6);
    }

    /**
     * PDV normalizado para 3 dígitos. Valores com mais de 3 caracteres são
     * preservados integralmente (a documentação não define truncamento).
     */
    public static function pdvTresDigitos(string $pdv): string
    {
        $pdv = trim($pdv);

        return str_pad($pdv, 3, '0', STR_PAD_LEFT);
    }

    /**
     * PDV (3 dígitos) concatenado ao CNPJ do estabelecimento.
     */
    public static function caixaId(string $pdv, string $cnpjEstabelecimento): string
    {
        return self::pdvTresDigitos($pdv).$cnpjEstabelecimento;
    }

    /**
     * Padrão "CAIXA <PDV>|<CNPJEC>".
     */
    public static function nomeCaixa(string $pdv, string $cnpjEstabelecimento): string
    {
        return 'CAIXA '.self::pdvTresDigitos($pdv).'|'.$cnpjEstabelecimento;
    }
}
