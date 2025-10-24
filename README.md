<p align="center"><a href="#" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

## Приложение для работы с балансом пользователей (PHP / Laravel)

## Стек:
- `PHP 8.2`
- `Laravel 12`
- `PostgresSQL 14`
- `Docker / Docker Compose`

## Установка:
1. Склонировать репозиторий: `git clone https://github.com/Constantine1995/bank`
2. Скопировать `.env.example` в `.env` и настроить `Database`
3. Выполнить команды: <br>
`composer install`<br>
`php artisan key:generate`<br>
`docker-compose up --build`<br>
4. Выполнить миграции в контейнере:<br>
`docker exec -it app bash` <br>
`php artisan migrate`<br>

## Доступ к БД:
**Хост/IP:** localhost<br>
**Порт:** 5433<br>
**Имя БД:** postgres<br>
**Пользователь:** admin<br>
**Пароль:** <br>


## Структура API:
`POST /deposit` – Начисление средств пользователю<br>
`POST /api/withdraw` – Списание средств<br>
`POST /api/transfer` – Перевод между пользователями<br>
`GET /api/balance/{user_id}` – Получение баланса пользователя<br>


## Пример запроса:
```bash
curl --location 'http://0.0.0.0:85/api/deposit' \
--header 'Content-Type: application/json' \
--header 'Accept: application/json' \
--data '{
  "user_id": 2,
  "amount": 500.00,
  "comment": "Пополнение через карту"
}
'
```
## Тесты
Написаны `Feature/Unit` тесты

