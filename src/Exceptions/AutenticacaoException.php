<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Exceptions;

/**
 * Falha de autenticação (token inválido/expirado), na medida em que a API
 * sinaliza. A API Multiplus não documenta códigos de erro, então esta
 * classificação é feita em melhor esforço a partir da mensagem textual.
 */
class AutenticacaoException extends MultiplusPixException {}
