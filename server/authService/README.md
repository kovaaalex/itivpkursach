# Auth Service - Микросервис аутентификации

Микросервисная структура для аутентификации пользователей с использованием JWT токенов. Структура организована в стиле Laravel.

## Структура проекта

```
authService/
├── app/
│   ├── Config/
│   │   └── Database.php          # Класс для работы с БД (Singleton)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── AuthController.php    # Контроллер для auth endpoints
│   │   └── Middleware/
│   │       ├── CorsMiddleware.php    # CORS middleware
│   │       └── ErrorHandler.php      # Обработчик ошибок
│   ├── Models/
│   │   └── User.php              # Модель пользователя
│   └── Services/
│       ├── AuthService.php       # Бизнес-логика аутентификации
│       └── TokenService.php      # Сервис для работы с JWT
├── config/
│   ├── database.php              # Класс для работы с БД (Singleton)
│   ├── dp.php                    # Legacy конфигурация (deprecated)
│   └── env.php                   # Загрузчик переменных окружения
├── public/
│   └── index.php                 # Entry point приложения
├── routes/
│   └── api.php                   # Маршруты API
├── .env                          # Файл с приватными данными (не в git)
├── .env.example                  # Пример конфигурации
└── composer.json                 # Зависимости и автозагрузка
```

## Установка

1. Установите зависимости:
```bash
composer install
```

2. Создайте файл `.env` на основе `.env.example`:
```bash
cp .env.example .env
```

3. Настройте переменные окружения в `.env`:
```env
DB_HOST=localhost
DB_NAME=FCB
DB_USER=root
DB_PASS=root
DB_CHARSET=utf8

JWT_SECRET=your_secret_key_here_change_in_production
JWT_EXPIRATION=3600

APP_ENV=development
APP_DEBUG=true
```

## Использование

### Регистрация
```bash
POST /public/register
Content-Type: application/json

{
    "email": "user@example.com",
    "password": "password123",
    "role_category": "player"  // опционально
}
```

### Вход
```bash
POST /public/login
Content-Type: application/json

{
    "email": "user@example.com",
    "password": "password123"
}
```

Ответ:
```json
{
    "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "user": {
        "person_id": 1,
        "email": "user@example.com",
        "role": "player"
    }
}
```

### Проверка токена
```bash
GET /public/verify
Authorization: Bearer <token>
```

## Архитектура

Проект использует Laravel-подобную структуру с разделением на слои:

- **app/Http/Controllers** - обработка HTTP запросов
- **app/Services** - бизнес-логика
- **app/Models** - работа с данными
- **app/Http/Middleware** - промежуточная обработка (CORS, ошибки)
- **app/Config** - конфигурация приложения
- **routes/api.php** - определение маршрутов
- **public/index.php** - entry point приложения

## Безопасность

- Приватные данные вынесены в `.env` файл
- `.env` добавлен в `.gitignore`
- Пароли хэшируются с помощью `password_hash()`
- JWT токены с настраиваемым временем жизни
- Валидация входных данных
- Обработка ошибок без раскрытия внутренних деталей

## Зависимости

- `firebase/php-jwt` - для работы с JWT токенами

