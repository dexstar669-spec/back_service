<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class HealthController
{
    public function check(Request $request, Response $response): Response
    {
        $health = [
            'status' => 'healthy',
            'timestamp' => date('c'),
            'version' => '1.0.0',
            'services' => [
                'api' => 'operational',
                'ai' => !empty($_ENV['OPENAI_API_KEY']) ? 'configured' : 'not_configured',
                'email' => !empty($_ENV['MAIL_USERNAME']) ? 'configured' : 'not_configured',
            ],
        ];

        $response->getBody()->write(json_encode([
            'success' => true,
            'data' => $health,
        ], JSON_PRETTY_PRINT));

        return $response
            ->withStatus(200)
            ->withHeader('Content-Type', 'application/json');
    }
}
