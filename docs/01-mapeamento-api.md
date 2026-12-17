# 01 — Mapeamento da API Multiplus Card (QRMultiplus / Multiplus Pay)

Levantamento dos contratos oficiais utilizados pelo pacote `fkrs/multiplus-pix`.

Fontes consultadas (docs.multipluscard.com.br, PT):

- `/qrmultiplus/introducao/`
- `/qrmultiplus/multipluspay/`
- `/qrmultiplus/configuracao/`
- `/qrmultiplus/criarcobranca/`
- `/qrmultiplus/consultarcobranca/`
- `/qrmultiplus/removercobranca/`
- `/qrmultiplus/cancelarcobranca/`
- `/qrmultiplus/psps/`
- `/qrmultiplus/historicorevisoes/`

> **Aviso:** a documentação oficial não traz corpo de requisição, códigos de erro, códigos HTTP, timeouts, webhooks, sandbox nem o valor concreto do CNPJ da Multiplus Pay. Esses pontos estão listados em [06-homologacao.md](06-homologacao.md) como pendências a confirmar. Nada foi presumido no código.

## Características gerais

| Item | Valor |
|------|-------|
| URL base | `https://api.multipluscard.com.br/api/VendasQrCode/` |
| Método HTTP | **POST** em todos os endpoints |
| Corpo da requisição | **Nenhum** — todos os parâmetros vão em **headers HTTP** |
| Content-Type | Não documentado; o pacote não força nenhum |
| Autenticação | Header `token` (fornecido pela Multiplus Card) |
| Nomes de headers | **minúsculos** (ex.: `token`, `cnpj`, `cnpjec`, `valor`, `codigo`) |
| Sucesso | JSON, **exceto** `SetRemoveVendaQrCode` (texto puro) |
| Erro | Texto puro iniciado por `"[ERRO]: "` (ex.: `[ERRO]: CNPJ inválido.`) |
| Rate limit | `GetInformacoesVendaQrCode`: intervalo de **2 segundos** entre chamadas |

### Valor monetário

- Enviado/recebido como **reais com vírgula decimal**: `"10,90"`, `"0,01"`, `"10,99"`.
- **Não** é em centavos. O ponto **não** é o separador decimal documentado.
- Máximo/mínimo e separador de milhar: não documentados.
- O pacote expõe **centavos (inteiro)** na interface pública e converte para esse formato internamente, sem usar float.

## Endpoints

Legenda: `*` obrigatório · `-` opcional.

### SetEmpresaQrCode — cadastro/atualização de estabelecimento

Headers (QRMultiplus): `token*`, `cnpj*`, `lojaid*`, `integrador*`, `latitude*`, `longitude*`, `horarios-`.

- `lojaid`: sugestão oficial = últimos 6 dígitos do CNPJ.
- `horarios`: formato `dia|hora inicio|hora fim¬` (separador `¬`).
- `latitude`/`longitude`: string com ponto decimal (ex.: `-23.550520`).

Resposta (JSON): `id`, `lojaid`.

### SetCaixaQrCode — cadastro de caixa

Headers (QRMultiplus): `token*`, `cnpj*`, `nomecaixa*`, `caixaid*`, `integrador*`.

Resposta (JSON): `id`, `lojaid`, `nomecaixa`, `caixaid`.

### SetVendaQrCode — criação de cobrança

Headers (QRMultiplus): `token*`, `cnpj*`, `caixaid*`, `integrador*`, `valor*`, `mensagempix-`.

- `mensagempix`: só funciona com Efí Bank.

Resposta (JSON): `codigo`, `controle`, `valor` (`"10,99"`), `qr_code` (PIX copia e cola / EMV).

> Não retorna status, endToEndId, data nem identificadores fiscais na criação. O campo do copia-e-cola chama-se `qr_code` (não `pixCopiaECola`/`qrcode`).

### GetInformacoesVendaQrCode — consulta de status

Headers: `token*`, `cnpj*`, `codigo*`.

Resposta (JSON, PascalCase): `Codigo`, `NSU`, `CodigoAutorizacao`, `DataHora` (`YYYY-MM-DD HH:MM:SS`), `Valor`, `StatusCode`, `PagamentoId`, `Status`, `Origem` (PSP), `CaixaId`.

### SetRemoveVendaQrCode — remoção de cobrança pendente

Headers: `token*`, `cnpj*`, `codigo*`.

Resposta (**texto puro**): `transacao: <numero>, status: 86`.

Finalidade documentada: evitar acúmulo de registros pendentes quando o cliente desiste do pagamento. **Não** é reembolso. Pré-condição de status não é documentada explicitamente.

