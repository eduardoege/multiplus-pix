<?php

declare(strict_types=1);

namespace FKRS\MultiplusPix\Exceptions;

/**
 * O resultado de uma operação de ESCRITA é indeterminado — tipicamente um
 * timeout ou falha de rede durante criação/remoção/estorno.
 *
 * A operação pode ter sido efetivada remotamente. O consumidor NÃO deve
 * repetir a operação automaticamente; deve consultar o estado da cobrança
 * para reconciliar.
 */
class ResultadoIndeterminadoException extends MultiplusPixException {}
