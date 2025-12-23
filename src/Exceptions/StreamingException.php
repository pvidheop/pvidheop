<?php

namespace Pvidheop\Exceptions;

/**
 * Exception thrown when streaming operations fail
 */
class StreamingException extends PvidheopException
{
    public function __construct(string $message = "", int $code = self::STREAMING_ERROR, ?\Throwable $previous = null, array $context = [])
    {
        parent::__construct($message, $code, $previous, $context);
    }
}
