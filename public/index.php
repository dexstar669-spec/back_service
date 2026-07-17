<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;
use Slim\Factory\AppFactory;
use Slim\App;

// Load environment variables
$dotenv = Dotenv::createImmutable(dirname(__DIR__));
$dotenv->load();
$dotenv->required(['APP_ENV', 'APP_DEBUG']);

// Create application (no DI container needed - we use constructor injection)
$app = AppFactory::create();

// Setup error handling
\App\Config\Error::register($app);

// Setup CORS
\App\Config\Cors::register($app);

// Create shared services
$logger = \App\Config\LoggerFactory::create();
$aiService = new \App\Services\AiService(
    $_ENV['OPENAI_API_KEY'] ?? '',
    $_ENV['OPENAI_MODEL'] ?? 'gpt-4o-mini',
    (bool)($_ENV['AI_FALLBACK_ENABLED'] ?? true)
);
$contactService = new \App\Services\ContactService($logger, $aiService);
$metricsService = new \App\Services\MetricsService($logger);
$rateLimiter = new \App\Services\RateLimiter($logger);

// Add request logging middleware
$app->add(new \App\Middleware\RequestLoggerMiddleware($logger));

// API Routes
$app->group('/api', function ($group) use ($contactService, $rateLimiter, $metricsService) {
    $group->get('/health', [\App\Controllers\HealthController::class, 'check']);
    $group->post('/contact', function ($request, $response) use ($contactService, $rateLimiter) {
        $controller = new \App\Controllers\ContactController($contactService, $rateLimiter);
        return $controller->submit($request, $response);
    });
    $group->get('/metrics', function ($request, $response) use ($metricsService) {
        $controller = new \App\Controllers\MetricsController($metricsService);
        return $controller->get($request, $response);
    });
});

// Run application
$app->run();
