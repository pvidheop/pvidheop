<?php

namespace Pvidheop\Utils;

use Pvidheop\Config\Config;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * Logger utility for Pvidheop library
 * 
 * Provides structured logging for all library operations
 */
class Logger implements LoggerInterface
{
    private string $logPath;
    private string $logLevel;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->logPath = Config::get('logging.path', '/tmp/pvidheop');
        $this->logLevel = Config::get('logging.level', LogLevel::INFO);

        if (!is_dir($this->logPath)) {
            mkdir($this->logPath, 0755, true);
        }
    }

    /**
     * Log a message
     */
    public function log($level, $message, array $context = []): void
    {
        if (!Config::get('logging.enabled', true)) {
            return;
        }

        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' | ' . json_encode($context) : '';
        $logMessage = "[{$timestamp}] [{$level}] {$message}{$contextStr}\n";

        $logFile = $this->logPath . '/' . date('Y-m-d') . '.log';
        
        error_log($logMessage, 3, $logFile);
    }

    /**
     * PSR-3 methods
     */
    public function emergency($message, array $context = []): void
    {
        $this->log(LogLevel::EMERGENCY, $message, $context);
    }

    public function alert($message, array $context = []): void
    {
        $this->log(LogLevel::ALERT, $message, $context);
    }

    public function critical($message, array $context = []): void
    {
        $this->log(LogLevel::CRITICAL, $message, $context);
    }

    public function error($message, array $context = []): void
    {
        $this->log(LogLevel::ERROR, $message, $context);
    }

    public function warning($message, array $context = []): void
    {
        $this->log(LogLevel::WARNING, $message, $context);
    }

    public function notice($message, array $context = []): void
    {
        $this->log(LogLevel::NOTICE, $message, $context);
    }

    public function info($message, array $context = []): void
    {
        $this->log(LogLevel::INFO, $message, $context);
    }

    public function debug($message, array $context = []): void
    {
        $this->log(LogLevel::DEBUG, $message, $context);
    }
}
