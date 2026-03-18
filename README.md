# Slot Booking API

API бронирования слотов доставки с защитой от oversell, cache stampede protection и идемпотентностью операций.

## Стек

- **Laravel 12** / PHP 8.2+
- **SQLite** (файловая БД, zero-config)
- Clean Architecture: тонкие контроллеры, сервисный слой

## Установка

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed --class=SlotSeeder
php artisan serve
```

## API Эндпоинты

| Метод  | URL                          | Описание                |
|--------|------------------------------|-------------------------|
| GET    | `/api/slots/availability`    | Доступные слоты         |
| POST   | `/api/slots/{id}/hold`       | Создать бронь (hold)    |
| POST   | `/api/holds/{id}/confirm`    | Подтвердить бронь       |
| DELETE | `/api/holds/{id}`            | Отменить бронь          |

## Примеры использования

### Получить доступные слоты
```bash
curl -s http://localhost:8000/api/slots/availability | jq
```

### Создать бронь (с идемпотентностью)
```bash
curl -s -X POST http://localhost:8000/api/slots/1/hold \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: order-12345" | jq
```

### Подтвердить бронь
```bash
curl -s -X POST http://localhost:8000/api/holds/{hold_id}/confirm \
  -H "Content-Type: application/json" | jq
```

### Отменить бронь
```bash
curl -s -X DELETE http://localhost:8000/api/holds/{hold_id} | jq
```

## Архитектура

```
app/
├── Enums/
│   └── HoldStatus.php          # PHP 8.1 backed enum (held/confirmed/cancelled)
├── Http/Controllers/Api/
│   ├── AvailabilityController.php  # GET availability (invokable)
│   └── HoldController.php         # POST hold, POST confirm, DELETE cancel
├── Models/
│   ├── Slot.php                # Слот доставки (capacity, remaining)
│   └── Hold.php                # Бронь (UUID PK, HasUuids trait)
└── Services/
    └── SlotService.php         # Вся бизнес-логика
```

## Ключевые архитектурные решения

### 1. Cache Stampede Protection
При истечении кеша сотни запросов могут одновременно обратиться к БД. Решение: `Cache::lock()` с double-check pattern — первый процесс захватывает лок и перестраивает кеш, остальные ждут.

### 2. Идемпотентность (Idempotency-Key)
Заголовок `Idempotency-Key` гарантирует, что повторный запрос с тем же ключом вернёт существующий результат без создания дубликата. Проверка выполняется дважды — до и внутри транзакции для полной защиты от race conditions.

### 3. Защита от Oversell (атомарный декремент)
Два уровня защиты:
- **Пессимистичная блокировка**: `Slot::lockForUpdate()` (SELECT FOR UPDATE) — пока транзакция работает со строкой, другие ждут.
- **Атомарный декремент**: `UPDATE slots SET remaining = remaining - 1 WHERE remaining > 0` — если `remaining` уже 0, `affected rows = 0`, операция отклоняется.

### 4. Автоматическая отмена просроченных холдов
При попытке подтвердить просроченный холд (TTL 5 минут) — он автоматически отменяется, место возвращается в слот.

## Визуальный дашборд (бонус)

При запуске `php artisan serve` откройте `http://localhost:8000` в браузере — интерактивный дашборд в стиле Filament:

- Карточки статистики (слоты, свободные места, активные холды)
- Таблица слотов с progress bar заполненности и кнопкой Hold
- Таблица холдов с кнопками Confirm / Cancel
- Toast-уведомления при каждом действии
- API Log — лог всех HTTP-запросов
- Кнопка «Reset DB» для сброса данных

Дашборд — фронтенд-клиент API (Tailwind CSS + Alpine.js, без сборки).

## HTTP-коды ответов

| Код | Значение                                    |
|-----|---------------------------------------------|
| 200 | Успешная операция                           |
| 201 | Hold создан                                 |
| 409 | Конфликт (нет мест / hold expired / уже подтверждён) |
| 404 | Слот или hold не найден                     |

## Модель данных

### slots
| Поле      | Тип              | Описание                    |
|-----------|------------------|-----------------------------|
| id        | bigint (PK)      | Автоинкремент               |
| name      | varchar          | Название маршрута           |
| date      | date             | Дата рейса                  |
| capacity  | unsigned int     | Общая вместимость           |
| remaining | unsigned int     | Свободных мест (денормализация) |

### holds
| Поле            | Тип           | Описание                        |
|-----------------|---------------|---------------------------------|
| id              | uuid (PK)     | UUID (непредсказуемый)          |
| slot_id         | FK -> slots   | Связь со слотом                 |
| idempotency_key | varchar (UQ)  | Ключ идемпотентности            |
| status          | enum          | held / confirmed / cancelled    |
| expires_at      | timestamp     | Срок действия холда (5 мин)     |
