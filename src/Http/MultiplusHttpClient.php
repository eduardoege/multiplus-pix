<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Http;

use FKRS\MultiplusPix\Config\RetryConfig;
use FKRS\MultiplusPix\DTO\RespostaHttp;
use FKRS\MultiplusPix\Exceptions\AutenticacaoException;
use FKRS\MultiplusPix\Exceptions\ComunicacaoException;
use FKRS\MultiplusPix\Exceptions\MultiplusApiException;
use FKRS\MultiplusPix\Exceptions\MultiplusPixException;
use FKRS\MultiplusPix\Exceptions\RespostaInesperadaException;
use FKRS\MultiplusPix\Exceptions\ResultadoIndeterminadoException;
use FKRS\MultiplusPix\Exceptions\TimeoutException;
use FKRS\MultiplusPix\Exceptions\ValidacaoException;
use FKRS\MultiplusPix\Support\ContextoDiagnostico;
use FKRS\MultiplusPix\Support\Sleeper;
use FKRS\MultiplusPix\Support\UsleepSleeper;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Cliente HTTP compartilhado pelas duas modalidades, com POLÍTICA DE RETRY
 * CENTRALIZADA (não duplicada nos providers nem nos consumidores).
 *
 * Garantias de segurança/robustez:
 *  - Todas as operações são POST com parâmetros em HEADERS (sem corpo).
 *  - Verificação SSL sempre habilitada; redirecionamentos DESABILITADOS
 *    (evita envio de credenciais a hosts não autorizados).
 *  - Retry classificado pela SEMÂNTICA da operação (leitura × escrita), não
 *    pelo método HTTP (a API usa POST inclusive em consultas).
 *  - Escrita só é repetida quando é comprovável que a tentativa anterior NÃO
 *    foi transmitida (ex.: falha de DNS, conexão recusada). Caso contrário,
 *    o resultado é tratado como INDETERMINADO, sem retry.
 *  - Erros "[ERRO]: ..." e demais erros definitivos nunca são repetidos.
 *  - Nenhuma mensagem/contexto expõe token ou headers sensíveis.
 */
final class MultiplusHttpClient
{
    /** Status HTTP transitórios, elegíveis a retry em operações de leitura. */
    private const STATUS_TRANSITORIOS = [408, 429, 500, 502, 503, 504];

    private ?Factory $http;

    private readonly Sleeper $sleeper;

    public function __construct(
        private readonly string $baseUrl,
        private readonly int $timeout = 20,
        private readonly int $connectTimeout = 10,
        private readonly RetryConfig $retry = new RetryConfig,
        ?Factory $http = null,
        ?Sleeper $sleeper = null,
    ) {
        $this->http = $http;
        $this->sleeper = $sleeper ?? new UsleepSleeper;
    }