### SetEstornaVendaQrCode — estorno de pagamento aprovado

Headers: `token*`, `cnpj*`, `codigo*`.

Resposta (JSON, mesmo formato da consulta): `Codigo`, `NSU`, `CodigoAutorizacao`, `DataHora`, `Valor`, `StatusCode` (`78`), `Status` (`CANCELADA`), `Origem`, `CaixaId`.

- Estorna uma transação **já aprovada**. Erro quando não aprovada: `[ERRO]: Transação não se encontra APROVADA.`
- **Indisponível em Multiplus Pay** (ver abaixo).

## Diferenças Multiplus Pay × QRMultiplus

A documentação ("O que muda") aplica a troca a **todas** as requisições:

| Header | QRMultiplus | Multiplus Pay |
|--------|-------------|---------------|
| `cnpj` | CNPJ do estabelecimento | **CNPJ da Multiplus Pay** |
| `cnpjec` | **não enviado** | CNPJ do estabelecimento |
| `lojaid` | últimos 6 dígitos do CNPJ | últimos 6 caracteres do **`cnpjec`** |
| `nomecaixa` | livre | padrão `CAIXA <PDV>|<CNPJEC>` |
| `caixaid` | livre | `<PDV 3 díg.>` + `<CNPJEC>` |
| Estorno | suportado¹ | **não suportado** |

¹ Sujeito a restrições do PSP contratado.

Exemplo oficial (CNPJ `12345678000195`, PDV `099`):

- `lojaid` = `000195`
- `caixaid` = `09912345678000195`
- `nomecaixa` = `CAIXA 099|12345678000195`

O **CNPJ da Multiplus Pay** (header `cnpj`) não tem valor concreto documentado — todos os exemplos usam o texto literal "CNPJ da Multiplus Pay". **Deve ser confirmado junto à Multiplus Card** e é configurável (`MULTIPLUS_PIX_CNPJ_PAY`).

## Status

| `Status` (texto) | `StatusCode` | Normalizado no pacote |
|------------------|--------------|-----------------------|
| APROVADO | 00 | `pago` |
| PENDENTE | 77 | `pendente` |
| CANCELADA | 78 | `estornado` |
| DESFEITA | 86 | `removido` |
| NEGADA | — | `rejeitado` |
| (outros/ausente) | (outros) | `desconhecido` |

"Expirado" e "Rejeitado" (além de NEGADA) não são documentados com códigos próprios.

## Link de pagamento (checkout hospedado)

Não é um endpoint de API, e sim uma **página de checkout hospedada** (adicionada na revisão de 30/11/2026):

```
https://portal.relatoriotef.com.br/{parceiro}/pix/{hash}
```

- `{parceiro}`: identificador de URL que o parceiro possui junto à Multiplus Card.
- `{hash}`: `base64("<CNPJ>:<codigo>")` com CNPJ **somente dígitos**. Ex.: `12345678000195:123456` → `MTIzNDU2NzgwMDAxOTU6MTIzNDU2`.
- **Base64 não é mecanismo de segurança/autorização** — apenas codificação.
- A página não exige login, faz polling enquanto pendente e exibe: aguardando pagamento / aprovado / indisponível.
- Para Multiplus Pay, a disponibilidade e qual CNPJ (estabelecimento ou Pay) compõe o hash **não estão documentados** (pendência).

## Lista de PSPs (header `integrador`)

`PIX` (padrão), `BB`, `GERENCIANET` (Efí), `BANRISUL`, `BRADESCO`, `CIELO`, `ITAU`, `MERCADOPAGO2`, `PAGGPIX`, `SANTANDER`, `SICOOB`, `SICREDI`, `STONE`, `VERDECARD` (QQPag).

## Inconsistências observadas na documentação

- `SetVendaQrCode`: exemplo envia `valor` `10,90` e a resposta mostra `10,99`.
- `SetCaixaQrCode`: `caixaid` `CX01` volta como `001`.
- `GetInformacoesVendaQrCode`: `codigo` `123456` na requisição, `Codigo` `999428888` na resposta.
- Página de Estorno com título de exemplo "Exemplo de Remoção de Cobrança" (copy-paste).
- Caixa do header do PSP: `INTEGRADOR` vs `integrador`. O pacote envia `integrador` (minúsculo).

## Classificação dos contratos (auditoria)

