<?php

declare(strict_types=1);

namespace App\Services;

use Psr\Log\LoggerInterface;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

class ContactService
{
    private LoggerInterface $logger;
    private AiService $aiService;

    public function __construct(LoggerInterface $logger, AiService $aiService)
    {
        $this->logger = $logger;
        $this->aiService = $aiService;
    }

    public function processContact(array $data): array
    {
        // Validate required fields
        $validation = $this->validate($data);
        if (!$validation['success']) {
            return $validation;
        }

        // Sanitize input
        $sanitized = $this->sanitize($data);

        try {
            // AI Analysis
            $aiAnalysis = $this->analyzeWithAi($sanitized);

            // Generate response
            $aiResponse = $this->aiService->generateResponse(
                $sanitized['name'],
                $sanitized['comment'] ?? '',
                $aiAnalysis['sentiment'] ?? 'neutral'
            );

            // Send email notifications
            $this->sendEmailNotifications($sanitized, $aiAnalysis, $aiResponse);

            // Log the contact
            $this->logContact($sanitized, $aiAnalysis);

            return [
                'success' => true,
                'data' => [
                    'name' => $sanitized['name'],
                    'email' => $sanitized['email'],
                    'sentiment' => $aiAnalysis['sentiment'] ?? 'unknown',
                    'category' => $aiAnalysis['category'] ?? 'general_inquiry',
                    'ai_response' => $aiResponse,
                    'timestamp' => date('c'),
                ],
            ];
        } catch (\Exception $e) {
            $this->logger->error('Failed to process contact', [
                'error' => $e->getMessage(),
                'data' => $sanitized,
            ]);

            return [
                'success' => false,
                'error' => 'Failed to process your request. Please try again later.',
                'code' => 500,
            ];
        }
    }

    private function validate(array $data): array
    {
        $errors = [];

        if (empty($data['name']) || mb_strlen(trim($data['name'])) < 2) {
            $errors[] = 'Name must be at least 2 characters long';
        }

        if (empty($data['phone'])) {
            $errors[] = 'Phone is required';
        } elseif (!preg_match('/^[\d\s\-\+\(\)]{7,20}$/', $data['phone'])) {
            $errors[] = 'Invalid phone format';
        }

        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }

        if (isset($data['comment']) && mb_strlen($data['comment']) > 2000) {
            $errors[] = 'Comment must not exceed 2000 characters';
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'error' => implode('; ', $errors),
                'code' => 422,
            ];
        }

        return ['success' => true];
    }

    private function sanitize(array $data): array
    {
        return [
            'name' => htmlspecialchars(strip_tags(trim($data['name'])), ENT_QUOTES, 'UTF-8'),
            'phone' => preg_replace('/[^\d\s\-\+\(\)]/', '', $data['phone']),
            'email' => filter_var(trim($data['email']), FILTER_SANITIZE_EMAIL),
            'comment' => isset($data['comment']) 
                ? htmlspecialchars(strip_tags(trim($data['comment'])), ENT_QUOTES, 'UTF-8')
                : '',
        ];
    }

    private function analyzeWithAi(array $data): array
    {
        $analysis = ['sentiment' => 'unknown', 'category' => 'general_inquiry'];

        if (!$this->aiService->isConfigured()) {
            $this->logger->info('AI not configured, skipping analysis');
            return $analysis;
        }

        try {
            $sentiment = $this->aiService->analyzeSentiment($data['comment'] ?? $data['name']);
            $classification = $this->aiService->classifyInquiry($data['comment'] ?? '');

            return [
                'sentiment' => $sentiment['sentiment'] ?? 'unknown',
                'confidence' => $sentiment['confidence'] ?? 0,
                'keywords' => $sentiment['keywords'] ?? [],
                'category' => $classification['category'] ?? 'general_inquiry',
                'priority' => $classification['priority'] ?? 'medium',
                'suggested_response_time' => $classification['suggested_response_time'] ?? 72,
            ];
        } catch (\Exception $e) {
            $this->logger->warning('AI analysis failed', ['error' => $e->getMessage()]);
            return $analysis;
        }
    }

    private function sendEmailNotifications(array $data, array $aiAnalysis, string $aiResponse): void
    {
        $mailUsername = $_ENV['MAIL_USERNAME'] ?? '';
        
        if (empty($mailUsername)) {
            $this->logger->info('Email not configured, skipping notification');
            return;
        }

        // Note: In production, you would use PHPMailer with SMTP
        // For demo purposes, we just log the email content
        $this->logger->info('Email notification (would be sent)', [
            'to_admin' => $_ENV['MAIL_TO_ADDRESS'] ?? 'admin@example.com',
            'from' => $data['email'],
            'subject' => "New contact from {$data['name']}",
            'sentiment' => $aiAnalysis['sentiment'] ?? 'unknown',
        ]);

        // Email to user (confirmation)
        $this->logger->info('Confirmation email (would be sent)', [
            'to_user' => $data['email'],
            'subject' => 'Thank you for contacting us!',
            'ai_response' => $aiResponse,
        ]);
    }

    private function logContact(array $data, array $aiAnalysis): void
    {
        $logEntry = [
            'timestamp' => date('c'),
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'sentiment' => $aiAnalysis['sentiment'] ?? 'unknown',
            'category' => $aiAnalysis['category'] ?? 'general_inquiry',
        ];

        $logFile = dirname(__DIR__, 2) . '/storage/logs/contacts.json';
        
        $logs = [];
        if (file_exists($logFile)) {
            $logs = json_decode(file_get_contents($logFile), true) ?? [];
        }

        $logs[] = $logEntry;
        
        file_put_contents($logFile, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
