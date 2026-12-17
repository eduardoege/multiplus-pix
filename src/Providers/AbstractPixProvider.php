<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Providers;

use FKRS\MultiplusPix\Contracts\PixProviderInterface;
use FKRS\MultiplusPix\DTO\CaixaData;
use FKRS\MultiplusPix\DTO\CobrancaData;
use FKRS\MultiplusPix\DTO\EmpresaData;
use FKRS\MultiplusPix\DTO\RespostaCadastro;
use FKRS\MultiplusPix\DTO\RespostaCobranca;
use FKRS\MultiplusPix\Exceptions\ConfiguracaoInvalidaException;
use FKRS\MultiplusPix\Exceptions\UnsupportedOperationException;
use FKRS\MultiplusPix\Http\MultiplusHttpClient;
use FKRS\MultiplusPix\Support\DinheiroConverter;
use FKRS\MultiplusPix\Support\Documento;
use FKRS\MultiplusPix\Support\RespostaNormalizer;

/**
 * Implementação comum às duas modalidades. As diferenças entre QRMultiplus e
 * Multiplus Pay residem apenas em:
 *   - headers de CNPJ (cnpj / cnpjec);
 *   - geração dos identificadores (lojaid/caixaid/nomecaixa);
 *   - suporte a estorno.
 *
 * Toda a lógica de operação, montagem de headers e normalização de respostas
 * é compartilhada aqui, evitando duplicação.
 */
abstract class AbstractPixProvider implements PixProviderInterface
{
    public function __construct(
        protected readonly MultiplusHttpClient $http,
    ) {}

    // ---- Pontos de extensão específicos de cada modalidade ----

    abstract protected function token(): string;

    abstract protected function cnpjEstabelecimento(): string;

    abstract protected function integrador(): string;

    abstract protected function parceiroLink(): ?string;

    abstract protected function linkBaseUrl(): string;

    /**
     * Headers de identificação do CNPJ específicos da modalidade.
     *
     * @return array<string,string>
     */
    abstract protected function cnpjHeaders(): array;

    abstract protected function lojaId(): string;

    abstract protected function caixaId(): string;

    abstract protected function nomeCaixa(): string;

    /**
     * Indica se nomecaixa/caixaid são derivados obrigatoriamente (Multiplus Pay)
     * e, portanto, não aceitam sobrescrita via CaixaData.
     */
    abstract protected function identificadoresFixos(): bool;

    // ---- Operações ----

    public function cadastrarEmpresa(EmpresaData $dados): RespostaCadastro
    {
        $headers = $this->headersBase();
        $headers['lojaid'] = $dados->lojaId ?? $this->lojaId();
        $headers['integrador'] = $dados->integrador ?? $this->integrador();

        if ($dados->latitude !== null) {
            $headers['latitude'] = $dados->latitude;
        }
        if ($dados->longitude !== null) {
            $headers['longitude'] = $dados->longitude;
        }
        if ($dados->horarios !== null) {
            $headers['horarios'] = $dados->horarios;
        }

        $resposta = $this->http->requisitar(
            'SetEmpresaQrCode',
            $headers,
            escrita: true,
            operacao: 'cadastrarEmpresa',
            modalidade: $this->modalidade()->value,
        );

        return RespostaNormalizer::cadastro($resposta->json, $resposta->corpo);
    }

    public function cadastrarCaixa(CaixaData $dados): RespostaCadastro
    {
        $headers = $this->headersBase();

        if ($this->identificadoresFixos()) {
            $headers['nomecaixa'] = $this->nomeCaixa();
            $headers['caixaid'] = $this->caixaId();
        } else {
            $headers['nomecaixa'] = $dados->nomeCaixa ?? $this->nomeCaixa();
            $headers['caixaid'] = $dados->caixaId ?? $this->caixaId();
        }

        $headers['integrador'] = $dados->integrador ?? $this->integrador();

        $resposta = $this->http->requisitar(
            'SetCaixaQrCode',
            $headers,
            escrita: true,
            operacao: 'cadastrarCaixa',
            modalidade: $this->modalidade()->value,
        );

        return RespostaNormalizer::cadastro($resposta->json, $resposta->corpo);
    }

