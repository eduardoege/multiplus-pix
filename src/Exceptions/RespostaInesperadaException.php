<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Exceptions;

/**
 * A resposta não pôde ser interpretada no formato esperado (JSON inválido
 * onde se esperava JSON, campos obrigatórios ausentes, formato inesperado).
 */
class RespostaInesperadaException extends MultiplusPixException {}
