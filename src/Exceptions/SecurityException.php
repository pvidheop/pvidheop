<?php

namespace Pvidheop\Exceptions;

/**
 * Exception thrown when security checks fail
 */
class SecurityException extends PvidheopException
{
    public function __construct(string $message = "", int $code = self::SECURITY_ERROR, ?\Throwable $previous = null, array $context = [])
    {
        parent::__construct($message, $code, $previous, $context);
    }
}
