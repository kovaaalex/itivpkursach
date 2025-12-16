# Документация по роутам

## Auth Service (порт 8000)

### POST /login
Вход пользователя в систему.

**Request:**
```json
{
    "email": "user@example.com",
    "password": "password123"
}
```

**Response:**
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

### POST /register
Регистрация нового пользователя или обновление пароля существующего.

**Request:**
```json
{
    "email": "user@example.com",
    "password": "password123",
    "role_category": "player"
}
```

**Response:**
```json
{
    "status": "created",
    "message": "User registered successfully"
}
```

### GET /verify
Проверка JWT токена.

**Headers:**
```
Authorization: Bearer <token>
```

**Или через query параметр:**
```
GET /verify?token=<token>
```

**Response:**
```json
{
    "valid": true,
    "data": {
        "person_id": 1,
        "email": "user@example.com",
        "role": "player",
        "iat": 1234567890,
        "exp": 1234571490
    }
}
```

---

## Player Service (порт 8001)

### GET /players
Получить список всех игроков (без статистики).

**Response:**
```json
{
    "success": true,
    "count": 2,
    "data": [
        {
            "person_id": 3,
            "first_name": "Joan",
            "last_name": "Garcia",
            "date_of_birth": "1995-05-15",
            "nationality": "Spanish",
            "role_category": "player",
            "contract_start_date": "2023-01-01",
            "contract_end_date": "2025-12-31",
            "image_url": null,
            "salary": 50000.00,
            "email": "joangarcia@fcbarcelona.com",
            "picture": null
        }
    ]
}
```

### GET /players/{id}
Получить игрока по ID (без статистики).

**Пример:** `GET /players/3`

**Response:**
```json
{
    "success": true,
    "data": {
        "person_id": 3,
        "first_name": "Joan",
        "last_name": "Garcia",
        ...
    }
}
```

### GET /players/stats/all
Получить всех игроков со статистикой.

**Response:**
```json
{
    "success": true,
    "count": 2,
    "data": [
        {
            "person_id": 3,
            "first_name": "Joan",
            "last_name": "Garcia",
            ...
            "stats": {
                "id": 1,
                "player_id": 3,
                "pace": 85,
                "crossing": 70,
                "shooting": 80,
                "finishing": 75,
                "shot_accuracy": 78,
                "passing": 82,
                "creativity": 88,
                "teamwork": 90,
                "dribbling": 85,
                "strength": 75,
                "tackling": 60,
                "interceptions": 65,
                "blocked_shots": 55,
                "forward_heading": 70,
                "stamina": 88
            }
        }
    ]
}
```

### GET /players/{id}/stats
Получить игрока со статистикой по ID.

**Пример:** `GET /players/3/stats`

**Response:**
```json
{
    "success": true,
    "data": {
        "person_id": 3,
        "first_name": "Joan",
        "last_name": "Garcia",
        ...
        "stats": {
            "id": 1,
            "player_id": 3,
            "pace": 85,
            ...
        }
    }
}
```

---

## Быстрый старт

1. **Запустите серверы:**
   ```bash
   cd server
   start-all.bat
   ```

2. **Проверьте работу:**
   - Auth Service: http://localhost:8000
   - Player Service: http://localhost:8001

3. **Запустите фронтенд:**
   ```bash
   cd squad-frontend
   python -m http.server 3000
   ```

4. **Откройте в браузере:** http://localhost:3000

