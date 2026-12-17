<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Support;

/**
 * Normalização de documentos (CNPJ).
 *
 * Preparado para CNPJ alfanumérico: a forma "alfanumérica" remove apenas a
 * pontuação, preservando letras, dígitos e zeros à esquerda. NÃO declaramos
 * compatibilidade da API Multiplus com CNPJ alfanumérico — isso depende de
 * confirmação oficial (ver docs/06-homologacao.md).
 */
final class Documento
{
    /**
     * Remove pontuação de formatação (. / - e espaços), preservando
     * letras e dígitos. Seguro para CNPJ tradicional (resulta em dígitos)
     * e para CNPJ alfanumérico (preserva letras).
     */
    public static function apenasAlfanumerico(string $documento): string
    {
        return (string) preg_replace('/[^0-9A-Za-z]/', '', $documento);
    }

    /**
     * Mantém apenas dígitos. Usado onde a documentação é explícita quanto a
     * "somente números" (ex.: composição do hash do link de pagamento).
     */
    public static function apenasDigitos(string $documento): string
    {
        return (string) preg_replace('/\D/', '', $documento);
    }

    /**
     * Últimos N caracteres de um valor, preservando zeros à esquerda.
     */
    public static function ultimosCaracteres(string $valor, int $quantidade): string
    {
        if ($quantidade <= 0) {
            return '';
        }

        $tamanho = strlen($valor);
        if ($tamanho <= $quantidade) {
            return $valor;
        }

        return substr($valor, $tamanho - $quantidade);
    }
}
