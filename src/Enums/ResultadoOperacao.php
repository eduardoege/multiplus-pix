<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Enums;

/**
 * Distingue a natureza do resultado de uma operação, separando o que foi
 * SOLICITADO do que foi CONFIRMADO pela API.
 *
 * Importante: estes estados refletem apenas o que a API efetivamente retornou.
 * Não representam estados remotos inventados. Em particular, a remoção é
 * sempre tratada como SOLICITADA (nunca confirmada isoladamente), por causa da
 * condição de concorrência descrita em docs/05-status-e-erros.md.
 */
enum ResultadoOperacao: string
{
    case SOLICITACAO_ACEITA = 'solicitacao_aceita';
    case COBRANCA_CRIADA = 'cobranca_criada';
    case PAGAMENTO_CONFIRMADO = 'pagamento_confirmado';
    case REMOCAO_SOLICITADA = 'remocao_solicitada';
    case REMOCAO_CONFIRMADA = 'remocao_confirmada';
    case ESTORNO_SOLICITADO = 'estorno_solicitado';
    case ESTORNO_CONFIRMADO = 'estorno_confirmado';
    case INDETERMINADO = 'indeterminado';
}
