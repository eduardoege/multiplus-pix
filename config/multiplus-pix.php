<?php

declare(strict_types=1);

/**
 * Configuração do pacote fkrs/multiplus-pix.
 *
 * Todos os valores sensíveis (token, CNPJs) devem vir de variáveis de ambiente,
 * nunca versionados. A URL base da API é sempre definida por configuração,
 * jamais por dados recebidos da aplicação em tempo de requisição.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Modalidade padrão
    |--------------------------------------------------------------------------
    | 'multiplus_pay' ou 'qrmultiplus'. Usada por MultiplusPix::driver() quando
    | nenhuma modalidade é informada explicitamente.
    */
    'provider' => env('MULTIPLUS_PIX_PROVIDER', 'multiplus_pay'),

    /*
    |--------------------------------------------------------------------------
    | Comunicação HTTP
    |--------------------------------------------------------------------------
    */
    'base_url' => env('MULTIPLUS_PIX_BASE_URL', 'https://api.multipluscard.com.br/api/VendasQrCode'),
    'timeout' => (int) env('MULTIPLUS_PIX_TIMEOUT', 20),
    'connect_timeout' => (int) env('MULTIPLUS_PIX_CONNECT_TIMEOUT', 10),

    /*
    | Política de retry centralizada (no MultiplusHttpClient).
    |
    | - attempts: número MÁXIMO de tentativas no total (inclui a inicial).
    | - delay_ms: intervalo entre tentativas, em milissegundos.
    |
    | Leitura (consulta) é repetida em falhas transitórias (DNS, conexão,
    | timeout, 408, 429, 500, 502, 503, 504), respeitando Retry-After.
    | Escrita só é repetida quando comprovadamente não transmitida (DNS,
    | conexão recusada); caso contrário o resultado é tratado como
    | indeterminado, sem retry.
    */
    'retry' => [
        'attempts' => (int) env('MULTIPLUS_PIX_RETRY_ATTEMPTS', 3),
        'delay_ms' => (int) env('MULTIPLUS_PIX_RETRY_DELAY_MS', 500),
    ],

    /*
    |--------------------------------------------------------------------------
    | Credenciais comuns
    |--------------------------------------------------------------------------
    */
    'token' => env('MULTIPLUS_PIX_TOKEN'),

    // CNPJ do estabelecimento (quem recebe o pagamento).
    'cnpj' => env('MULTIPLUS_PIX_CNPJ'),

    // PSP/integrador. 'PIX' usa o PSP padrão. Demais códigos: ver docs/01-mapeamento-api.md.
    'integrador' => env('MULTIPLUS_PIX_INTEGRADOR', 'PIX'),

    /*
    |--------------------------------------------------------------------------
    | Link de pagamento (checkout hospedado)
    |--------------------------------------------------------------------------
    | Página de checkout PIX hospedada pela Multiplus. O 'parceiro' é o
    | identificador de URL que o parceiro possui junto à Multiplus Card.
    | Disponibilidade para Multiplus Pay ainda não confirmada oficialmente.
    */
    'link' => [
        'base_url' => env('MULTIPLUS_PIX_LINK_BASE_URL', 'https://portal.relatoriotef.com.br'),
        'parceiro' => env('MULTIPLUS_PIX_LINK_PARCEIRO'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Parâmetros da modalidade Multiplus Pay
    |--------------------------------------------------------------------------
    */
    'multiplus_pay' => [
        // CNPJ da Multiplus Pay (vai no header `cnpj`). Deve ser confirmado
        // junto à Multiplus Card; não há valor padrão documentado.
        'cnpj_pay' => env('MULTIPLUS_PIX_CNPJ_PAY'),

        // Número do PDV. Preservado como string (zeros à esquerda importam).
        'pdv' => (string) env('MULTIPLUS_PIX_PDV', '001'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Parâmetros da modalidade QRMultiplus (padrão)
    |--------------------------------------------------------------------------
    */
    'qrmultiplus' => [
        // Sugestão oficial: últimos 6 dígitos do CNPJ. Se vazio, derivado do CNPJ.
        'loja_id' => env('MULTIPLUS_PIX_LOJA_ID'),
        'caixa_id' => env('MULTIPLUS_PIX_CAIXA_ID'),
        'nome_caixa' => env('MULTIPLUS_PIX_NOME_CAIXA', 'CaixaPrincipal'),
        'latitude' => env('MULTIPLUS_PIX_LATITUDE'),
        'longitude' => env('MULTIPLUS_PIX_LONGITUDE'),
    ],
];
