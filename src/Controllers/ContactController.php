<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Services\ContactService;
use App\Services\RateLimiter;

class ContactController
{
    private ContactService $contactService;
    private RateLimiter $rateLimiter;

    public function __construct(ContactService $contactService, RateLimiter $rateLimiter)
    {
        $this->contactService = $contactService;
        $this->rateLimiter = $rateLimiter;
    }

    public function submit(Request $request, Response $response): Response
    {
        // Rate limiting check
        $clientIp = $request->getServerParams()['REMOTE_ADDR'] ?? 'unknown';
        
        if (!$this->rateLimiter->isAllowed($clientIp)) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'message' => 'Too many requests. Please try again later.',
                    'code' => 429,
                ]
            ], JSON_PRETTY_PRINT));

            return $response
                ->withStatus(429)
                ->withHeader('Content-Type', 'application/json')
                ->withHeader('Retry-After', (string)($_ENV['RATE_LIMIT_WINDOW_SECONDS'] ?? 60));
        }

        // Parse request body
        $data = json_decode((string) $request->getBody(), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'message' => 'Invalid JSON format',
                    'code' => 400,
                ]
            ], JSON_PRETTY_PRINT));

            return $response
                ->withStatus(400)
                ->withHeader('Content-Type', 'application/json');
        }

        // Validate and process contact
        $result = $this->contactService->processContact($data);

        if (!$result['success']) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'message' => $result['error'],
                    'code' => $result['code'] ?? 422,
                ]
            ], JSON_PRETTY_PRINT));

            return $response
                ->withStatus($result['code'] ?? 422)
                ->withHeader('Content-Type', 'application/json');
        }

        $response->getBody()->write(json_encode([
            'success' => true,
            'message' => 'Contact form submitted successfully',
            'data' => $result['data'],
        ], JSON_PRETTY_PRINT));

        return $response
            ->withStatus(201)
            ->withHeader('Content-Type', 'application/json');
    }
}
