# 05 — Status e Erros

## Status normalizado (`StatusCobranca`)

| Enum | API (`Status` / `StatusCode`) | Significado |
|------|-------------------------------|-------------|
| `PENDENTE` | PENDENTE / 77 | Aguardando pagamento |
| `PAGO` | APROVADO / 00 | Pagamento aprovado |
| `REMOVIDO` | DESFEITA / 86 | Cobrança removida |
| `ESTORNADO` | CANCELADA / 78 | Pagamento estornado |
| `REJEITADO` | NEGADA | Pagamento negado |
| `EXPIRADO` | (não documentado) | Reservado |
| `DESCONHECIDO` | qualquer outro / ausente | Não interpretável |

Regras:

- O **status original** (`$statusOriginal`, `$statusCode`) é sempre preservado ao lado do normalizado.
- `DESCONHECIDO` **nunca** é tratado como pago e **nunca** é status final (exige nova consulta).
- Uma falha HTTP/timeout **não** é interpretada como rejeição/cancelamento.

Helpers: `estaPaga()`, `estaPendente()`, `estaRemovida()`, `estaEstornada()`, `possuiStatusFinal()` (em `StatusCobranca` e em `RespostaCobranca`).

## Hierarquia de exceções

Todas estendem `MultiplusPixException` (que estende `RuntimeException`):

| Exceção | Quando |
|---------|--------|
| `ConfiguracaoInvalidaException` | Token/CNPJ/parceiro ausente ou inválido. |
| `AutenticacaoException` | Erro da API classificado como autenticação (melhor esforço). |
| `ValidacaoException` | Valor inválido na entrada, ou erro de validação da API. |
| `ComunicacaoException` | Falha de rede/HTTP não 2xx sem corpo interpretável. |
| `TimeoutException` (⊂ Comunicacao) | Timeout em operação de **leitura**. |
| `RespostaInesperadaException` | JSON malformado onde se esperava JSON. |
| `MultiplusApiException` | Erro de negócio `[ERRO]: ...` retornado pela API. |
| `UnsupportedOperationException` | Operação não suportada (ex.: estorno em Multiplus Pay). |
| `ResultadoIndeterminadoException` | Timeout/falha em operação de **escrita** — resultado incerto. |

`MultiplusApiException` carrega `mensagemProvedor`, `corpoBruto` e `statusHttp`.

## Tratamento de respostas

- **JSON** → decodificado e normalizado.
- **Texto puro** de sucesso (`SetRemoveVendaQrCode`) → interpretado (`transacao: X, status: 86`).
- **Texto `[ERRO]: ...`** → convertido em exceção tipada, preservando a mensagem do provedor.
- **JSON malformado** → `RespostaInesperadaException`.

## Política de retry (centralizada no `MultiplusHttpClient`)

Configuração padrão: `attempts = 3` (total, incluindo a inicial), `delay_ms = 500`.
Validada na construção (`attempts >= 1`, `delay_ms >= 0`) e configurável por
instância (`MULTIPLUS_PIX_RETRY_ATTEMPTS`, `MULTIPLUS_PIX_RETRY_DELAY_MS`, ou o
parâmetro `retry: new RetryConfig(...)` nos factory methods). A classificação
considera a **semântica** da operação, não o método HTTP (a API usa POST até em
consultas).

**Leitura (consulta)** — repetível em falhas transitórias:

- Falhas de conexão: DNS, conexão recusada, timeout.
- HTTP transitórios: 408, 429, 500, 502, 503, 504.
- Quando há `Retry-After` válido, o intervalo do servidor é respeitado (mesmo se
  maior que `delay_ms`).
- Para após o primeiro sucesso; não aguarda após a última tentativa; ao esgotar,
  lança a exceção correspondente.

**Escrita (cadastro, criação, remoção, estorno)** — repetível **apenas** quando
é comprovável que a tentativa anterior **não foi transmitida**:

- Seguro: falha de DNS (cURL 6) e conexão recusada (cURL 7).
- **Não** seguro: timeout (cURL 28), 5xx após envio, ou qualquer situação
  ambígua → `ResultadoIndeterminadoException`, **sem** retry.
- Nunca se considera genericamente toda `ConnectionException` como "não enviada".

**Erros definitivos** — nunca repetidos: autenticação, autorização, validação,
operação não suportada e erros de negócio `[ERRO]: ...`.

O bloqueio de estorno em Multiplus Pay ocorre **antes** de qualquer requisição.

A API **não** oferece chave de idempotência; o pacote **não** simula uma.

## Resultado da operação (`ResultadoOperacao`) e reconsulta

`RespostaCobranca` expõe, além do status, o campo `resultado`, que distingue o
que foi **solicitado** do que foi **confirmado**:

| Operação | `resultado` |
|----------|-------------|
| criarCobranca | `COBRANCA_CRIADA` |
| consultarCobranca (APROVADO) | `PAGAMENTO_CONFIRMADO` |
| consultarCobranca (DESFEITA) | `REMOCAO_CONFIRMADA` |
| consultarCobranca (CANCELADA) | `ESTORNO_CONFIRMADO` |
| removerCobranca | `REMOCAO_SOLICITADA` (+ `recomendaReconsulta = true`) |
| estornarCobranca | `ESTORNO_CONFIRMADO`/`ESTORNO_SOLICITADO` |

### Condição de concorrência na remoção

Entre a consulta de status e a chamada de remoção, o cliente pode pagar o PIX.
Uma consulta prévia **não elimina** essa corrida. Por isso:

- A remoção nunca é tratada como confirmação final isolada; um HTTP 200 não é
  interpretado como "removido".
- `removerCobranca()` retorna `recomendaReconsulta = true`. A aplicação deve
  **reconsultar** o estado final antes de concluir o ciclo.
- Uma resposta ambígua não altera artificialmente o status da cobrança.

## Diagnóstico das exceções

As exceções do cliente HTTP carregam um `ContextoDiagnostico` (via
`$e->contexto`), com: endpoint, operação, modalidade, nº de tentativas, código
HTTP, mensagem sanitizada do provedor, classificação da falha e indicação de
resultado indeterminado. **Nunca** contém token ou headers sensíveis — seguro
para log/telemetria pela aplicação.

## Proteção de credenciais

- O `token` nunca aparece em mensagens de exceção nem em `__debugInfo()` das configs (redigido como `***REDACTED***`).
- O pacote **não** registra logs (a decisão de log, sem credenciais, é do consumidor).
- Verificação SSL permanece **sempre habilitada**.