    /**
     * Executa uma requisição a um endpoint da API, aplicando a política de retry.
     *
     * @param  string  $endpoint  Ex.: 'SetVendaQrCode'.
     * @param  array<string,string>  $headers  Headers montados pelo provider.
     * @param  bool  $escrita  true para operações que alteram estado.
     * @param  string  $operacao  Rótulo de diagnóstico (ex.: 'criarCobranca').
     * @param  string  $modalidade  Rótulo de diagnóstico (ex.: 'multiplus_pay').
     *
     * @throws MultiplusPixException
     */
    public function requisitar(
        string $endpoint,
        array $headers,
        bool $escrita,
        string $operacao = '',
        string $modalidade = '',
    ): RespostaHttp {
        $url = rtrim($this->baseUrl, '/').'/'.ltrim($endpoint, '/');
        $headersNormalizados = $this->normalizarHeaders($headers);

        $max = $this->retry->tentativas;
        $tentativa = 0;

        while (true) {
            $tentativa++;

            try {
                $response = $this->novaRequisicao($headersNormalizados)->post($url);
            } catch (ConnectionException $e) {
                $antesDoEnvio = $this->conexaoAntesDoEnvio($e);

                // Escrita só pode ser repetida se comprovadamente não foi enviada.
                if ($escrita && ! $antesDoEnvio) {
                    throw (new ResultadoIndeterminadoException(
                        "Timeout/falha de rede em operação de escrita ({$endpoint}). "
                        .'O resultado é INDETERMINADO: a operação pode ter sido efetivada. '
                        .'Não repita automaticamente; consulte o estado da cobrança.',
                        0,
                        $e,
                    ))->comContexto($this->contexto(
                        $endpoint, $operacao, $modalidade, $tentativa,
                        null, null, 'indeterminado', true,
                    ));
                }

                if ($tentativa < $max) {
                    $this->sleeper->sleepMs($this->retry->intervaloMs);

                    continue;
                }

                // Tentativas esgotadas.
                if ($escrita) {
                    // Só chega aqui se TODAS as falhas foram antes do envio:
                    // é seguro afirmar que nada foi processado.
                    throw (new ComunicacaoException(
                        "Falha de conexão (antes do envio) ao chamar {$endpoint} após {$tentativa} tentativa(s).",
                        0,
                        $e,
                    ))->comContexto($this->contexto(
                        $endpoint, $operacao, $modalidade, $tentativa,
                        null, null, 'antes_envio_esgotado', false,
                    ));
                }

                throw (new TimeoutException(
                    "Timeout/falha de rede ao consultar {$endpoint} após {$tentativa} tentativa(s).",
                    0,
                    $e,
                ))->comContexto($this->contexto(
                    $endpoint, $operacao, $modalidade, $tentativa,
                    null, null, 'transitorio_esgotado', false,
                ));
            } catch (Throwable $e) {
                throw (new ComunicacaoException(
                    "Falha de comunicação ao chamar {$endpoint}.",
                    0,
                    $e,
                ))->comContexto($this->contexto(
                    $endpoint, $operacao, $modalidade, $tentativa,
                    null, null, 'erro_comunicacao', false,
                ));
            }

            $corpo = trim($response->body());
            $status = $response->status();

            // Erro de negócio da API: "[ERRO]: ...". Definitivo, sem retry.
            if ($this->ehCorpoDeErro($corpo)) {
                $this->lancarErroApi($corpo, $status, $endpoint, $operacao, $modalidade, $tentativa);
            }

            // Redirecionamento desabilitado: um 3xx é tratado como inesperado,
            // nunca seguido (proteção de credenciais).
            if ($status >= 300 && $status < 400) {
                throw (new ComunicacaoException(
                    "Redirecionamento HTTP {$status} não permitido em {$endpoint}."
                ))->comContexto($this->contexto(
                    $endpoint, $operacao, $modalidade, $tentativa,
                    $status, null, 'redirecionamento', false,
                ));
            }

            if ($response->successful()) {
                return new RespostaHttp(
                    statusHttp: $status,
                    corpo: $corpo,
                    json: $this->tentarDecodificarJson($corpo, $endpoint, $operacao, $modalidade, $tentativa),
                );
            }

            // HTTP >= 400.
            if ($this->statusTransitorio($status)) {
                if ($escrita) {
                    // Resposta transitória após o envio: resultado ambíguo.
                    throw (new ResultadoIndeterminadoException(
                        "Resposta HTTP {$status} ambígua em operação de escrita ({$endpoint}). "
                        .'O resultado é INDETERMINADO. Não repita automaticamente; consulte o estado.',
                    ))->comContexto($this->contexto(
                        $endpoint, $operacao, $modalidade, $tentativa,
                        $status, null, 'indeterminado', true,
                    ));
                }

                if ($tentativa < $max) {
                    $this->sleeper->sleepMs($this->intervaloComRetryAfter($response));

                    continue;
                }

                throw (new ComunicacaoException(
                    "Resposta HTTP {$status} transitória em {$endpoint} após {$tentativa} tentativa(s)."
                ))->comContexto($this->contexto(
                    $endpoint, $operacao, $modalidade, $tentativa,
                    $status, null, 'transitorio_esgotado', false,
                ));
            }

            // HTTP definitivo (não transitório): sem retry.
            $this->lancarErroHttpDefinitivo($status, $corpo, $endpoint, $operacao, $modalidade, $tentativa);
        }
    }

    // ---- Construção da requisição ----

