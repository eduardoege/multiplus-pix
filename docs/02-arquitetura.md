# 02 — Arquitetura

```
MultiplusPix (Facade)
        │
        ▼
MultiplusPixManager ──────────► cria instâncias independentes (multi-tenant)
        │
        ├── QrMultiplusProvider ─┐
        └── MultiplusPayProvider ┤  (extends AbstractPixProvider)
                                 │
                                 ▼
                       MultiplusHttpClient  (compartilhado)
                                 │
                                 ▼
                    Laravel HTTP Client (Illuminate\Http\Client\Factory)
```

## Componentes

| Componente | Responsabilidade |
|------------|------------------|
| `MultiplusPixServiceProvider` | Registro no container, merge/publish de config, package discovery. |
| `MultiplusPixManager` | Ponto de entrada. Resolve providers por configuração (`driver()`) ou dinamicamente (`multiplusPay()`, `qrMultiplus()`). |
| `Facades\MultiplusPix` | Fachada estática para o Manager. |
| `Contracts\PixProviderInterface` | Contrato comum às modalidades. |
| `Providers\AbstractPixProvider` | Lógica compartilhada: operações, montagem de headers, link. |
| `Providers\QrMultiplusProvider` | Especializa headers de CNPJ (sem `cnpjec`) e habilita estorno. |
| `Providers\MultiplusPayProvider` | Especializa headers (`cnpj`+`cnpjec`), deriva identificadores, bloqueia estorno. |
| `Http\MultiplusHttpClient` | Transporte HTTP único: timeouts, **política de retry centralizada**, Retry-After, tradução de erros, contexto de diagnóstico. |
| `Config\QrMultiplusConfig` / `MultiplusPayConfig` | Configuração imutável por instância (token redigido em debug). |
| `Config\RetryConfig` | Política de retry validada (tentativas, intervalo). |
| `Support\Sleeper` / `UsleepSleeper` | Espera entre tentativas, substituível nos testes. |
| `Support\ContextoDiagnostico` | Metadados seguros anexados às exceções (sem credenciais). |
| `Console\*` | Comandos Artisan de homologação manual (interface pública apenas). |
| `DTO\*` | Entradas (`CobrancaData`, `EmpresaData`, `CaixaData`) e saídas (`RespostaCobranca`, `RespostaCadastro`). |
| `Enums\Modalidade` / `StatusCobranca` / `ResultadoOperacao` | Modalidade, status normalizado e resultado (solicitado × confirmado). |
| `Support\DinheiroConverter` | Centavos ⇄ reais com vírgula, sem float. |
| `Support\IdentificadorGenerator` | `lojaid`/`caixaid`/`nomecaixa` do Multiplus Pay. |
| `Support\RespostaNormalizer` | Normaliza respostas (JSON por endpoint e texto puro) em DTOs. |
| `Support\Documento` | Saneamento de CNPJ (preserva alfanumérico/zeros). |
| `Exceptions\*` | Hierarquia tipada sob `MultiplusPixException`. |

## Princípios de design

- **Sem duplicação entre modalidades**: tudo que é comum vive em `AbstractPixProvider` + `MultiplusHttpClient`; as subclasses só declaram as diferenças reais (headers de CNPJ, identificadores, suporte a estorno).
- **Reaproveitamento HTTP**: um único `MultiplusHttpClient` para ambas as modalidades, com a **política de retry centralizada** ali (não duplicada em providers nem consumidores).
- **Imutabilidade / isolamento**: cada provider carrega uma config `readonly` própria; nenhum estado de autenticação é global ou mutável — seguro para workers de longa duração e multi-tenant.
- **A biblioteca não conhece regra de negócio** dos consumidores: sem models, migrations, controllers, rotas, views, jobs, schedulers ou Redis.

## O que NÃO existe no pacote (por decisão)

- Persistência, conciliação, baixa de pagamentos, idempotência financeira, filas — responsabilidade da aplicação consumidora (ver [04-utilizacao.md](04-utilizacao.md)).
- Ativação automática de estorno via remoção, simulação de status, mecanismos de idempotência não suportados pela API.
