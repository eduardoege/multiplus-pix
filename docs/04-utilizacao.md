# 04 — Utilização

Todos os valores monetários na interface pública são **inteiros em centavos** (1090 = R$ 10,90).

## Interface pública

```php
$pix->cadastrarEmpresa(EmpresaData): RespostaCadastro
$pix->cadastrarCaixa(CaixaData): RespostaCadastro
$pix->criarCobranca(CobrancaData): RespostaCobranca
$pix->consultarCobranca(string $codigo): RespostaCobranca
$pix->removerCobranca(string $codigo): RespostaCobranca
$pix->estornarCobranca(string $codigo): RespostaCobranca
$pix->suportaRemocao(): bool
$pix->suportaEstorno(): bool
$pix->gerarLinkPagamento(string $codigo): string
```

## Cobrança presencial (PDV)

```php
use FKRS\MultiplusPix\Facades\MultiplusPix;
use FKRS\MultiplusPix\DTO\CobrancaData;

$pix = MultiplusPix::driver('multiplus_pay');

$cobranca = $pix->criarCobranca(new CobrancaData(valorCentavos: 1090));

$cobranca->codigo;          // guardar para consultas/remoção
$cobranca->pixCopiaECola;   // renderizar como QR Code
$cobranca->valorCentavos;   // 1090
$cobranca->status;          // StatusCobranca::PENDENTE
```

## Aplicação Laravel com configuração única

```php
$pix = MultiplusPix::driver(); // lê config/multiplus-pix.php
$pix->criarCobranca(CobrancaData::de(15000)); // R$ 150,00
```

## Aplicação multi-tenant

```php
// Resolva as credenciais do tenant atual na sua aplicação:
$pix = MultiplusPix::multiplusPay(
    token:   $tenant->multiplus_token,
    cnpj:    $tenant->cnpj,
    cnpjPay: $tenant->multiplus_cnpj_pay,
    pdv:     $terminal->pdv,
);
```

## Cobrança de mensalidade (link remoto)

```php
$pix = MultiplusPix::driver('qrmultiplus');

if ($pix->suportaLinkPagamento()) {
    $cobranca = $pix->criarCobranca(new CobrancaData(valorCentavos: 9900, gerarLinkPagamento: true));
    $cobranca->linkPagamento; // ou: $pix->gerarLinkPagamento($cobranca->codigo)
}
```

> - Requer `MULTIPLUS_PIX_LINK_PARCEIRO` configurado (senão `ConfiguracaoInvalidaException`).
> - **Multiplus Pay**: `suportaLinkPagamento()` retorna `false` e `gerarLinkPagamento()`
>   lança `UnsupportedOperationException` — o pacote **não** retorna um endereço
>   presumido para uma modalidade sem contrato documentado. Ver [06-homologacao.md](06-homologacao.md).
> - Em `criarCobranca(gerarLinkPagamento: true)`, o link é composto apenas quando a
>   modalidade o suporta e o parceiro está configurado; caso contrário, `linkPagamento`
>   permanece `null`.

## Consulta periódica de pagamento

```php
$cobranca = $pix->consultarCobranca($codigo);

if ($cobranca->estaPaga()) {
    // baixa do pagamento — responsabilidade da aplicação
} elseif ($cobranca->possuiStatusFinal()) {
    // removido/estornado/rejeitado/expirado — encerrar o ciclo
} else {
    // pendente ou desconhecido — reconsultar respeitando o intervalo de 2s
}
```

> **Nunca** trate `StatusCobranca::DESCONHECIDO` como pago. Respeite o intervalo de 2s entre consultas (regra da API).

## Remoção de cobrança pendente

```php
if ($pix->suportaRemocao()) {
    $pix->removerCobranca($codigo); // apenas quando o cliente desiste; NÃO é reembolso
}
```

## Estorno (QRMultiplus) e bloqueio (Multiplus Pay)

```php
use FKRS\MultiplusPix\Exceptions\UnsupportedOperationException;

if ($pix->suportaEstorno()) {
    $pix->estornarCobranca($codigo); // QRMultiplus: estorna pagamento aprovado
}

// Multiplus Pay:
try {
    MultiplusPix::driver('multiplus_pay')->estornarCobranca($codigo);
} catch (UnsupportedOperationException $e) {
    // Multiplus Pay não permite estorno. Nenhuma requisição HTTP é enviada.
}
```

## Comandos Artisan (homologação manual)

Comandos opcionais que reutilizam **apenas** a interface pública. Não exibem o
token, não o aceitam como argumento (leem da configuração), exibem respostas
sanitizadas e exigem confirmação antes de operações que alteram estado
(`--force` dispensa a confirmação).

```bash
php artisan multiplus-pix:diagnostico --modalidade=multiplus_pay
php artisan multiplus-pix:cadastrar-empresa --latitude=-23.55 --longitude=-46.63 --force
php artisan multiplus-pix:cadastrar-caixa --force
php artisan multiplus-pix:criar-cobranca 1090 --force       # ATENÇÃO: pode gerar cobrança real
php artisan multiplus-pix:consultar-cobranca <codigo>       # leitura
php artisan multiplus-pix:remover-cobranca <codigo> --force
php artisan multiplus-pix:estornar-cobranca <codigo> --modalidade=qrmultiplus --force
```

`multiplus-pix:estornar-cobranca --modalidade=multiplus_pay` falha de imediato,
sem enviar requisição.

## Responsabilidades da aplicação consumidora

A biblioteca **não** faz — e intencionalmente não deve fazer:

- Persistência das cobranças e transações.
- Conciliação e baixa de pagamentos.
- Idempotência financeira (a API não oferece chave de idempotência).
- Filas, agendamentos e reprocessamento.

Em caso de `ResultadoIndeterminadoException` (timeout em escrita), **não repita** a operação automaticamente: **consulte** o estado da cobrança para reconciliar.
