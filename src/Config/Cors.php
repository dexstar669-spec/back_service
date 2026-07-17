<?php

declare(strict_types=1);

namespace App\Config;

use Slim\App;

class Cors
{
    public static function register(App $app): void
    {
        $allowedOrigins = array_map(
            'trim',
            explode(',', $_ENV['CORS_ALLOWED_ORIGINS'] ?? '*')
        );

        $app->add(function ($request, $handler) use ($allowedOrigins) {
            $origin = $request->getHeaderLine('Origin');
            $response = $handler->handle($request);

            if (in_array($origin, $allowedOrigins) || in_array('*', $allowedOrigins)) {
                $response = $response
                    ->withHeader('Access-Control-Allow-Origin', $origin ?: '*')
                    ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
                    ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, PATCH, OPTIONS');
            }

            // Handle preflight requests
            if ($request->getMethod() === 'OPTIONS') {
                return $response->withStatus(200);
            }

            return $response;
        });
    }
}
