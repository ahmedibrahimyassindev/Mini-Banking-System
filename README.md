# Mini Banking System

A backend-focused mini banking system built with Laravel. The project simulates core banking operations including authentication, bank accounts, deposits, withdrawals, transfers, transaction history, double-entry ledger accounting, beneficiaries, audit logs, Docker infrastructure, and Swagger API documentation.

This project is intended for learning and portfolio use. It is not a production banking platform and must not be used to process real money.

## Features

- User registration and login with Laravel Sanctum tokens
- Customer and admin roles
- Multiple bank accounts per customer
- Checking and savings accounts
- Account statuses: active, frozen, closed
- Deposits with ledger entries
- Withdrawals with balance validation, fees, and daily limits
- Transfers with idempotency keys, row locking, fees, and daily limits
- Double-entry ledger records
- Transaction history with filters
- Beneficiary management
- Audit logging for sensitive account operations
- Swagger/OpenAPI documentation
- Docker Compose stack with PostgreSQL, Redis, Kafka, Kafka UI, and queue worker

## Tech Stack

- PHP 8.3
- Laravel 13
- Laravel Sanctum
- PostgreSQL
- Redis
- Kafka
- Docker / Docker Compose
- L5 Swagger
- PHPUnit

## Local URLs

After starting Docker Compose:

- API: `http://localhost:8000`
- Swagger UI: `http://localhost:8000/api/documentation`
- Kafka UI: `http://localhost:8080`
- PostgreSQL: `localhost:5432`
- Redis: `localhost:6379`

## Getting Started

Clone the repository:

```bash
git clone https://github.com/ahmedibrahimyassindev/Mini-Banking-System.git
cd Mini-Banking-System
```

Start the full Docker stack:

```bash
docker compose up -d --build
```

The app container runs:

- Composer install when needed
- Laravel config clear
- Database migrations
- Swagger documentation generation
- Laravel development server on port `8000`

Check running containers:

```bash
docker compose ps
```

View app logs:

```bash
docker compose logs -f app
```

Stop the stack:

```bash
docker compose down
```

## Environment

The Docker setup uses these default services:

```env
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=mini_banking
DB_USERNAME=banking
DB_PASSWORD=banking

CACHE_STORE=redis
REDIS_HOST=redis
REDIS_PORT=6379
```

For local non-Docker development, update `.env` to match your local database and Redis hosts.

## API Overview

Base URL:

```text
/api/v1
```

Authentication:

```http
POST /register
POST /login
POST /logout
GET  /profile
```

Accounts:

```http
GET    /accounts
POST   /accounts
GET    /accounts/{id}
PATCH  /accounts/{id}
POST   /accounts/{id}/freeze
POST   /accounts/{id}/unfreeze
POST   /accounts/{id}/deposit
POST   /accounts/{id}/withdraw
```

Transfers:

```http
POST /transfers
GET  /transfers/{reference}
```

Transactions:

```http
GET /transactions
GET /transactions/{reference}
```

Beneficiaries:

```http
GET    /beneficiaries
POST   /beneficiaries
DELETE /beneficiaries/{id}
```

## Example Requests

Register:

```bash
curl -X POST http://localhost:8000/api/v1/register \
  -H "Content-Type: application/json" \
  -d '{"name":"Ahmed Ali","email":"ahmed@example.com","password":"password123"}'
```

Create account:

```bash
curl -X POST http://localhost:8000/api/v1/accounts \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"account_type":"CHECKING","currency":"EGP"}'
```

Deposit:

```bash
curl -X POST http://localhost:8000/api/v1/accounts/1/deposit \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Idempotency-Key: 87c5c6a0-3de9-4db7-a9e8-39153b453af2" \
  -H "Content-Type: application/json" \
  -d '{"amount":5000,"currency":"EGP"}'
```

Transfer:

```bash
curl -X POST http://localhost:8000/api/v1/transfers \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Idempotency-Key: 0f5af223-2b9d-497f-84de-f3a33fb39325" \
  -H "Content-Type: application/json" \
  -d '{"from_account":"ACC-10000001","to_account":"ACC-10000002","amount":1000,"currency":"EGP"}'
```

## Financial Integrity

Money movement is handled inside database transactions. Critical account rows are locked with `lockForUpdate()` to reduce race-condition risk during deposits, withdrawals, and transfers.

Every successful money movement creates ledger entries containing:

- Transaction ID
- Account ID
- Entry type: `DEBIT` or `CREDIT`
- Amount and currency
- Balance before
- Balance after

Financial endpoints support the `Idempotency-Key` header so retried requests can return the original transaction instead of creating duplicate financial records.

## Testing

Run tests inside the app container:

```bash
docker compose exec app php artisan test
```

Or locally:

```bash
php artisan test
```

## Useful Commands

Generate Swagger docs:

```bash
php artisan l5-swagger:generate
```

Run migrations:

```bash
php artisan migrate
```

Open a shell in the app container:

```bash
docker compose exec app sh
```

## Roadmap

- Add dedicated feature tests for authentication and banking flows
- Add transfer reversal/refund endpoints
- Add reconciliation command
- Add Kafka producers and consumers for banking events
- Add fraud detection rules
- Add admin dashboard endpoints

## License

This project is open-source and available for educational purposes.
