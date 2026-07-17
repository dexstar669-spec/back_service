<?php

declare(strict_types=1);

namespace App\Config;

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Formatter\LineFormatter;

class LoggerFactory
{
    public static function create(): Logger
    {
        $logger = new Logger('app');

        $logLevel = match (strtolower($_ENV['LOG_LEVEL'] ?? 'debug')) {
            'debug' => Logger::DEBUG,
            'info'  => Logger::INFO,
            'warning' => Logger::WARNING,
            'error' => Logger::ERROR,
            default => Logger::DEBUG,
        };

        $logFile = $_ENV['LOG_FILE'] ?? 'storage/logs/app.log';
        $logPath = dirname(__DIR__, 2) . '/' . $logFile;

        // Ensure log directory exists
        $logDir = dirname($logPath);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        // File handler with rotation
        $fileHandler = new RotatingFileHandler($logPath, 30, $logLevel);
        $fileHandler->setFormatter(new LineFormatter(
            '[%datetime%] %channel%.%level_name%: %message% %context% %extra%' . PHP_EOL
        ));

        // Console handler for development
        if (($_ENV['APP_ENV'] ?? 'production') === 'development') {
            $streamHandler = new StreamHandler('php://stdout', $logLevel);
            $streamHandler->setFormatter(new LineFormatter(
                '%datetime% | %level_name% | %message%' . PHP_EOL
            ));
            $logger->pushHandler($streamHandler);
        }

        $logger->pushHandler($fileHandler);

        return $logger;
    }
}
