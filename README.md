# Developer Landing API

Backend API для лендинг-презентации разработчика с интеграцией AI-инструментов.

## Стек технологий

| Компонент | Технология |
|-----------|------------|
| **Backend** | PHP 8.1+, Slim Framework 4 |
| **AI** | OpenAI API (gpt-4o-mini) |
| **HTTP Client** | Guzzle 7 |
| **Логирование** | Monolog 3 |
| **Валидация** | Respect Validation |
| **Переменные окружения** | vlucas/phpdotenv |

## Структура проекта

```
landing/
├── public/
│   └── index.php              # Точка входа
├── src/
│   ├── Config/
│   │   ├── Dependencies.php   # DI контейнер
│   │   ├── Cors.php           # CORS middleware
│   │   ├── Error.php          # Error handler
│   │   └── LoggerFactory.php  # Monolog factory
│   ├── Controllers/
│   │   ├── ContactController.php
│   │   ├── HealthController.php
│   │   └── MetricsController.php
│   ├── Services/
│   │   ├── AiService.php      # OpenAI интеграция
│   │   ├── ContactService.php # Бизнес-логика контактов
│   │   ├── MetricsService.php # Статистика
│   │   └── RateLimiter.php    # Rate limiting
│   └── Middleware/
│       └── RequestLoggerMiddleware.php
├── storage/
│   ├── logs/                  # Логи приложения
│   ├── metrics/               # Метрики
│   └── rate_limit/            # Rate limiting данные
├── .env.example               # Пример конфигурации
├── .env                       # Ваша конфигурация
├── composer.json
└── Postman_Collection.json    # Примеры запросов
```

## Установка и запуск

### 1. Клонирование и установка зависимостей

```bash
git clone <repository-url>
cd landing

# Установка Composer (если не установлен)
# https://getcomposer.org/download/

composer install
```

### 2. Настройка переменных окружения

```bash
# Копирование шаблона конфигурации
cp .env.example .env

# Редактирование .env файла
```

**Обязательные настройки:**

```env
APP_ENV=development
APP_DEBUG=true
OPENAI_API_KEY=your_openai_api_key_here  # Опционально для AI
```

### 3. Настройка веб-сервера

**XAMPP (рекомендуется):**

1. Скопируйте папку `landing` в `C:\xampp\htdocs\`
2. Откройте `http://localhost/landing/public`
3. Убедитесь, что Apache запущен

**PHP встроенный сервер (для разработки):**

```bash
# Из корня проекта
php -S localhost:8080 -t public
```

**Docker (альтернатива):**

```bash
docker run -p 8080:80 -v $(pwd):/var/www/html php:8.1-apache
```

### 4. Проверка работоспособности

```bash
curl http://localhost:8080/api/health
```

Ответ должен содержать `"status": "healthy"`.

## API Эндпоинты

### Health Check

**GET** `/api/health`

Проверка статуса сервиса и его компонентов.

```bash
curl http://localhost:8080/api/health
```

**Ответ (200 OK):**
```json
{
    "success": true,
    "data": {
        "status": "healthy",
        "timestamp": "2026-07-17T12:00:00+00:00",
        "version": "1.0.0",
        "services": {
            "api": "operational",
            "ai": "configured",
            "email": "configured"
        }
    }
}
```

### Submit Contact Form

**POST** `/api/contact`

Отправка формы обратной связи с AI-анализом.

**Request Body:**
```json
{
    "name": "John Doe",
    "phone": "+1 234 567 8900",
    "email": "john@example.com",
    "comment": "Hello! I am interested in your services."
}
```

**Валидация:**
- `name` — обязательное, минимум 2 символа
- `phone` — обязательное, формат: цифры, пробелы, +, -, ()
- `email` — обязательное, валидный email
- `comment` — опционально, максимум 2000 символов

**Ответ (201 Created):**
```json
{
    "success": true,
    "message": "Contact form submitted successfully",
    "data": {
        "name": "John Doe",
        "email": "john@example.com",
        "sentiment": "positive",
        "category": "project_collaboration",
        "ai_response": "Dear John, thank you for reaching out! I've received your message...",
        "timestamp": "2026-07-17T12:00:00+00:00"
    }
}
```

**Ошибки:**
- `400` — Невалидный JSON
- `422` — Ошибка валидации
- `429` — Rate limit превышен

### Get Metrics

**GET** `/api/metrics`

Получение статистики по обращениям.

