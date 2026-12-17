<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Exceptions;

/**
 * A operação não é suportada pela modalidade atual.
 *
 * Caso principal: tentativa de estorno em Multiplus Pay, que não possui
 * funcionalidade de cancelamento. É lançada ANTES de qualquer requisição HTTP.
 */
class UnsupportedOperationException extends MultiplusPixException {}
