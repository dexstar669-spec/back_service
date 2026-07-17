<?php

declare(strict_types=1);

namespace App\Services;

use Psr\Log\LoggerInterface;

class MetricsService
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function getMetrics(): array
    {
        $metricsFile = dirname(__DIR__, 2) . '/storage/logs/contacts.json';
        $logs = [];

        if (file_exists($metricsFile)) {
            $logs = json_decode(file_get_contents($metricsFile), true) ?? [];
        }

        $totalContacts = count($logs);
        $sentiments = ['positive' => 0, 'negative' => 0, 'neutral' => 0, 'unknown' => 0];
        $categories = [];
        $hourlyDistribution = array_fill(0, 24, 0);

        foreach ($logs as $entry) {
            $sentiment = $entry['sentiment'] ?? 'unknown';
            $sentiments[$sentiment] = ($sentiments[$sentiment] ?? 0) + 1;

            $category = $entry['category'] ?? 'general_inquiry';
            $categories[$category] = ($categories[$category] ?? 0) + 1;

            $hour = (int) date('H', strtotime($entry['timestamp']));
            $hourlyDistribution[$hour]++;
        }

        return [
            'total_contacts' => $totalContacts,
            'sentiments' => $sentiments,
            'categories' => $categories,
            'hourly_distribution' => $hourlyDistribution,
            'last_updated' => date('c'),
        ];
    }
}
