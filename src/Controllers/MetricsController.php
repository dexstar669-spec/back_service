<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Services\MetricsService;

class MetricsController
{
    private MetricsService $metricsService;

    public function __construct(MetricsService $metricsService)
    {
        $this->metricsService = $metricsService;
    }

    public function get(Request $request, Response $response): Response
    {
        $metrics = $this->metricsService->getMetrics();

        $response->getBody()->write(json_encode([
            'success' => true,
            'data' => $metrics,
        ], JSON_PRETTY_PRINT));

        return $response
            ->withStatus(200)
            ->withHeader('Content-Type', 'application/json');
    }
}
