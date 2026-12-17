<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Support;

use DateTimeImmutable;
use FKRS\MultiplusPix\DTO\RespostaCadastro;
use FKRS\MultiplusPix\DTO\RespostaCobranca;
use FKRS\MultiplusPix\Enums\ResultadoOperacao;
use FKRS\MultiplusPix\Enums\StatusCobranca;

/**
 * Converte as respostas brutas da API Multiplus (que variam de formato por
 * endpoint) nos DTOs normalizados do pacote.
 *
 * Princípios:
 *  - Preservar sempre o status/corpo originais.
 *  - Nunca inventar identificadores financeiros ausentes (ficam null).
 *  - Nunca tratar status desconhecido como pago.
 */
final class RespostaNormalizer
{
    /**
     * Resposta de SetVendaQrCode (criação).
     * Campos observados: codigo, controle, valor ("10,99"), qr_code (copia e cola).
     * A criação não retorna status; uma cobrança recém-criada é, por definição,
     * uma cobrança pendente aguardando pagamento.
     *
     * @param  array<string,mixed>|null  $json
     */
    public static function cobrancaDaCriacao(?array $json, string $corpoBruto): RespostaCobranca
    {
        $json ??= [];

        $valor = self::primeiro($json, ['valor', 'Valor']);

        return new RespostaCobranca(
            status: StatusCobranca::PENDENTE,
            codigo: self::texto(self::primeiro($json, ['codigo', 'Codigo'])),
            controle: self::texto(self::primeiro($json, ['controle', 'Controle'])),
            valorCentavos: $valor !== null ? DinheiroConverter::reaisParaCentavos((string) $valor) : null,
            pixCopiaECola: self::texto(self::primeiro($json, ['qr_code', 'qrcode', 'qrCode', 'pixCopiaECola'])),
            statusOriginal: null,
            dataExpiracao: self::parseData(self::primeiro($json, ['DataExpiracaoTransacao', 'dataExpiracao', 'data_expiracao'])),
            cnpjIntegrador: self::texto(self::primeiro($json, ['CnpjIntegrador', 'cnpjIntegrador', 'cnpj_integrador'])),
            resultado: ResultadoOperacao::COBRANCA_CRIADA,
            respostaOriginal: $json,
        );
    }

    /**
     * Resposta de GetInformacoesVendaQrCode (consulta) e de SetEstornaVendaQrCode,
     * que compartilham o mesmo formato (PascalCase).
     *
     * @param  array<string,mixed>|null  $json
     */
    public static function cobrancaDaConsulta(?array $json, string $corpoBruto): RespostaCobranca
    {
        $json ??= [];

        $statusOriginal = self::texto(self::primeiro($json, ['Status', 'status']));
        $statusCode = self::texto(self::primeiro($json, ['StatusCode', 'statusCode', 'status_code']));
        $valor = self::primeiro($json, ['Valor', 'valor']);
        $status = StatusCobranca::fromApi($statusOriginal, $statusCode);

        return new RespostaCobranca(
            status: $status,
            codigo: self::texto(self::primeiro($json, ['Codigo', 'codigo'])),
            valorCentavos: $valor !== null ? DinheiroConverter::reaisParaCentavos((string) $valor) : null,
            statusOriginal: $statusOriginal,
            statusCode: $statusCode,
            nsu: self::texto(self::primeiro($json, ['NSU', 'nsu'])),
            codigoAutorizacao: self::texto(self::primeiro($json, ['CodigoAutorizacao', 'codigoAutorizacao'])),
            pagamentoId: self::texto(self::primeiro($json, ['PagamentoId', 'pagamentoId'])),
            endToEndId: self::texto(self::primeiro($json, ['EndToEndId', 'endToEndId', 'e2eid'])),
            dataPagamento: self::texto(self::primeiro($json, ['DataHora', 'dataHora', 'DataPagamento'])),
            origemPsp: self::texto(self::primeiro($json, ['Origem', 'origem', 'PSP'])),
            caixaId: self::texto(self::primeiro($json, ['CaixaId', 'caixaId'])),
            dataExpiracao: self::parseData(self::primeiro($json, ['DataExpiracaoTransacao', 'dataExpiracao', 'data_expiracao'])),
            cnpjIntegrador: self::texto(self::primeiro($json, ['CnpjIntegrador', 'cnpjIntegrador', 'cnpj_integrador'])),
            resultado: self::resultadoDaConsulta($status),
            respostaOriginal: $json,
        );
    }

