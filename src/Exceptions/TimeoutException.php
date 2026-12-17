<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Exceptions;

/**
 * Timeout em operação de LEITURA (consulta). Para operações de escrita, um
 * timeout resulta em ResultadoIndeterminadoException, pois o efeito remoto
 * da operação não pode ser confirmado.
 */
class TimeoutException extends ComunicacaoException {}
