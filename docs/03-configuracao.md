# 03 — Configuração

## Instalação

```bash
composer require fkrs/multiplus-pix
```

O Service Provider e a Facade são registrados por **package discovery** (sem passos manuais). Para publicar o arquivo de configuração:

```bash
php artisan vendor:publish --tag=multiplus-pix-config
```

## Variáveis de ambiente

```dotenv
# Modalidade padrão: multiplus_pay | qrmultiplus
MULTIPLUS_PIX_PROVIDER=multiplus_pay

# Comunicação
MULTIPLUS_PIX_BASE_URL=https://api.multipluscard.com.br/api/VendasQrCode
MULTIPLUS_PIX_TIMEOUT=20
MULTIPLUS_PIX_CONNECT_TIMEOUT=10

# Política de retry centralizada (ver 05-status-e-erros.md)
MULTIPLUS_PIX_RETRY_ATTEMPTS=3      # máximo de tentativas no total (inclui a inicial)
MULTIPLUS_PIX_RETRY_DELAY_MS=500    # intervalo entre tentativas (ms)

# Credenciais comuns
MULTIPLUS_PIX_TOKEN=seu-token
MULTIPLUS_PIX_CNPJ=12345678000195   # CNPJ do estabelecimento
MULTIPLUS_PIX_INTEGRADOR=PIX        # PSP

# Multiplus Pay
MULTIPLUS_PIX_CNPJ_PAY=             # CNPJ da Multiplus Pay (confirmar com a Multiplus)
MULTIPLUS_PIX_PDV=001

# QRMultiplus
MULTIPLUS_PIX_LOJA_ID=
MULTIPLUS_PIX_CAIXA_ID=
MULTIPLUS_PIX_NOME_CAIXA=CaixaPrincipal
MULTIPLUS_PIX_LATITUDE=
MULTIPLUS_PIX_LONGITUDE=

# Link de pagamento (checkout hospedado)
MULTIPLUS_PIX_LINK_BASE_URL=https://portal.relatoriotef.com.br
MULTIPLUS_PIX_LINK_PARCEIRO=        # identificador do parceiro na Multiplus
```

> **Segurança:** nenhuma credencial real deve ser versionada. A `base_url` vem **apenas** de configuração/env — nunca de dados recebidos em requisição da aplicação.

## Formas de inicialização

### 1. Por configuração padrão

```php
use FKRS\MultiplusPix\Facades\MultiplusPix;

$pix = MultiplusPix::driver();                 // usa MULTIPLUS_PIX_PROVIDER
$pix = MultiplusPix::driver('multiplus_pay');  // explícito
$pix = MultiplusPix::driver('qrmultiplus');
```

### 2. Por configuração dinâmica (ex.: multi-tenant)

```php
$pix = MultiplusPix::multiplusPay(
    token:   $token,
    cnpj:    $cnpjEstabelecimento,
    cnpjPay: $cnpjMultiplusPay,
    pdv:     '001',
);

$pix = MultiplusPix::qrMultiplus(
    token:      $token,
    cnpj:       $cnpjEstabelecimento,
    caixaId:    $caixaId,
    integrador: 'PIX',
);
```

Cada chamada dinâmica devolve uma **instância nova e isolada**; a configuração global do Laravel não é alterada.

## Compatibilidade

- PHP ≥ 8.2
- Laravel 11, 12 e 13 (via `illuminate/support` e `illuminate/http`).
