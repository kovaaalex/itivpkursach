# Squad Frontend - Фронтенд для подбора состава

Простой фронтенд на HTML, CSS и JavaScript для работы с системой подбора состава футболистов.

## Структура проекта

```
squad-frontend/
├── index.html          # Главная страница
├── styles/
│   └── main.css       # Стили
├── js/
│   ├── api.js         # API функции
│   ├── auth.js        # Функции аутентификации
│   ├── players.js     # Функции работы с игроками
│   └── main.js        # Инициализация
└── README.md
```

## Функционал

- **Главная страница** - список всех игроков с основной информацией
- **Модальное окно игрока** - детальная информация и статистика
- **Авторизация** - вход и регистрация через модальные окна
- **Адаптивный дизайн** - работает на всех устройствах

## Использование

1. Откройте `index.html` в браузере или используйте локальный сервер:

```bash
# Python
python -m http.server 3000

# Node.js (http-server)
npx http-server -p 3000
```

2. Откройте в браузере: `http://localhost:3000`

## API Endpoints

Фронтенд использует два микросервиса:

- **Auth Service**: `http://localhost:8000`
  - POST `/login` - вход
  - POST `/register` - регистрация
  - GET `/verify` - проверка токена

- **Player Service**: `http://localhost:8001`
  - GET `/players` - список игроков
  - GET `/players/stats/all` - список игроков со статистикой
  - GET `/players/{id}/stats` - игрок со статистикой

## Настройка

Измените адреса API в файле `js/api.js`:

```javascript
const API_CONFIG = {
    AUTH_SERVICE: 'http://localhost:8000',
    PLAYER_SERVICE: 'http://localhost:8001'
};
```

