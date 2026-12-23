# Orly

REST API for an online shop, built with Laravel. It covers the product catalogue, user accounts and a staff area.

> **Project status:** in progress. The catalogue, login and staff management work. The cart does not, so an order cannot be placed yet. Payments are simulated.

## What works today

| Area | Endpoints | State |
| --- | --- | --- |
| Accounts | `POST /register`, `POST /login`, `POST /logout`, `GET /me` | Works |
| Catalogue | `GET /products`, `GET /products/{id}`, `GET /categories`, `GET /categories/{id}` | Works |
| Catalogue management, staff only | `POST`, `PUT` and `DELETE` on `/products` and `/categories` | Works |
| User management, staff only | `/users` | Works |
| Cart | `/cart`, `/cart/items` | Not finished: the routes and the controller do not match |
| Orders | `POST /orders` | Not finished: it needs a cart |
| Payment | `POST /orders/{orderId}/payment` | Simulation only, no payment provider is connected |

All addresses start with `/api`. Example requests are in [API_Documentation](API_Documentation), which describes the target API, so some of them do not work yet.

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

Only Laravel's two example tests exist. On 23 December 2026 one passed and the other, which opens the home address, failed.

## Author

[Anass Benfillous](https://github.com/Benfill)
