# EventBooker (Laravel 12)

## Setup

1. Clone
2. `composer install`
3. `cp .env.example .env` and set DB settings
4. `php artisan key:generate`
5. `php artisan migrate --seed`
6. `php artisan queue:work` (for queued notifications) or use `QUEUE_CONNECTION=sync` during dev
7. `php artisan serve`

## Auth

-   Uses Sanctum token authentication.

### Default Login Credentials

| Role           | Name            | Email                    | Password   |
| -------------- | --------------- | ------------------------ | ---------- |
| **Admin1**     | Admin User 1    | `admin1@example.com`     | `12345678` |
| **Admin2**     | Admin User 2    | `admin2@example.com`     | `12345678` |
| **Organizer1** | Organizer One   | `organizer1@example.com` | `12345678` |
| **Organizer3** | Organizer Two   | `organizer2@example.com` | `12345678` |
| **Organizer3** | Organizer Three | `organizer3@example.com` | `12345678` |

> Use these credentials to log in via Postman or any frontend client.  
> After logging in, you’ll receive a Sanctum token to authenticate API requests.

## Features

-   Events, Tickets, Bookings, Payments (mock)
-   Role-based access: admin, organizer, customer
-   Prevent double booking middleware
-   PaymentService to simulate payments
-   Notifications queued on booking confirmation

## Tests

`php artisan test`