    /**
     * Resposta de SetEstornaVendaQrCode (mesmo formato da consulta), com o
     * resultado da operação ajustado para o estorno.
     *
     * @param  array<string,mixed>|null  $json
     */
    public static function cobrancaDoEstorno(?array $json, string $corpoBruto): RespostaCobranca
    {
        $base = self::cobrancaDaConsulta($json, $corpoBruto);

        $resultado = $base->status->estaEstornada()
            ? ResultadoOperacao::ESTORNO_CONFIRMADO
            : ResultadoOperacao::ESTORNO_SOLICITADO;

        return new RespostaCobranca(
            status: $base->status,
            codigo: $base->codigo,
            valorCentavos: $base->valorCentavos,
            statusOriginal: $base->statusOriginal,
            statusCode: $base->statusCode,
            nsu: $base->nsu,
            codigoAutorizacao: $base->codigoAutorizacao,
            pagamentoId: $base->pagamentoId,
            endToEndId: $base->endToEndId,
            dataPagamento: $base->dataPagamento,
            origemPsp: $base->origemPsp,
            caixaId: $base->caixaId,
            dataExpiracao: $base->dataExpiracao,
            cnpjIntegrador: $base->cnpjIntegrador,
            resultado: $resultado,
            respostaOriginal: $base->respostaOriginal,
        );
    }

    private static function resultadoDaConsulta(StatusCobranca $status): ?ResultadoOperacao
    {
        return match ($status) {
            StatusCobranca::PAGO => ResultadoOperacao::PAGAMENTO_CONFIRMADO,
            StatusCobranca::REMOVIDO => ResultadoOperacao::REMOCAO_CONFIRMADA,
            StatusCobranca::ESTORNADO => ResultadoOperacao::ESTORNO_CONFIRMADO,
            default => null,
        };
    }

    /**
     * Resposta de SetRemoveVendaQrCode (texto puro):
     * "transacao: 123456789, status: 86".
     */
    public static function cobrancaDaRemocao(string $corpoBruto): RespostaCobranca
    {
        $codigo = null;
        $statusCode = null;

        if (preg_match('/transacao\s*:\s*([0-9A-Za-z-]+)/i', $corpoBruto, $m)) {
            $codigo = $m[1];
        }
        if (preg_match('/status\s*:\s*([0-9A-Za-z-]+)/i', $corpoBruto, $m)) {
            $statusCode = $m[1];
        }

        // A remoção é tratada como SOLICITADA (nunca confirmada isoladamente):
        // entre a consulta e a remoção o cliente pode ter pago. A aplicação
        // deve reconsultar o estado final. Ver docs/05-status-e-erros.md.
        return new RespostaCobranca(
            status: StatusCobranca::fromApi(null, $statusCode ?? '86'),
            codigo: $codigo,
            statusOriginal: trim($corpoBruto),
            statusCode: $statusCode,
            resultado: ResultadoOperacao::REMOCAO_SOLICITADA,
            recomendaReconsulta: true,
            respostaOriginal: ['raw' => trim($corpoBruto)],
        );
    }

    /**
     * Resposta de SetEmpresaQrCode / SetCaixaQrCode.
     *
     * @param  array<string,mixed>|null  $json
     */
    public static function cadastro(?array $json, string $corpoBruto): RespostaCadastro
    {
        $json ??= [];

        return new RespostaCadastro(
            id: self::texto(self::primeiro($json, ['id', 'Id', 'ID'])),
            lojaId: self::texto(self::primeiro($json, ['lojaid', 'lojaId', 'LojaId'])),
            nomeCaixa: self::texto(self::primeiro($json, ['nomecaixa', 'nomeCaixa', 'NomeCaixa'])),
            caixaId: self::texto(self::primeiro($json, ['caixaid', 'caixaId', 'CaixaId'])),
            respostaOriginal: $json,
        );
    }

    /**
     * Retorna o primeiro valor presente dentre as chaves informadas.
     *
     * @param  array<string,mixed>  $json
     * @param  array<int,string>  $chaves
     */
    private static function primeiro(array $json, array $chaves): mixed
    {
        foreach ($chaves as $chave) {
            if (array_key_exists($chave, $json) && $json[$chave] !== null && $json[$chave] !== '') {
                return $json[$chave];
            }
        }

        return null;
    }

    /**
     * Converte uma data textual "Y-m-d H:i:s" da API em DateTimeImmutable.
     *
     * Retorna null quando ausente ou inválida (datas inválidas NÃO são
     * inventadas). Não aplica conversão de fuso: a API não documenta o fuso,
     * então o valor é o horário de parede retornado (ver RespostaCobranca).
     *
     * NOTA EndToEndId: na homologação QRMultiplus/GERENCIANET observou-se que
     * `PagamentoId` tem formato compatível com EndToEndId do PIX. Enquanto a
     * Multiplus não confirmar essa semântica para todos os PSPs/modalidades,
     * NÃO mapeamos `PagamentoId` para `endToEndId` apenas pelo formato: o
     * endToEndId só é preenchido a partir de uma chave `EndToEndId` explícita.
     */
    private static function parseData(mixed $valor): ?DateTimeImmutable
    {
        if (! is_string($valor) || trim($valor) === '') {
            return null;
        }

        $data = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', trim($valor));
        $erros = DateTimeImmutable::getLastErrors();

        if ($data === false || ($erros !== false && ($erros['warning_count'] > 0 || $erros['error_count'] > 0))) {
            return null;
        }

        return $data;
    }

    private static function texto(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        if (is_bool($valor)) {
            return $valor ? 'true' : 'false';
        }

        if (is_scalar($valor)) {
            return (string) $valor;
        }

        return null;
    }
}
