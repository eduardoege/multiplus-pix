<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Support;

use FKRS\MultiplusPix\Exceptions\ValidacaoException;

/**
 * Conversão monetária entre centavos (interface pública do pacote) e o
 * formato exigido pela API Multiplus (reais com vírgula como separador
 * decimal, ex.: "10,90").
 *
 * Nunca usa float em cálculos monetários.
 */
final class DinheiroConverter
{
    /**
     * Converte centavos (inteiro positivo) para o formato "reais,centavos"
     * esperado pela API. Ex.: 1090 => "10,90"; 100 => "1,00"; 1 => "0,01".
     *
     * @throws ValidacaoException se o valor não for positivo.
     */
    public static function centavosParaReais(int $centavos): string
    {
        if ($centavos <= 0) {
            throw new ValidacaoException(
                "O valor da cobrança deve ser positivo (centavos informados: {$centavos})."
            );
        }

        $inteiro = intdiv($centavos, 100);
        $resto = $centavos % 100;

        return $inteiro.','.str_pad((string) $resto, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Converte um valor monetário textual retornado pela API para centavos.
     * Aceita vírgula ou ponto como separador decimal. Trata ponto como
     * separador de milhar quando a vírgula está presente.
     *
     * Retorna null se o formato for irreconhecível (para uso tolerante na
     * normalização de respostas, onde não se deve lançar exceção por um
     * campo monetário inesperado).
     */
    public static function reaisParaCentavos(string $valor): ?int
    {
        $v = trim($valor);
        if ($v === '') {
            return null;
        }

        $negativo = str_starts_with($v, '-');
        $v = (string) preg_replace('/[^0-9.,]/', '', $v);

        if ($v === '') {
            return null;
        }

        if (str_contains($v, ',')) {
            // Vírgula é o separador decimal; ponto vira separador de milhar.
            $v = str_replace('.', '', $v);
            $v = str_replace(',', '.', $v);
        }

        if (! preg_match('/^\d+(\.\d+)?$/', $v)) {
            return null;
        }

        [$parteInteira, $parteDecimal] = array_pad(explode('.', $v, 2), 2, '0');
        $parteDecimal = substr(str_pad($parteDecimal, 2, '0'), 0, 2);

        $centavos = ((int) $parteInteira) * 100 + (int) $parteDecimal;

        return $negativo ? -$centavos : $centavos;
    }
}
