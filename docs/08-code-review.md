# 08 — Relatório de revisão técnica

Revisão da biblioteca `fkrs/multiplus-pix` para preparação de homologação.
Severidade: **P0** crítico · **P1** alto · **P2** médio · **P3** baixo.

Todas as correções abaixo foram aplicadas no código, preservando a interface
pública (mudanças aditivas; ver "Alterações na interface pública").

## P0 — Crítico

Nenhum defeito crítico pendente. A lógica central (mapeamento de status,
conversão monetária, isolamento multi-tenant, bloqueio de estorno Multiplus Pay)
foi auditada e está coberta por testes.

## P1 — Alto

### P1-1 — Retry de escrita podia arriscar duplicidade
- **Arquivo/método:** `Http/MultiplusHttpClient::requisitar()`.
- **Descrição:** a política precisava garantir que operações de escrita só sejam
  repetidas quando comprovadamente não transmitidas.
- **Evidência:** a API não oferece idempotência; um POST repetido em timeout pode
  duplicar a cobrança.
- **Impacto:** cobranças/estornos duplicados.
- **Correção:** retry de escrita apenas para falhas pré-envio (cURL 6 DNS, 7
  recusada). Timeout (cURL 28), 5xx após envio ou qualquer ambiguidade →
  `ResultadoIndeterminadoException`, sem retry.
- **Teste:** `RetryPolicyTest::test_retry_de_criacao_quando_comprovadamente_nao_houve_envio`,
  `::test_sem_retry_de_criacao_apos_timeout_indeterminado`,
  `::test_sem_retry_de_remocao_e_estorno_quando_indeterminado`.
- **Dependência de homologação:** idempotência/duplicidade não documentadas.

### P1-2 — Link de pagamento presumido para Multiplus Pay
- **Arquivo/método:** `Providers/AbstractPixProvider::gerarLinkPagamento()`.
- **Descrição:** o link era composto para ambas as modalidades, mas o contrato
  para Multiplus Pay não é documentado.
- **Impacto:** retorno de URL inválida/presumida.
- **Correção:** `suportaLinkPagamento()` (QRMultiplus `true`, Multiplus Pay
  `false`); geração bloqueada com `UnsupportedOperationException` quando não
  suportada; `criarCobranca(gerarLinkPagamento: true)` ignora o link quando não há contrato.
- **Teste:** `MultiplusPayProviderTest::test_nao_suporta_link_e_bloqueia_geracao`,
  `::test_criar_cobranca_com_pedido_de_link_nao_gera_link_presumido`.
- **Dependência de homologação:** confirmar link em Multiplus Pay.

### P1-3 — Remoção interpretada como confirmação final
- **Arquivo/método:** `Support/RespostaNormalizer::cobrancaDaRemocao()`.
- **Descrição:** entre a consulta e a remoção, o cliente pode pagar (corrida).
- **Impacto:** considerar como removida uma cobrança que foi paga.
- **Correção:** resultado `REMOCAO_SOLICITADA` + `recomendaReconsulta = true`;
  200 não é tratado isoladamente como remoção confirmada.
- **Teste:** `MultiplusPayProviderTest::test_remocao_recomenda_reconsulta`.
- **Dependência de homologação:** comportamento da remoção sobre cobrança aprovada.

## P2 — Médio

### P2-1 — Retry de consulta cobria apenas erros de conexão
- **Correção:** retry também para HTTP 408/429/500/502/503/504 e respeito a
  `Retry-After`. **Testes:** `RetryPolicyTest` cenários 2, 3, 4, 12.

### P2-2 — Redirecionamentos HTTP podiam encaminhar credenciais
- **Arquivo:** `MultiplusHttpClient::novaRequisicao()`.
- **Correção:** `allow_redirects = false` e `verify = true`; 3xx vira
  `ComunicacaoException`. Protege o token contra envio a host não autorizado.

### P2-3 — Exceções sem diagnóstico
- **Correção:** `ContextoDiagnostico` (endpoint, operação, modalidade, tentativas,
  HTTP, classificação, indeterminado) anexado às exceções, sem credenciais.
  **Teste:** `RetryPolicyTest::test_credenciais_nao_expostas_na_excecao_e_contexto`.