    /**
     * @param  array<string,string>  $headers
     */
    private function novaRequisicao(array $headers): PendingRequest
    {
        return $this->factory()
            ->timeout($this->timeout)
            ->connectTimeout($this->connectTimeout)
            ->withOptions([
                'allow_redirects' => false, // não seguir redirects (proteção de credenciais)
                'verify' => true,           // verificação SSL sempre habilitada
            ])
            ->withHeaders($headers);
    }

    private function factory(): Factory
    {
        return $this->http ??= Http::getFacadeRoot();
    }

    /**
     * @param  array<string,string>  $headers
     * @return array<string,string>
     */
    private function normalizarHeaders(array $headers): array
    {
        $resultado = [];
        foreach ($headers as $nome => $valor) {
            if ($valor === '') {
                continue;
            }
            $resultado[$nome] = $valor;
        }

        return $resultado;
    }

    // ---- Classificação de falhas ----

    private function statusTransitorio(int $status): bool
    {
        return in_array($status, self::STATUS_TRANSITORIOS, true);
    }

    /**
     * Determina se a falha de conexão ocorreu COMPROVADAMENTE antes do envio
     * do payload (seguro para retry mesmo em escrita). Apenas falha de DNS e
     * conexão recusada se qualificam; timeouts são tratados como incertos.
     */
    private function conexaoAntesDoEnvio(ConnectionException $e): bool
    {
        $errno = $this->extrairCurlErrno($e);

        if ($errno !== null) {
            // 6 = CURLE_COULDNT_RESOLVE_HOST; 7 = CURLE_COULDNT_CONNECT (refused).
            // 28 = CURLE_OPERATION_TIMEDOUT => ambíguo, NÃO se qualifica.
            return in_array($errno, [6, 7], true);
        }

        $msg = mb_strtolower($e->getMessage());
        foreach ([
            'could not resolve',
            "couldn't resolve",
            'resolve host',
            'getaddrinfo',
            'name or service not known',
            'connection refused',
        ] as $termo) {
            if (str_contains($msg, $termo)) {
                return true;
            }
        }

        return false;
    }

    private function extrairCurlErrno(ConnectionException $e): ?int
    {
        if (preg_match('/curl error (\d+)/i', $e->getMessage(), $m) === 1) {
            return (int) $m[1];
        }

        $anterior = $e->getPrevious();
        if ($anterior instanceof ConnectException) {
            $ctx = $this->contextoDoHandler($anterior);
            if (isset($ctx['errno'])) {
                return (int) $ctx['errno'];
            }
        }

        return null;
    }

    /** @return array<string,mixed> */
    private function contextoDoHandler(Throwable $exception): array
    {
        // O método existe no Guzzle 7, mas não em todas as versões posteriores.
        if (! method_exists($exception, 'getHandlerContext')) {
            return [];
        }
        $contexto = $exception->getHandlerContext();

        return is_array($contexto) ? $contexto : [];
    }

    private function intervaloComRetryAfter(Response $response): int
    {
        $retryAfterMs = $this->retryAfterMs($response);

        if ($retryAfterMs === null) {
            return $this->retry->intervaloMs;
        }

        // Respeita o servidor mesmo quando superior ao intervalo configurado.
        return max($this->retry->intervaloMs, $retryAfterMs);
    }

    private function retryAfterMs(Response $response): ?int
    {
        $valor = trim($response->header('Retry-After'));

        if ($valor === '') {
            return null;
        }

        if (is_numeric($valor)) {
            return max(0, (int) $valor) * 1000;
        }

        $timestamp = strtotime($valor);
        if ($timestamp === false) {
            return null;
        }

        return max(0, $timestamp - time()) * 1000;
    }

    private function ehCorpoDeErro(string $corpo): bool
    {
        return str_starts_with(strtoupper($corpo), '[ERRO]');
    }

