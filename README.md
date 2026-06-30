# Slot Booking API

Минимальный API бронирования слотов на Laravel 12.

## Требования

- PHP 8.2+
- Laravel 12
- MySQL 8+

## Запуск

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
API
Availability
curl http://127.0.0.1:8000/api/slots/availability \
  -H "Accept: application/json"
Create hold
curl -X POST http://127.0.0.1:8000/api/slots/1/hold \
  -H "Accept: application/json" \
  -H "Idempotency-Key: 11111111-1111-1111-1111-111111111111"
Repeat same hold
curl -X POST http://127.0.0.1:8000/api/slots/1/hold \
  -H "Accept: application/json" \
  -H "Idempotency-Key: 11111111-1111-1111-1111-111111111111"
Confirm hold
curl -X POST http://127.0.0.1:8000/api/holds/1/confirm \
  -H "Accept: application/json"
Cancel hold
curl -X DELETE http://127.0.0.1:8000/api/holds/1 \
  -H "Accept: application/json"
Защита от оверсела
Оверсел предотвращается атомарным обновлением:
UPDATE slots
SET remaining = remaining - 1
WHERE id = ? AND remaining > 0
Если количество измененных строк равно 0, API возвращает 409 Conflict.
Кеш
GET /slots/availability кешируется на 10 секунд.
Для защиты от cache stampede используется cache lock.
После confirm и cancel кеш инвалидируется.
```
