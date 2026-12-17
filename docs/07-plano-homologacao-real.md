# 07 — Plano de homologação real

Roteiro **manual** para validar a biblioteca contra a API real da Multiplus,
em ambiente controlado. **Não executar com credenciais reais nesta etapa.**

> **Status:** o fluxo QRMultiplus/GERENCIANET (passos 1–8 e 15) foi **executado e
> confirmado** em 14/12/2026 (ver [06-homologacao.md](06-homologacao.md)). Restam
> Multiplus Pay, estorno, link, e os passos de múltiplas cobranças/validade.

Pré-requisitos: credenciais de teste da Multiplus Card, CNPJ da Multiplus Pay
confirmado (para a modalidade Pay), e `parceiro` de link (para QRMultiplus).
Use os comandos Artisan de `docs/` (seção "Comandos") ou a interface pública.

> Toda operação que altera estado abaixo deve ser feita com valores simbólicos
> (ex.: R$ 0,01) e confirmada explicitamente. Registrar divergências frente a
> [01-mapeamento-api.md](01-mapeamento-api.md).

## Roteiro

1. **Validação de credenciais / diagnóstico**
   `php artisan multiplus-pix:diagnostico --modalidade=multiplus_pay`
   Conferir modalidade, CNPJ mascarado, token "configurado", suporte a
   remoção/estorno/link. Nenhuma requisição é feita.

2. **Cadastro do estabelecimento** (`SetEmpresaQrCode`)
   `multiplus-pix:cadastrar-empresa --latitude=.. --longitude=.. --force`
   Conferir `id` e `lojaid` retornados.

3. **Cadastro do caixa** (`SetCaixaQrCode`)
   `multiplus-pix:cadastrar-caixa --force`
   Em Multiplus Pay, conferir `caixaid`/`nomecaixa` derivados automaticamente.

4. **Criação de cobrança de baixo valor** (`SetVendaQrCode`)
   `multiplus-pix:criar-cobranca 1 --force`
   Guardar `codigo`; renderizar `qr_code` (copia e cola) para pagamento.

5. **Consulta antes do pagamento** (`GetInformacoesVendaQrCode`)
   `multiplus-pix:consultar-cobranca <codigo>`
   Esperado: `PENDENTE` / StatusCode `77`.

6. **Pagamento efetivo** — pagar o PIX com um aplicativo bancário real.

7. **Consulta após pagamento** — repetir o passo 5 (respeitar 2s entre
   consultas). Esperado: `APROVADO` / `00` → `estaPaga() == true`.

8. **Validação do valor confirmado** — conferir `valorCentavos` == valor pago.

9. **Remoção de cobrança não paga** (`SetRemoveVendaQrCode`)
   Criar nova cobrança, não pagar, e `multiplus-pix:remover-cobranca <codigo> --force`.
   Observar `recomendaReconsulta` e **reconsultar** o estado final.

10. **Estorno QRMultiplus** (quando suportado pelo PSP)
    Em uma cobrança **aprovada**: `multiplus-pix:estornar-cobranca <codigo> --modalidade=qrmultiplus --force`.
    Esperado: `CANCELADA` / `78`. Depois reconsultar.

11. **Bloqueio de estorno Multiplus Pay**
    `multiplus-pix:estornar-cobranca <codigo> --modalidade=multiplus_pay --force`
    Esperado: falha imediata, **sem** requisição HTTP.

12. **Múltiplas cobranças no mesmo caixa**
    Criar N cobranças seguidas no mesmo caixa e observar se todas ficam
    pendentes simultaneamente, o comportamento de expiração e se a criação de
    uma nova afeta as anteriores. (Pontos sem documentação — ver
    [03-concorrencia-e-limites](#) em 01/06.)

13. **Consulta após diferentes intervalos** — consultar cobranças após 1 min,
    10 min, 1 h, 24 h, para mapear validade/expiração do QR Code.

14. **Validação do link de pagamento** (QRMultiplus)
    `gerarLinkPagamento(<codigo>)` → abrir a URL, conferir estados
    (aguardando / aprovado / indisponível) e o comportamento após pagamento e
    após remoção.

15. **Dados para conciliação fiscal/financeira** — registrar quais campos
    vêm preenchidos (NSU, CodigoAutorizacao, PagamentoId, Origem/PSP, DataHora,
    e se há EndToEndId), para orientar NF-e/NFC-e e conciliação. Ver
    [08-code-review.md](08-code-review.md) e a seção fiscal.
    **Confirmado (QRMultiplus/GERENCIANET):** vêm `NSU`, `CodigoAutorizacao`,
    `PagamentoId`, `DataHora`, `Origem`, `CnpjIntegrador`; `PagamentoId` tem
    formato de EndToEndId (a confirmar). Ver [06-homologacao.md](06-homologacao.md).

## Registro de resultados

Para cada passo, anotar: entrada, resposta bruta (sanitizada), status/StatusCode,
tempo de resposta, divergências de formato/campos e qualquer erro `[ERRO]: ...`.
Consolidar as respostas em atualização de [01-mapeamento-api.md](01-mapeamento-api.md)
e [06-homologacao.md](06-homologacao.md).