    /**
     * Classifica o erro textual "[ERRO]: ..." da API (melhor esforço — a API
     * não documenta códigos). Preserva a mensagem do provedor; nunca o token.
     */
    private function lancarErroApi(
        string $corpo,
        int $status,
        string $endpoint,
        string $operacao,
        string $modalidade,
        int $tentativa,
    ): never {
        $mensagem = trim((string) preg_replace('/^\[ERRO\]\s*:?\s*/i', '', $corpo));
        $minuscula = mb_strtolower($mensagem);

        $contem = static fn (string ...$termos): bool => array_reduce(
            $termos,
            fn (bool $acc, string $t): bool => $acc || str_contains($minuscula, $t),
            false,
        );

        if ($contem('token', 'autentic', 'autoriz', 'não autorizado', 'nao autorizado', 'credencial')) {
            throw (new AutenticacaoException($mensagem !== '' ? $mensagem : 'Falha de autenticação na Multiplus.'))
                ->comContexto($this->contexto($endpoint, $operacao, $modalidade, $tentativa, $status, $mensagem, 'autenticacao', false));
        }

        if ($contem('inválid', 'invalid', 'obrigat', 'não informad', 'nao informad', 'formato')) {
            throw (new ValidacaoException($mensagem !== '' ? $mensagem : 'Erro de validação reportado pela Multiplus.'))
                ->comContexto($this->contexto($endpoint, $operacao, $modalidade, $tentativa, $status, $mensagem, 'validacao', false));
        }

        throw (new MultiplusApiException(
            mensagem: $mensagem !== '' ? $mensagem : 'Erro reportado pela Multiplus.',
            mensagemProvedor: $mensagem,
            corpoBruto: $corpo,
            statusHttp: $status,
        ))->comContexto($this->contexto($endpoint, $operacao, $modalidade, $tentativa, $status, $mensagem, 'erro_negocio', false));
    }

    private function lancarErroHttpDefinitivo(
        int $status,
        string $corpo,
        string $endpoint,
        string $operacao,
        string $modalidade,
        int $tentativa,
    ): never {
        if ($status === 401 || $status === 403) {
            throw (new AutenticacaoException("Autenticação negada (HTTP {$status}) em {$endpoint}."))
                ->comContexto($this->contexto($endpoint, $operacao, $modalidade, $tentativa, $status, null, 'autenticacao', false));
        }

        if ($status === 400 || $status === 422) {
            throw (new ValidacaoException("Requisição inválida (HTTP {$status}) em {$endpoint}."))
                ->comContexto($this->contexto($endpoint, $operacao, $modalidade, $tentativa, $status, null, 'validacao', false));
        }

        throw (new ComunicacaoException("Resposta HTTP {$status} definitiva em {$endpoint}."))
            ->comContexto($this->contexto($endpoint, $operacao, $modalidade, $tentativa, $status, null, 'definitivo', false));
    }

    /**
     * @return array<string,mixed>|null
     */
    private function tentarDecodificarJson(
        string $corpo,
        string $endpoint,
        string $operacao,
        string $modalidade,
        int $tentativa,
    ): ?array {
        if ($corpo === '' || ($corpo[0] !== '{' && $corpo[0] !== '[')) {
            return null;
        }

        try {
            $decodificado = json_decode($corpo, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw (new RespostaInesperadaException('Resposta JSON malformada recebida da Multiplus.'))
                ->comContexto($this->contexto($endpoint, $operacao, $modalidade, $tentativa, null, null, 'resposta_inesperada', false));
        }

        return is_array($decodificado) ? $decodificado : null;
    }

    private function contexto(
        string $endpoint,
        string $operacao,
        string $modalidade,
        int $tentativas,
        ?int $statusHttp,
        ?string $codigoErroProvedor,
        string $classificacao,
        bool $resultadoIndeterminado,
    ): ContextoDiagnostico {
        return new ContextoDiagnostico(
            endpoint: $endpoint !== '' ? $endpoint : null,
            operacao: $operacao !== '' ? $operacao : null,
            modalidade: $modalidade !== '' ? $modalidade : null,
            tentativas: $tentativas,
            statusHttp: $statusHttp,
            codigoErroProvedor: $codigoErroProvedor,
            mensagemSanitizada: $codigoErroProvedor,
            classificacao: $classificacao,
            resultadoIndeterminado: $resultadoIndeterminado,
        );
    }
}