### P2-4 — DTO não distinguia solicitado × confirmado
- **Correção:** enum `ResultadoOperacao` em `RespostaCobranca::$resultado`.

## P3 — Baixo

### P3-1 — Chaves de retry e validação
- **Correção:** `retry.attempts`/`retry.delay_ms` (env `MULTIPLUS_PIX_RETRY_ATTEMPTS`/
  `_DELAY_MS`) com validação em `Config/RetryConfig`.

### P3-2 — Espera real nos testes de retry
- **Correção:** `Support/Sleeper` + `UsleepSleeper` (produção) e `FakeSleeper`
  (testes), evitando atrasos reais.

### P3-3 — Ferramentas de qualidade
- **Correção:** PHPStan (larastan) nível 6, Laravel Pint, workflow de CI,
  scripts Composer (`test`, `analyse`, `lint`, `format`).

## Resumo final

**Problemas encontrados e corrigidos:** P1 (3), P2 (4), P3 (3). Nenhum P0 pendente.

**Alterações na interface pública (aditivas):**
- Novo método `suportaLinkPagamento()` em `PixProviderInterface` e providers.
- Novos campos em `RespostaCobranca`: `resultado` (`ResultadoOperacao`) e
  `recomendaReconsulta`.
- `gerarLinkPagamento()` passa a poder lançar `UnsupportedOperationException`.
- Factory methods aceitam `retry: RetryConfig` opcional.
- Config: chaves de retry renomeadas (interno; sem consumidores ainda).

**Testes adicionados:** `RetryPolicyTest` (18 cenários), `MultiTenantAvancadoTest`
(3 empresas, PDV igual, worker), `ConsoleCommandsTest`, e casos de link/reconsulta.
Total da suíte: **72 testes, 189 asserções — OK**.

**Análise estática:** PHPStan nível 6 — **0 erros**. Pint (preset Laravel) — **sem
desvios**. `composer validate --strict` — válido. `composer audit` — sem advisories.

**Matriz de compatibilidade efetivamente validada:**

| Componente | Declarado | Executado neste ambiente |
|------------|-----------|--------------------------|
| PHP | ^8.2 | 8.5.4 |
| illuminate/support, illuminate/http | ^11 \| ^12 \| ^13 | 12.x |
| orchestra/testbench | ^9 \| ^10 \| ^11 | 11.x |
| phpunit/phpunit | ^10.5 \| ^11 \| ^12 | 12.x |

> Apenas PHP 8.5 + Illuminate 12 foi **executado** aqui. As demais combinações
> (Laravel 11 e 13; PHP 8.2–8.4) são declaradas por constraint e devem ser
> **verificadas pela CI** (`.github/workflows/tests.yml`) antes de anunciá-las
> como suportadas. O piso de PHP do Laravel 13 deve ser confirmado no release.

**Pendências de homologação:** ver [06-homologacao.md](06-homologacao.md) e
[07-plano-homologacao-real.md](07-plano-homologacao-real.md).

**Perguntas a encaminhar à Multiplus:**
1. Qual o CNPJ da Multiplus Pay (header `cnpj`)?
2. Há catálogo de códigos de erro e quais códigos HTTP são retornados?
3. Existe ambiente de sandbox/homologação?
4. O link de checkout é suportado em Multiplus Pay? Qual CNPJ compõe o hash?
5. A remoção rejeita cobranças aprovadas? Há idempotência/retry recomendado?
6. Limites de cobranças pendentes, validade/expiração do QR e vencimento?
7. A API retorna `endToEndId` e identificadores fiscais em algum endpoint?

**Prontidão para homologação real:** a biblioteca está **pronta para homologação
dirigida** (código estável, testes/estática/estilo verdes, comandos de apoio).
Não está pronta para **produção** até a confirmação das pendências acima e a
execução do roteiro de [07-plano-homologacao-real.md](07-plano-homologacao-real.md)
com credenciais reais.
