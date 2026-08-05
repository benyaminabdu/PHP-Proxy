<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;
use Throwable;

final class UpstreamUnreachableException extends RuntimeException
{
    public function __construct(
        string $message = 'Unable to reach upstream server',
        int $code = 502,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
