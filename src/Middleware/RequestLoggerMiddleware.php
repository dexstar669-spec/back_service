<?php

declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Log\LoggerInterface;

class RequestLoggerMiddleware
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function __invoke(Request $request, $handler): Response
    {
        $start = microtime(true);
        $method = $request->getMethod();
        $uri = $request->getUri()->getPath();
        $ip = $request->getServerParams()['REMOTE_ADDR'] ?? 'unknown';

        $response = $handler->handle($request);

        $duration = round((microtime(true) - $start) * 1000, 2);
        $statusCode = $response->getStatusCode();

        $this->logger->info('HTTP Request', [
            'method' => $method,
            'uri' => $uri,
            'status' => $statusCode,
            'duration_ms' => $duration,
            'ip' => $ip,
        ]);

        return $response;
    }
}
