# Orly

REST API for an online shop, built with Laravel. It covers the product catalogue, user accounts and a staff area.

> **Project status:** in progress. The catalogue, login, cart, checkout and staff management work. No payment provider is connected.

## What works today

| Area | Endpoints | State |
| --- | --- | --- |
| Accounts | `POST /register`, `POST /login`, `POST /logout`, `GET /me` | Works |
| Catalogue | `GET /products`, `GET /products/{id}`, `GET /categories`, `GET /categories/{id}` | Works |
| Catalogue management, staff only | `POST`, `PUT` and `DELETE` on `/products` and `/categories` | Works |
| User management, staff only | `/users` | Works |
| Cart | `GET /cart`, and `POST`, `PUT` and `DELETE` on `/cart/items` | Works, each customer has their own cart |
| Orders | `POST /orders`, `GET /orders/{orderId}` | Works. Customers see their own orders, staff see all. The stock is checked but not reduced. |
| Payment, staff only | `POST /orders/{orderId}/payment` | Staff record the result by hand |

All addresses start with `/api`. Example requests are in [API_Documentation](API_Documentation).

## Architecture

- **`app/`** contains the Laravel application.
- Controllers receive the requests and call services, which hold the business logic.
- Login uses Laravel Passport. The access token is stored in an `HttpOnly` cookie.
- A `staff` middleware protects the management routes.

UML: [class diagram](Docs/CLASS_DIAGRAM.pdf) and [use case diagram](Docs/USE_CASE.pdf)

## Tech stack

PHP 8.2 or later, Laravel 12, Laravel Passport 13, Eloquent. SQLite by default, and MySQL can be used instead. A Dockerfile and a Compose file with Nginx are included.

## Getting started

You need PHP 8.2 or later with Composer.

```bash
git clone https://github.com/Benfill/orly_laravel.git
cd orly_laravel/app
composer install
cp .env.example .env
mkdir -p storage/framework/views storage/framework/sessions storage/framework/cache/data
touch database/database.sqlite
php artisan key:generate
php artisan migrate --seed
php artisan passport:keys
php artisan passport:client --personal
php artisan serve
```

The API listens on <http://127.0.0.1:8000/api>. Never commit the `.env` file or the keys that Passport creates in `storage/`.

## Tests

The project has 10 tests: 8 for access rules, cart, checkout and login, and Laravel's 2 example tests. They use SQLite in memory. All passed on 23 December 2026.

## Author

[Anass Benfillous](https://github.com/Benfill)
