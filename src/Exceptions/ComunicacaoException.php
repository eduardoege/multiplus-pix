<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Exceptions;

/**
 * Falha de comunicação com a API (erro de rede, DNS, resposta HTTP não 2xx
 * sem corpo de erro interpretável).
 */
class ComunicacaoException extends MultiplusPixException {}
