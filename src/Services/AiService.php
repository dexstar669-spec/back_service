<?php

declare(strict_types=1);

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class AiService
{
    private string $apiKey;
    private string $model;
    private bool $fallbackEnabled;
    private Client $httpClient;

    public function __construct(string $apiKey, string $model, bool $fallbackEnabled = true)
    {
        $this->apiKey = $apiKey;
        $this->model = $model;
        $this->fallbackEnabled = $fallbackEnabled;
        $this->httpClient = new Client([
            'base_uri' => 'https://api.openai.com/v1/',
            'timeout' => 30.0,
        ]);
    }

    /**
     * Analyze sentiment of text
     */
    public function analyzeSentiment(string $text): array
    {
        try {
            $response = $this->httpClient->post('chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => $this->model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are a sentiment analysis expert. Analyze the sentiment of the following text and return a JSON object with: sentiment (positive/negative/neutral), confidence (0-1), keywords (array of key terms), summary (brief summary of the message). Return ONLY valid JSON, no markdown.'
                        ],
                        [
                            'role' => 'user',
                            'content' => $text
                        ]
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => 200,
                ],
            ]);

            $result = json_decode((string) $response->getBody(), true);
            $content = $result['choices'][0]['message']['content'] ?? '{}';
            
            return json_decode($content, true) ?? ['sentiment' => 'neutral', 'confidence' => 0.5];

        } catch (GuzzleException $e) {
            if ($this->fallbackEnabled) {
                return $this->fallbackSentiment($text);
            }
            throw $e;
        }
    }

    /**
     * Generate AI response to contact
     */
    public function generateResponse(string $name, string $message, string $sentiment = 'neutral'): string
    {
        try {
            $response = $this->httpClient->post('chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => $this->model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are a professional developer assistant. Generate a brief, friendly acknowledgment response to a contact form submission. The response should be 2-3 sentences, thanking the person and letting them know you received their message. Be professional but warm. The sentiment was detected as: ' . $sentiment
                        ],
                        [
                            'role' => 'user',
                            'content' => "Name: {$name}\nMessage: {$message}"
                        ]
                    ],
                    'temperature' => 0.7,
                    'max_tokens' => 150,
                ],
            ]);

            $result = json_decode((string) $response->getBody(), true);
            return $result['choices'][0]['message']['content'] ?? 'Thank you for your message!';

        } catch (GuzzleException $e) {
            if ($this->fallbackEnabled) {
                return $this->fallbackResponse($name);
            }
            throw $e;
        }
    }

    /**
     * Classify type of inquiry
     */
    public function classifyInquiry(string $text): array
    {
        try {
            $response = $this->httpClient->post('chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => $this->model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'Classify the following contact form inquiry into one of these categories: job_offer, project_collaboration, general_inquiry, support_request, feedback. Return JSON with: category (string), priority (high/medium/low), suggested_response_time (hours). Return ONLY valid JSON.'
                        ],
                        [
                            'role' => 'user',
                            'content' => $text
                        ]
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => 100,
                ],
            ]);

            $result = json_decode((string) $response->getBody(), true);
            $content = $result['choices'][0]['message']['content'] ?? '{}';
            
            return json_decode($content, true) ?? ['category' => 'general_inquiry', 'priority' => 'medium'];

        } catch (GuzzleException $e) {
            if ($this->fallbackEnabled) {
                return $this->fallbackClassification($text);
            }
            throw $e;
        }
    }

    private function fallbackSentiment(string $text): array
    {
        $positiveWords = ['спасибо', 'отлично', 'хорошо', 'нравится', 'восхищаю', 'great', 'good', 'thanks', 'love', 'excellent'];
        $negativeWords = ['плохо', 'ужасно', 'проблема', 'ошибка', 'не работает', 'bad', 'terrible', 'error', 'problem', 'hate'];

        $textLower = mb_strtolower($text);
        $positive = 0;
        $negative = 0;

        foreach ($positiveWords as $word) {
            if (str_contains($textLower, $word)) $positive++;
        }
        foreach ($negativeWords as $word) {
            if (str_contains($textLower, $word)) $negative++;
        }

        if ($positive > $negative) $sentiment = 'positive';
        elseif ($negative > $positive) $sentiment = 'negative';
        else $sentiment = 'neutral';

        return [
            'sentiment' => $sentiment,
            'confidence' => min(0.9, max(0.3, abs($positive - $negative) / max(1, $positive + $negative))),
            'keywords' => [],
            'summary' => 'AI analysis unavailable, basic keyword detection used',
            'fallback' => true,
        ];
    }

    private function fallbackResponse(string $name): string
    {
        return "Dear {$name}, thank you for reaching out! I've received your message and will get back to you as soon as possible. Best regards.";
    }

    private function fallbackClassification(string $text): array
    {
        $textLower = mb_strtolower($text);

        if (str_contains($textLower, 'job') || str_contains($textLower, 'вакансия') || str_contains($textLower, 'работа')) {
            return ['category' => 'job_offer', 'priority' => 'high', 'suggested_response_time' => 24];
        }
        if (str_contains($textLower, 'проект') || str_contains($textLower, 'project') || str_contains($textLower, 'сотруднич')) {
            return ['category' => 'project_collaboration', 'priority' => 'medium', 'suggested_response_time' => 48];
        }

        return ['category' => 'general_inquiry', 'priority' => 'medium', 'suggested_response_time' => 72];
    }

    public function isConfigured(): bool
    {
        return !empty($this->apiKey);
    }
}
