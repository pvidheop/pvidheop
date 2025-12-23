<?php

namespace Pvidheop\Exceptions;

/**
 * Exception thrown when media processing operations fail
 */
class ProcessingException extends PvidheopException
{
    public function __construct(string $message = "", int $code = self::PROCESSING_ERROR, ?\Throwable $previous = null, array $context = [])
    {
        parent::__construct($message, $code, $previous, $context);
    }
}
