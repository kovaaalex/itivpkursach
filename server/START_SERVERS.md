# Инструкция по запуску серверов

## Структура микросервисов

```
server/
├── authService/      # Сервис аутентификации (порт 8000)
└── playerService/    # Сервис игроков (порт 8001)
```

## Роуты серверов

### Auth Service (порт 8000)

**Роуты:**
- `POST /login` - Вход пользователя
- `POST /register` - Регистрация пользователя
- `GET /verify` - Проверка токена
- `POST /verify` - Проверка токена

**Файл роутов:** `server/authService/routes/api.php`

### Player Service (порт 8001)

**Роуты:**
- `GET /players` - Список всех игроков
- `GET /players/{id}` - Игрок по ID
- `GET /players/stats/all` - Все игроки со статистикой
- `GET /players/{id}/stats` - Игрок со статистикой по ID

**Файл роутов:** `server/playerService/routes/api.php`

## Подготовка к запуску

### 1. Проверьте наличие .env файлов

Убедитесь, что в каждом сервисе есть файл `.env`:

**server/authService/.env:**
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

**server/playerService/.env:**
```env
DB_HOST=localhost
DB_NAME=FCB
DB_USER=root
DB_PASS=root
DB_CHARSET=utf8

APP_ENV=development
APP_DEBUG=true
```

Если файлов нет, создайте их вручную или скопируйте из примера.

### 2. Установите зависимости (если нужно)

```bash
# Auth Service
cd server/authService
composer install

# Player Service
cd ../playerService
composer install
```

## Запуск серверов

### Вариант 1: Запуск в отдельных терминалах (рекомендуется)

**Терминал 1 - Auth Service:**
```bash
cd server/authService
php -S localhost:8000 -t public
```

**Терминал 2 - Player Service:**
```bash
cd server/playerService
php -S localhost:8001 -t public
```

### Вариант 2: Запуск в фоновом режиме (Windows PowerShell)

**Auth Service:**
```powershell
cd server/authService
Start-Process powershell -ArgumentList "-NoExit", "-Command", "php -S localhost:8000 -t public"
```

**Player Service:**
```powershell
cd server/playerService
Start-Process powershell -ArgumentList "-NoExit", "-Command", "php -S localhost:8001 -t public"
```

### Вариант 3: Через batch файл (Windows)

Создайте файл `server/start-all.bat`:
```batch
@echo off
start "Auth Service" cmd /k "cd authService && php -S localhost:8000 -t public"
start "Player Service" cmd /k "cd playerService && php -S localhost:8001 -t public"
echo Серверы запущены!
pause
```

Затем запустите:
```bash
cd server
start-all.bat
```

## Проверка работы серверов

### Проверка Auth Service (http://localhost:8000)

**Тест регистрации:**
```bash
curl -X POST http://localhost:8000/register \
  -H "Content-Type: application/json" \
  -d "{\"email\":\"test@example.com\",\"password\":\"test123\"}"
```

**Тест входа:**
```bash
curl -X POST http://localhost:8000/login \
  -H "Content-Type: application/json" \
  -d "{\"email\":\"test@example.com\",\"password\":\"test123\"}"
```

### Проверка Player Service (http://localhost:8001)

**Тест списка игроков:**
```bash
curl http://localhost:8001/players
```

**Тест игроков со статистикой:**
```bash
curl http://localhost:8001/players/stats/all
```

**Тест игрока по ID:**
```bash
curl http://localhost:8001/players/3
```

## Запуск фронтенда

После запуска серверов, запустите фронтенд:

```bash
cd squad-frontend

# Python
python -m http.server 3000

# Или Node.js
npx http-server -p 3000
```

Откройте в браузере: `http://localhost:3000`

## Порты

- **Auth Service**: `8000`
- **Player Service**: `8001`
- **Frontend**: `3000`

## Устранение проблем

### Ошибка "Route not found"
- Проверьте, что сервер запущен на правильном порту
- Убедитесь, что путь запроса соответствует роутам в `routes/api.php`

### Ошибка подключения к БД
- Проверьте настройки в `.env` файле
- Убедитесь, что MySQL сервер запущен
- Проверьте, что база данных `FCB` существует

### Ошибка ".env file not found"
- Создайте файл `.env` в корне каждого сервиса
- Используйте примеры выше

### CORS ошибки
- Убедитесь, что CORS middleware включен (он уже есть в коде)
- Проверьте, что фронтенд обращается к правильным адресам API

