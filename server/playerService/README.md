# Player Service - Микросервис для работы с игроками

Микросервис для получения списка игроков. Структура организована в стиле Laravel.

## Структура проекта

```
playerService/
├── app/
│   ├── Config/
│   │   └── Database.php          # Класс для работы с БД (Singleton)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── PlayerController.php    # Контроллер для player endpoints
│   │   └── Middleware/
│   │       ├── CorsMiddleware.php    # CORS middleware
│   │       └── ErrorHandler.php      # Обработчик ошибок
│   └── Models/
│       └── Player.php            # Модель игрока
├── config/
│   └── env.php                   # Загрузчик переменных окружения
├── public/
│   └── index.php                 # Entry point приложения
├── routes/
│   └── api.php                   # Маршруты API
├── .env                          # Файл с приватными данными (не в git)
└── composer.json                 # Зависимости и автозагрузка
```

## Установка

1. Установите зависимости (если используются):
```bash
composer install
```

2. Создайте файл `.env` (можно скопировать из authService):
```bash
cp ../authService/.env .env
```

3. Настройте переменные окружения в `.env`:
```env
DB_HOST=localhost
DB_NAME=FCB
DB_USER=root
DB_PASS=root
DB_CHARSET=utf8

APP_ENV=development
APP_DEBUG=true
```

## Использование

### Получить список всех игроков
```bash
GET /players
```

Ответ:
```json
{
    "success": true,
    "count": 2,
    "data": [
        {
            "person_id": 3,
            "email": "joangarcia@fcbarcelona.com",
            "role_category": "player"
        },
        {
            "person_id": 4,
            "email": "player2@example.com",
            "role_category": "player"
        }
    ]
}
```

## Архитектура

Проект использует Laravel-подобную структуру с разделением на слои:

- **app/Http/Controllers** - обработка HTTP запросов
- **app/Models** - работа с данными
- **app/Http/Middleware** - промежуточная обработка (CORS, ошибки)
- **app/Config** - конфигурация приложения
- **routes/api.php** - определение маршрутов
- **public/index.php** - entry point приложения

## Запуск сервера

```bash
php -S localhost:8001 -t public
```

Сервер будет доступен по адресу: http://localhost:8001

