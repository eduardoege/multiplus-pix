# Changelog

Todas as mudanças relevantes deste pacote são documentadas aqui.
O formato segue [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/) e
versionamento [SemVer](https://semver.org/lang/pt-BR/).

## [0.1.2] — 2026-12-16

### Corrigido

- Detecção de contexto de conexão compatível com as versões do Guzzle utilizadas por Laravel 12 e 13, sem presumir a existência de `getHandlerContext`.

## [0.1.1] — 2026-12-16

### Corrigido

- Análise estática com as dependências Laravel 12: removida verificação redundante de método em `ConnectException`.
- CI concentra a validação em Laravel 12 e 13; instalação de Laravel 11 bloqueada pelas políticas de segurança do Composer, sem desabilitar a auditoria.

## [0.1.0] — 2026-12-16

### Adicionado

- Estrutura inicial do pacote `fkrs/multiplus-pix` (namespace `FKRS\MultiplusPix`).
- Service Provider, Facade `MultiplusPix` e `MultiplusPixManager` com package discovery.
- Modalidades `QrMultiplusProvider` e `MultiplusPayProvider` sobre `AbstractPixProvider`.
- Cliente HTTP compartilhado `MultiplusHttpClient` (timeouts, retry só em consulta, tradução de erros).
- Endpoints: `SetEmpresaQrCode`, `SetCaixaQrCode`, `SetVendaQrCode`, `GetInformacoesVendaQrCode`, `SetRemoveVendaQrCode`, `SetEstornaVendaQrCode`.
- DTOs tipados de entrada e saída; enums `Modalidade` e `StatusCobranca`.
- Conversão monetária em centavos sem float; geração de identificadores Multiplus Pay.
- Bloqueio de estorno em Multiplus Pay antes de qualquer requisição HTTP.
- Geração de link de checkout hospedado (`gerarLinkPagamento`).
- Hierarquia de exceções tipadas sob `MultiplusPixException`.
- Configuração publicável `config/multiplus-pix.php`.
- Suíte de testes com `Http::fake()` (47 testes) e documentação em `docs/`.

### Revisão técnica (preparação para homologação)

- Política de retry **centralizada** no `MultiplusHttpClient`: 3 tentativas/500 ms
  (`MULTIPLUS_PIX_RETRY_ATTEMPTS`/`_DELAY_MS`), classificação por semântica
  (leitura × escrita), transitórios HTTP (408/429/5xx), respeito a `Retry-After`,
  retry de escrita apenas quando comprovadamente não enviada, e `RetryConfig` validado.
- `Support\Sleeper`/`UsleepSleeper` (espera substituível nos testes).
- Redirecionamentos HTTP desabilitados e `verify = true` (proteção de credenciais).
- `ContextoDiagnostico` anexado às exceções (sem credenciais).
- `ResultadoOperacao` e `recomendaReconsulta` em `RespostaCobranca` (solicitado × confirmado;
  remoção sempre "solicitada" por causa da concorrência com o pagamento).
- `suportaLinkPagamento()` e bloqueio da geração de link em Multiplus Pay.
- Comandos Artisan de homologação (`multiplus-pix:*`), sem exposição de token.
- Ferramentas: PHPStan (larastan) nível 6, Laravel Pint, CI, scripts Composer.
- Documentos `07-plano-homologacao-real.md` e `08-code-review.md`.

### Pós-homologação real (QRMultiplus / GERENCIANET — 14/12/2026)

- Homologação real concluída (criação, pagamento de R$ 1,00, consulta `APROVADO/00`),
  registrada em `docs/01`, `docs/06`, `docs/07` — confirmada **apenas** para
  QRMultiplus/GERENCIANET.
- `RespostaCobranca`: novo campo `dataExpiracao` (`DateTimeImmutable`, de
  `DataExpiracaoTransacao`) com `possuiDataExpiracao()`, `estaExpirada()` e
  `segundosParaExpiracao()` (data de referência opcional); expiração temporal é
  distinta do status remoto.
- `RespostaCobranca`: novo campo `cnpjIntegrador` (de `CnpjIntegrador`, string,
  zeros preservados).
- `toArray()` passa a expor `data_expiracao`, `segundos_para_expiracao`,
  `expirada` e `cnpj_integrador`.
- EndToEndId: `pagamento_id` mantido; `end_to_end_id` continua `null` (sem
  inferência por formato); normalizador preparado para chave `EndToEndId` explícita.
- Testes: +14 cobrindo os novos campos e comportamentos.

### Pendente

- Confirmações de homologação listadas em `docs/06-homologacao.md` (CNPJ da Multiplus Pay, códigos de erro, sandbox, link em Multiplus Pay, entre outros).
