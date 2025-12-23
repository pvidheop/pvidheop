<?php

namespace Pvidheop\Exceptions;

use Exception;

/**
 * Base exception class for Pvidheop library.
 * 
 * All Pvidheop exceptions extend this class to provide consistent
 * error handling and debugging capabilities across the library.
 */
class PvidheopException extends Exception
{
    /**
     * Error code constants
     */
    public const STREAMING_ERROR = 1001;
    public const PROCESSING_ERROR = 1002;
    public const SECURITY_ERROR = 1003;
    public const MEDIA_ERROR = 1004;
    public const API_ERROR = 1005;
    public const CONFIG_ERROR = 1006;
    public const FILE_NOT_FOUND = 1007;
    public const INVALID_FORMAT = 1008;
    public const PERMISSION_DENIED = 1009;

    /**
     * Additional context information
     */
    protected array $context = [];

    /**
     * Constructor
     */
    public function __construct(
        string $message = "",
        int $code = 0,
        ?Exception $previous = null,
        array $context = []
    ) {
        parent::__construct($message, $code, $previous);
        $this->context = $context;
    }

    /**
     * Get context information
     */
    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * Add context information
     */
    public function addContext(string $key, mixed $value): self
    {
        $this->context[$key] = $value;
        return $this;
    }

    /**
     * Get formatted error message with context
     */
    public function getDetailedMessage(): string
    {
        $message = $this->getMessage();
        
        if (!empty($this->context)) {
            $message .= "\nContext: " . json_encode($this->context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }

        return $message;
    }
}