    public function criarCobranca(CobrancaData $dados): RespostaCobranca
    {
        $headers = $this->headersBase();
        $headers['caixaid'] = ($this->identificadoresFixos() ? null : $dados->caixaId) ?? $this->caixaId();
        $headers['integrador'] = $dados->integrador ?? $this->integrador();
        $headers['valor'] = DinheiroConverter::centavosParaReais($dados->valorCentavos);

        if ($dados->mensagemPix !== null) {
            $headers['mensagempix'] = $dados->mensagemPix;
        }

        $resposta = $this->http->requisitar(
            'SetVendaQrCode',
            $headers,
            escrita: true,
            operacao: 'criarCobranca',
            modalidade: $this->modalidade()->value,
        );

        $cobranca = RespostaNormalizer::cobrancaDaCriacao($resposta->json, $resposta->corpo);

        if ($dados->gerarLinkPagamento
            && $cobranca->codigo !== null
            && $this->suportaLinkPagamento()
            && $this->parceiroLink() !== null) {
            $cobranca = $cobranca->comLinkPagamento($this->gerarLinkPagamento($cobranca->codigo));
        }

        return $cobranca;
    }

    public function consultarCobranca(string $codigo): RespostaCobranca
    {
        $headers = $this->headersBase();
        $headers['codigo'] = $codigo;

        // Consulta é leitura: retry em falhas transitórias habilitado no cliente.
        $resposta = $this->http->requisitar(
            'GetInformacoesVendaQrCode',
            $headers,
            escrita: false,
            operacao: 'consultarCobranca',
            modalidade: $this->modalidade()->value,
        );

        return RespostaNormalizer::cobrancaDaConsulta($resposta->json, $resposta->corpo);
    }

    public function removerCobranca(string $codigo): RespostaCobranca
    {
        if (! $this->suportaRemocao()) {
            throw new UnsupportedOperationException(
                "A modalidade {$this->modalidade()->rotulo()} não suporta remoção de cobrança."
            );
        }

        $headers = $this->headersBase();
        $headers['codigo'] = $codigo;

        $resposta = $this->http->requisitar(
            'SetRemoveVendaQrCode',
            $headers,
            escrita: true,
            operacao: 'removerCobranca',
            modalidade: $this->modalidade()->value,
        );

        return RespostaNormalizer::cobrancaDaRemocao($resposta->corpo);
    }

    public function estornarCobranca(string $codigo): RespostaCobranca
    {
        // IMPORTANTE: a verificação ocorre ANTES de qualquer requisição HTTP.
        if (! $this->suportaEstorno()) {
            throw new UnsupportedOperationException(
                "A modalidade {$this->modalidade()->rotulo()} não permite estorno de pagamentos aprovados. "
                .'Use removerCobranca() apenas para cobranças ainda pendentes.'
            );
        }

        $headers = $this->headersBase();
        $headers['codigo'] = $codigo;

        $resposta = $this->http->requisitar(
            'SetEstornaVendaQrCode',
            $headers,
            escrita: true,
            operacao: 'estornarCobranca',
            modalidade: $this->modalidade()->value,
        );

        return RespostaNormalizer::cobrancaDoEstorno($resposta->json, $resposta->corpo);
    }

    public function suportaRemocao(): bool
    {
        return true;
    }

    public function gerarLinkPagamento(string $codigo): string
    {
        // Bloqueia a geração em modalidades sem contrato de link documentado,
        // em vez de retornar um endereço presumido (ex.: Multiplus Pay).
        if (! $this->suportaLinkPagamento()) {
            throw new UnsupportedOperationException(
                'O link de pagamento não possui contrato documentado para a modalidade '
                ."{$this->modalidade()->rotulo()}. Geração bloqueada até confirmação da Multiplus Card."
            );
        }

        $parceiro = $this->parceiroLink();

        if ($parceiro === null || trim($parceiro) === '') {
            throw new ConfiguracaoInvalidaException(
                'Parceiro do link de pagamento não configurado (multiplus-pix.link.parceiro). '
                .'Esse identificador é fornecido pela Multiplus Card.'
            );
        }

        // hash = base64("<CNPJ do estabelecimento (dígitos)>:<codigo>").
        // A documentação define a composição; Base64 NÃO é mecanismo de segurança.
        $cnpj = Documento::apenasDigitos($this->cnpjEstabelecimento());
        $hash = base64_encode($cnpj.':'.$codigo);

        $base = rtrim($this->linkBaseUrl(), '/');

        return "{$base}/{$parceiro}/pix/{$hash}";
    }

    /**
     * Headers comuns a todas as operações: token + identificação de CNPJ.
     *
     * @return array<string,string>
     */
    protected function headersBase(): array
    {
        return array_merge(['token' => $this->token()], $this->cnpjHeaders());
    }

    protected function cnpjEstabelecimentoSanitizado(): string
    {
        return Documento::apenasAlfanumerico($this->cnpjEstabelecimento());
    }
}
