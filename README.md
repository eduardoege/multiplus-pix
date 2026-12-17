# fkrs/multiplus-pix

Integração PIX com as soluções **QRMultiplus** e **Multiplus Pay** da Multiplus Card, para **Laravel 11, 12 e 13**.

Pacote independente, sem regras de negócio dos consumidores. A persistência, a conciliação e a baixa de pagamentos são responsabilidade da aplicação.

O CI verifica Laravel 12 e 13. A compatibilidade com Laravel 11 é legada: sua instalação no CI foi bloqueada pelos avisos de segurança do Composer, e os bloqueios de auditoria não são desativados para instalar essa versão.

## Instalação

Publicação inicial: [GitHub — eduardoege/multiplus-pix](https://github.com/eduardoege/multiplus-pix).
Enquanto o pacote não estiver registrado no Packagist, adicione o repositório VCS:

```bash
composer config repositories.multiplus-pix vcs https://github.com/eduardoege/multiplus-pix
composer require fkrs/multiplus-pix:^0.1
```

Após registro no Packagist, a instalação direta será:

```bash
composer require fkrs/multiplus-pix
php artisan vendor:publish --tag=multiplus-pix-config
```

Service Provider e Facade (`MultiplusPix`) via package discovery.

## Uso rápido

```php
use FKRS\MultiplusPix\Facades\MultiplusPix;
use FKRS\MultiplusPix\DTO\CobrancaData;

$pix = MultiplusPix::driver('multiplus_pay');

// Valores SEMPRE em centavos (1090 = R$ 10,90)
$cobranca = $pix->criarCobranca(new CobrancaData(valorCentavos: 1090));

$cobranca->codigo;         // identificador para consulta/remoção
$cobranca->pixCopiaECola;  // EMV para renderizar o QR Code
$cobranca->status;         // StatusCobranca::PENDENTE

$status = $pix->consultarCobranca($cobranca->codigo);
if ($status->estaPaga()) {
    // baixa do pagamento (na sua aplicação)
}
```

### Configuração dinâmica (multi-tenant)

```php
$pix = MultiplusPix::multiplusPay(token: $t, cnpj: $c, cnpjPay: $p, pdv: '001');
$pix = MultiplusPix::qrMultiplus(token: $t, cnpj: $c, caixaId: $cx);
```

## Modalidades

| | QRMultiplus | Multiplus Pay |
|---|---|---|
| Header `cnpj` | estabelecimento | **Multiplus Pay** |
| Header `cnpjec` | — | estabelecimento |
| Identificadores | configuráveis | derivados automaticamente |
| `suportaEstorno()` | `true`¹ | **`false`** |
| `suportaRemocao()` | `true` | `true` |
| `suportaLinkPagamento()` | `true` | **`false`** |

¹ Sujeito a restrições do PSP contratado.

> **Multiplus Pay não permite estorno.** Chamar `estornarCobranca()` lança `UnsupportedOperationException` **antes** de qualquer requisição HTTP. Para cobranças pendentes, use `removerCobranca()` (que **não** é reembolso).

> **Multiplus Pay não permite estorno nem link.** `estornarCobranca()` e
> `gerarLinkPagamento()` lançam `UnsupportedOperationException` **antes** de
> qualquer HTTP. Para cobranças pendentes use `removerCobranca()` (que **não** é
> reembolso e retorna `recomendaReconsulta = true`).

## Interface pública

`cadastrarEmpresa` · `cadastrarCaixa` · `criarCobranca` · `consultarCobranca` · `removerCobranca` · `estornarCobranca` · `suportaRemocao` · `suportaEstorno` · `suportaLinkPagamento` · `gerarLinkPagamento`

`RespostaCobranca` expõe `status` (normalizado) + `statusOriginal`/`statusCode`,
`resultado` (`ResultadoOperacao`: solicitado × confirmado) e `recomendaReconsulta`.

## Política de retry (centralizada)

Padrão: 3 tentativas no total, 500 ms entre elas (`MULTIPLUS_PIX_RETRY_ATTEMPTS`,
`MULTIPLUS_PIX_RETRY_DELAY_MS`).

- **Leitura (consulta):** repete em falhas transitórias (DNS, conexão, timeout,
  408/429/500/502/503/504), respeitando `Retry-After`.
- **Escrita:** só repete quando comprovadamente **não enviada** (DNS, conexão
  recusada). Timeout/5xx ambíguo → `ResultadoIndeterminadoException`, sem retry —
  a aplicação deve **consultar** o estado, nunca recriar cegamente.

Ver [docs/05-status-e-erros.md](docs/05-status-e-erros.md).

## Comandos Artisan (homologação)

`multiplus-pix:diagnostico` · `:cadastrar-empresa` · `:cadastrar-caixa` ·
`:criar-cobranca` · `:consultar-cobranca` · `:remover-cobranca` ·
`:estornar-cobranca`. Não exibem/aceitam token; exigem confirmação (ou `--force`)
antes de alterar estado. Ver [docs/04-utilizacao.md](docs/04-utilizacao.md).

## Qualidade

```bash
composer test      # PHPUnit (Http::fake, sem transações reais)
composer analyse   # PHPStan (larastan) nível 6
composer lint      # Laravel Pint (--test)
composer format    # Laravel Pint (aplica)
```

CI em `.github/workflows/tests.yml` (matriz PHP × Laravel). Compatibilidade
efetivamente executada e pendências de CI em [docs/08-code-review.md](docs/08-code-review.md).

## Testes

```bash
composer install
vendor/bin/phpunit
```

Os testes usam `Http::fake()` — nenhuma transação real é feita.

## Documentação

- [docs/01-mapeamento-api.md](docs/01-mapeamento-api.md) — contratos da API
- [docs/02-arquitetura.md](docs/02-arquitetura.md)
- [docs/03-configuracao.md](docs/03-configuracao.md)
- [docs/04-utilizacao.md](docs/04-utilizacao.md)
- [docs/05-status-e-erros.md](docs/05-status-e-erros.md) — status, erros e retry
- [docs/06-homologacao.md](docs/06-homologacao.md) — pendências a confirmar com a Multiplus
- [docs/07-plano-homologacao-real.md](docs/07-plano-homologacao-real.md) — roteiro manual
- [docs/08-code-review.md](docs/08-code-review.md) — relatório de revisão

## Segurança

- Token nunca aparece em logs, exceções ou `var_dump` (redigido).
- Verificação SSL sempre habilitada.
- Configuração independente por instância; nada de estado global mutável.
- `base_url` apenas por configuração, nunca por dados de requisição.

## Licença

Proprietária — FKRS.
