<?php

declare(strict_types=1);

namespace App\Config;

use Slim\App;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

class Error
{
    public static function register(App $app): void
    {
        // Error middleware
        $errorMiddleware = $app->addErrorMiddleware(
            (bool) ($_ENV['APP_DEBUG'] ?? false),
            true,
            true
        );

        // Custom error handler
        $errorMiddleware->setDefaultErrorHandler(
            function (
                ServerRequestInterface $request,
                Throwable $exception,
                bool $displayErrorDetails,
                bool $logErrors,
                bool $logErrorDetails
            ): ResponseInterface {
                $statusCode = $exception->getCode() >= 400 && $exception->getCode() < 600 
                    ? (int) $exception->getCode()
                    : 500;

                $errorData = [
                    'message' => $displayErrorDetails
                        ? $exception->getMessage()
                        : 'Internal server error',
                    'code' => $statusCode,
                ];

                if ($logErrors) {
                    $logMessage = sprintf(
                        '[%s] %s in %s:%d',
                        date('Y-m-d H:i:s'),
                        $exception->getMessage(),
                        $exception->getFile(),
                        $exception->getLine()
                    );
                    error_log($logMessage);
                }

                $response = new \Slim\Psr7\Response();
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => $errorData,
                ], JSON_PRETTY_PRINT));

                return $response
                    ->withStatus($statusCode)
                    ->withHeader('Content-Type', 'application/json');
            }
        );
    }
}
