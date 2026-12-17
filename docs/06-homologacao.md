# 06 — Homologação e pendências

Esta biblioteca foi construída **estritamente** sobre a documentação oficial. Os itens abaixo não estão documentados e devem ser **confirmados junto à Multiplus Card** antes do uso em produção. Nenhum deles foi presumido no código.

## Homologação real realizada (14/12/2026) — QRMultiplus / GERENCIANET

Concluída com sucesso na modalidade **QRMultiplus** com PSP **GERENCIANET** (Efí):
criação de cobrança, PIX copia e cola, pagamento efetivo de R$ 1,00 e consulta
`APROVADO`/`00` com valor conferido. Campos confirmados no retorno: `NSU`,
`CodigoAutorizacao`, `PagamentoId`, `DataHora`, `Origem`, `DataExpiracaoTransacao`,
`CnpjIntegrador`. Mapeados agora para `data_expiracao` e `cnpj_integrador`.

**Confirmado apenas para QRMultiplus/GERENCIANET** — não vale para outros PSPs
nem para Multiplus Pay sem homologação própria.

Itens resolvidos por esta homologação:

- Existe validade/expiração do QR, retornada na criação (`DataExpiracaoTransacao`);
  não assumir duração fixa de 30 min.
- O CNPJ do integrador (`CnpjIntegrador`) é retornado; uso fiscal depende de
  confirmação da sua semântica (o pacote não preenche NF-e/NFC-e).

## Pendências que exigem confirmação da Multiplus

1. **CNPJ da Multiplus Pay** (header `cnpj` na modalidade Multiplus Pay): não há valor concreto documentado (os exemplos usam o literal "CNPJ da Multiplus Pay"). Configurável via `MULTIPLUS_PIX_CNPJ_PAY`; sem ele, a modalidade lança `ConfiguracaoInvalidaException`.
2. **Códigos de erro e códigos HTTP**: a API retorna texto `[ERRO]: ...` sem catálogo de códigos nem status HTTP documentados. A classificação de erro (autenticação × validação × negócio) é feita em **melhor esforço** pela mensagem textual.
3. **Token**: formato, expiração e renovação não documentados.
4. **Timeouts e política de retry oficiais**: não documentados. Defaults do pacote: timeout 20s, connect 10s, retry só em consulta (2 tentativas).
5. **Idempotência / webhooks / callbacks**: não documentados/inexistentes.
6. **Ambiente de sandbox / URL de teste**: não documentado. Os testes usam `Http::fake()`, sem tráfego real.
7. **Significado de `controle`** (resposta de criação): não documentado; preservado como string.
8. **`endToEndId` vs `PagamentoId`**: na homologação QRMultiplus/GERENCIANET o `PagamentoId` teve formato compatível com o EndToEndId do PIX, mas isso **não está confirmado** para todos os PSPs/modalidades. O pacote mantém `pagamento_id` e deixa `end_to_end_id` `null` (sem inferência por formato); o normalizador já está preparado para mapear a partir de uma chave `EndToEndId` explícita quando a Multiplus confirmar. **Confirmar com a Multiplus** a semântica de `PagamentoId`.
9. **Fuso horário de `DataExpiracaoTransacao` e `DataHora`**: não documentado. O pacote interpreta como horário de parede (sem conversão) e compara com data de referência explícita. **Confirmar o fuso** para a contagem regressiva/expiração.
10. **Semântica fiscal de `CnpjIntegrador`**: retornado pela API; seu uso em documentos fiscais depende de confirmação. O pacote apenas o expõe (não preenche NF-e/NFC-e).
9. **PIX — valor**: separador de milhar, máximo e mínimo não documentados. O pacote valida apenas valor positivo e formata sem separador de milhar.
10. **Expiração do PIX / status "expirado" e "rejeitado"** além de `NEGADA`: não documentados.
11. **Link de pagamento em Multiplus Pay**: disponibilidade não confirmada; e não está documentado se o hash usa o CNPJ do estabelecimento ou o da Multiplus Pay. O pacote usa o CNPJ do **estabelecimento** (somente dígitos), conforme o texto da modalidade padrão.
12. **Remoção de cobrança já aprovada**: a documentação não define a pré-condição de status de `SetRemoveVendaQrCode`; comportamento sobre cobrança aprovada é indefinido.
13. **CNPJ alfanumérico**: o pacote preserva letras/zeros no saneamento, mas a API **não** declara suporte oficial a CNPJ alfanumérico. Não assumir compatibilidade sem confirmação.

## Decisões de implementação a validar na homologação dirigida

- Headers enviados por endpoint (ver [01-mapeamento-api.md](01-mapeamento-api.md)); em especial: **ausência de `cnpjec` no QRMultiplus** e **presença em todas as requisições Multiplus Pay**.
- Derivação de `lojaid`/`caixaid`/`nomecaixa` no Multiplus Pay conforme exemplo oficial.
- Uma cobrança recém-criada é tratada como `PENDENTE` (a criação não retorna status).
- Estorno bloqueado em Multiplus Pay **antes** de qualquer requisição HTTP.

## Roteiro de homologação dirigida sugerido

1. Confirmar credenciais e o CNPJ da Multiplus Pay em ambiente controlado.
2. `cadastrarEmpresa` e `cadastrarCaixa` nas duas modalidades; conferir `lojaid`/`caixaid` retornados.
3. `criarCobranca` de valor simbólico (ex.: R$ 0,01) e renderizar o `qr_code`.
4. `consultarCobranca` em pendente, aprovado e após remoção/estorno; conferir `Status`/`StatusCode`.
5. `removerCobranca` de cobrança pendente.
6. `estornarCobranca` em QRMultiplus (pagamento aprovado) e confirmar bloqueio em Multiplus Pay.
7. Validar o link de pagamento com o `parceiro` real.
8. Registrar divergências de formato/campos frente a este mapeamento.