```bash
curl http://localhost:8080/api/metrics
```

**Ответ (200 OK):**
```json
{
    "success": true,
    "data": {
        "total_contacts": 15,
        "sentiments": {
            "positive": 10,
            "negative": 2,
            "neutral": 3,
            "unknown": 0
        },
        "categories": {
            "job_offer": 5,
            "project_collaboration": 8,
            "general_inquiry": 2
        },
        "hourly_distribution": [0, 0, 0, ...],
        "last_updated": "2026-07-17T12:00:00+00:00"
    }
}
```

## AI-интеграция

### Функции

1. **Анализ тональности (Sentiment Analysis)**
   - Определяет: positive, negative, neutral
   - Возвращает confidence score
   - Извлекает ключевые слова

2. **Классификация запроса (Inquiry Classification)**
   - Типы: job_offer, project_collaboration, general_inquiry, support_request, feedback
   - Приоритет: high, medium, low
   - Время ответа

3. **Генерация ответа**
   - Персонализированный ответ на обращение
   - Учитывает тональность сообщения

### Промпты

**Анализ тональности:**
```
You are a sentiment analysis expert. Analyze the sentiment of the following text and return a JSON object with: sentiment (positive/negative/neutral), confidence (0-1), keywords (array of key terms), summary (brief summary of the message). Return ONLY valid JSON, no markdown.
```

**Классификация:**
```
Classify the following contact form inquiry into one of these categories: job_offer, project_collaboration, general_inquiry, support_request, feedback. Return JSON with: category (string), priority (high/medium/low), suggested_response_time (hours). Return ONLY valid JSON.
```

### Fallback механизм

Если OpenAI API недоступен:
- Анализ тональности: определение по ключевым словам (спасибо, хорошо → positive; плохо, ошибка → negative)
- Классификация: определение по ключевым словам (job, вакансия → job_offer)
- Генерация ответа: стандартный шаблон

```env
AI_FALLBACK_ENABLED=true  # Включить fallback
```

## Хранение данных

### Логи

Файл: `storage/logs/app.log`

Формат:
```
[2026-07-17T12:00:00.000000+00:00] app.INFO: HTTP Request {"method":"POST","uri":"/api/contact","status":201,"duration_ms":152.34,"ip":"127.0.0.1"}
```

### Контакты

Файл: `storage/logs/contacts.json`

```json
[
    {
        "timestamp": "2026-07-17T12:00:00+00:00",
        "name": "John Doe",
        "email": "john@example.com",
        "phone": "+1 234 567 8900",
        "sentiment": "positive",
        "category": "project_collaboration"
    }
]
```

### Rate Limiting

Папка: `storage/rate_limit/`

Хранит файлы по IP-адресам с таймстемпами запросов. Автоматическая очистка устаревших записей.

**Настройка в .env:**
```env
RATE_LIMIT_MAX_REQUESTS=10
RATE_LIMIT_WINDOW_SECONDS=60
```

## Архитектура

### Паттерны

- **MVC**: Controllers → Services → Storage
- **Dependency Injection**: Slim DI Container
- **Middleware Pipeline**: CORS → Request Logger → Routes → Error Handler
- **Service Layer**: Бизнес-логика изолирована в Services
- **Repository Pattern**: Хранение данных в JSON файлах

### Цикл обработки запроса

```
Request → CORS → Rate Limit → Controller → Validation → AI Analysis → Business Logic → Response
                                    ↓                                    ↓
                              Error Handler ←──────────────────── Exception
```

## Безопасность

- **Валидация**: Все входные данные валидируются
- **Санитизация**: HTML теги и спецсимволы экранируются
- **Rate Limiting**: Защита от спама
- **CORS**: Настроен список разрешенных origins
- **Env variables**: Секреты не хардкодятся

## Что сделано с помощью AI

### Генерированные части:
- Структура Slim Framework приложения
- Шаблон для DI Container
- Базовая структура контроллеров
- OpenAI API интеграция

### Ручные правки:
- Кастомная логика fallback для русского языка
- Валидация телефона с учетом формата
- Логирование в JSON для удобства парсинга
- Rate limiting через файловую систему

### Промпты для генерации:
- "Create Slim 4 PHP project structure with PSR-4 autoloading"
- "Implement OpenAI API integration with sentiment analysis"
- "Create file-based rate limiter in PHP"
- "Write REST API controller with validation"

## Лицензия

MIT License
