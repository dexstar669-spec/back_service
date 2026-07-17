<?php

declare(strict_types=1);

namespace App\Services;

use Psr\Log\LoggerInterface;

class RateLimiter
{
    private LoggerInterface $logger;
    private int $maxRequests;
    private int $windowSeconds;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
        $this->maxRequests = (int) ($_ENV['RATE_LIMIT_MAX_REQUESTS'] ?? 10);
        $this->windowSeconds = (int) ($_ENV['RATE_LIMIT_WINDOW_SECONDS'] ?? 60);
    }

    public function isAllowed(string $identifier): bool
    {
        $key = $this->sanitizeKey($identifier);
        $dataFile = $this->getDataFile($key);
        
        $data = $this->loadData($dataFile);
        $now = time();

        // Clean old entries
        $data = array_filter($data, fn($timestamp) => $now - $timestamp < $this->windowSeconds);

        // Check if limit exceeded
        if (count($data) >= $this->maxRequests) {
            $this->logger->warning('Rate limit exceeded', [
                'identifier' => $identifier,
                'requests' => count($data),
                'limit' => $this->maxRequests,
            ]);
            return false;
        }

        // Add current request
        $data[] = $now;
        $this->saveData($dataFile, $data);

        return true;
    }

    private function sanitizeKey(string $key): string
    {
        return preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
    }

    private function getDataFile(string $key): string
    {
        $dir = dirname(__DIR__, 2) . '/storage/rate_limit';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir . '/' . md5($key) . '.json';
    }

    private function loadData(string $file): array
    {
        if (!file_exists($file)) {
            return [];
        }

        $content = file_get_contents($file);
        return json_decode($content, true) ?? [];
    }

    private function saveData(string $file, array $data): void
    {
        file_put_contents($file, json_encode($data), LOCK_EX);
    }
}