| Contrato | Classificação |
|----------|---------------|
| Base URL, método POST, parâmetros em headers | **Confirmado** |
| Headers por endpoint (QRMultiplus) | **Confirmado** |
| Troca de headers Multiplus Pay (`cnpj`/`cnpjec`) e identificadores derivados | **Confirmado** (formato) / **Dependente de homologação** (efeito real) |
| Valor em reais com vírgula | **Confirmado** |
| Status textual e StatusCode (APROVADO/00, etc.) | **Confirmado** (enumeração) |
| Corpo de erro `[ERRO]: ...` em texto | **Confirmado** (formato) / **Não documentado** (códigos/HTTP) |
| Resposta de criação (`codigo`, `controle`, `valor`, `qr_code`) | **Confirmado** (campos) / **Parcialmente** (`controle` sem semântica) |
| Estorno indisponível em Multiplus Pay | **Confirmado** |
| Pré-condição de status da remoção | **Não documentado** → tratado como "solicitada" + reconsulta |
| Link de checkout (URL + hash) QRMultiplus | **Parcialmente documentado** / **Dependente de homologação** |
| Link em Multiplus Pay | **Não documentado** → geração **bloqueada** no pacote |
| CNPJ da Multiplus Pay (valor) | **Não documentado** → configurável/obrigatório |
| `DataExpiracaoTransacao` e `CnpjIntegrador` na criação | **Confirmado em homologação** (QRMultiplus/GERENCIANET) → `data_expiracao`/`cnpj_integrador` |
| `PagamentoId` como EndToEndId | **Dependente de homologação** (formato compatível; sem confirmação oficial) |
| identificadores fiscais, limites, múltiplas cobranças | **Não documentado** → ver 06-homologacao.md |
| Timeouts, retry, idempotência, webhooks, sandbox | **Não documentado** → defaults conservadores do pacote |

## Homologação real confirmada — QRMultiplus / GERENCIANET (Efí)

Em 14/12/2026 foi concluída uma homologação real na modalidade **QRMultiplus** com
o PSP **GERENCIANET** (Efí): criação de cobrança, retorno do PIX copia e cola,
pagamento efetivo de R$ 1,00 e consulta retornando `APROVADO`/`00`.

> **Escopo:** confirmado **especificamente para QRMultiplus/GERENCIANET**. Não
> generalizar para outros PSPs nem para Multiplus Pay sem homologação própria.

Comportamentos confirmados:

- Criação (`SetVendaQrCode`) retorna `Codigo`, `Controle`, `Valor` (`"1,00"`),
  `Origem` (`GERENCIANET`), `qr_code` (copia e cola), e ainda:
  - `DataExpiracaoTransacao` (ex.: `2026-12-14 13:41:48`) — validade do QR, ~30 min
    neste caso (não assumir duração fixa). Mapeado para `data_expiracao`.
  - `CnpjIntegrador` (CNPJ do PSP integrador) — mapeado para `cnpj_integrador`.
- Consulta (`GetInformacoesVendaQrCode`) após pagamento retorna `Status=APROVADO`,
  `StatusCode=00`, `NSU`, `CodigoAutorizacao`, `PagamentoId`, `DataHora`,
  `Origem=GERENCIANET`, `CaixaId`, `CnpjIntegrador`. Valor pago confere.

Evidência sobre **EndToEndId**: o `PagamentoId` observado
(`E` + ISPB + data + sufixo, 32 caracteres) tem **formato compatível** com o
EndToEndId do PIX. Isso **não está confirmado** oficialmente para todos os
PSPs/modalidades, portanto o pacote mantém `pagamento_id` e deixa `end_to_end_id`
como `null` (só preenchido a partir de uma chave `EndToEndId` explícita). Ver
pendência em [06-homologacao.md](06-homologacao.md).

Fuso horário de `DataExpiracaoTransacao`/`DataHora`: **não documentado** pela
Multiplus. O pacote interpreta como horário de parede (sem conversão) e expõe
`estaExpirada()`/`segundosParaExpiracao()` com data de referência explícita.

## Múltiplas cobranças, validade e limites (auditoria)

A documentação oficial **não** especifica: número máximo de cobranças pendentes
por caixa ou por estabelecimento; prazo de validade/expiração do QR Code;
expiração automática; efeito da criação de uma nova cobrança sobre as anteriores;
janela de consulta de cobranças antigas; limites de requisição (além do intervalo
de 2 s entre consultas de status); necessidade de caixas exclusivos para cobranças
remotas; e configuração de vencimento. Todos esses pontos são **dependentes de
homologação real** (ver 06-homologacao.md e 07-plano-homologacao-real.md) e não
foram contornados com soluções artificiais.
