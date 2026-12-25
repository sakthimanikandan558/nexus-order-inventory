# NEXUS — Order & Inventory Management System

NEXUS lets retail counters record sales against a shared product catalogue. A cashier can look up a customer by email, collect payment, issue a receipt and review earlier orders. PostgreSQL checks stock again at checkout so two counters cannot both sell the same last unit.

[API reference](docs/API.md) · [Technical decisions](docs/TECHNICAL_DECISIONS.md) · [Postman collection](docs/postman/NEXUS.postman_collection.json) · [AI prompt log](prompts/PROMPT_LOG.md)

| Screen | Local URL | What to try |
| --- | --- | --- |
| Create new order | [Open checkout](http://127.0.0.1:8000/) | Find a customer, add products and print a receipt |
| Order history | [Find orders](http://127.0.0.1:8000/orders/history) | Search by email and open a saved order |
| Inventory | [Review stock](http://127.0.0.1:8000/inventory) | Search by code or name and filter low or empty stock |

## Local installation

Use a local development machine with PostgreSQL running. The application has no sign-in or access controls. Use sample data and keep the server on localhost.

- 64-bit PHP 8.5 recommended. The locked dependencies require at least PHP 8.4.1. Enable PDO PostgreSQL, mbstring, XML, ctype, fileinfo, OpenSSL and the other extensions checked by Composer.
- Composer 2 and a PostgreSQL role with permission to create tables in both databases.
- Node.js 22.12+ and npm. The frontend uses Blade, Alpine.js 3, Tailwind CSS 4 and Vite 8.
- Internet access for dependencies and the Vite font download.

### 1. Install dependencies

Clone the repository using GitHub's **Code** menu. Run the commands from the directory containing `artisan`. For a fresh checkout only, create the local environment file.

```sh
composer install
php -r "copy('.env.example', '.env');"
php artisan key:generate
npm ci
npm run build
```

Keep an existing `.env` if you already have one. For live frontend changes, run `npm run dev` in a separate terminal.

### 2. Configure PostgreSQL

Create two empty databases with your PostgreSQL administrator account. Run each statement separately outside a transaction, using psql or a database client.

```sql
CREATE DATABASE nexus;
CREATE DATABASE nexus_testing;
```

Set the following values in `.env`. Substitute your local PostgreSQL username and password. Keep the generated `APP_KEY` and leave `DB_URL` unset.

```dotenv
APP_NAME=NEXUS
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=nexus
DB_USERNAME=postgres
DB_PASSWORD=
QUEUE_CONNECTION=database
MAIL_MAILER=log
LOG_CHANNEL=stack
LOG_STACK=single
INVENTORY_LOW_STOCK_THRESHOLD=10
```

The migrations use PostgreSQL check constraints. SQLite cannot run this schema unchanged.

### 3. Create tables and start Laravel

```sh
php artisan config:clear
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

In another terminal, from the same directory, start the queue worker.

```sh
php artisan queue:work database --queue=default
```

Open [checkout](http://127.0.0.1:8000/) and check [API health](http://127.0.0.1:8000/api/health). The health route confirms Laravel is responding. [Products](http://127.0.0.1:8000/api/products) also exercises the database.

## First sale

The seeders add eight products and four customers to an empty database. Running the seeders again preserves existing stock.

1. Enter `thomas@example.com` at checkout. The customer name should resolve to Thomas.
2. Add two units of Toothpaste (`PRD-001`). The subtotal is ₹100.00. Tax at 8% brings the total to ₹108.00.
3. Enter ₹120.00 and complete the sale. The receipt shows ₹12.00 change.
4. Look up the same email in Order History. Check that Toothpaste has fallen from 25 to 23 units in Inventory.
5. Look for the confirmation addressed to Thomas in `storage/logs/laravel.log` after the worker processes the job. The log mailer sends no external email.

To try a new customer, enter an unused example email and supply a name. To exercise insufficient stock, use the [Postman collection](docs/postman/NEXUS.postman_collection.json) on a disposable seeded database. The browser limits quantities to available stock.

## Assumptions

- One store uses a shared catalogue and INR prices before tax. Quantities are whole units. The server calculates prices, tax and change.
- Each normalized email identifies one customer. New customers need a name. Existing customer names stay unchanged.
- Repeated product lines are combined before stock checks and tax rounding. A shortage rejects the whole sale.
- The cashier screen requires sufficient cash. API clients may omit payment, which leaves both payment fields null.
- The low-stock API returns all products below the configured threshold.
  The inventory screen separates products with positive low stock from out-of-stock products using the optional `available_only` filter.
- Inventory is a read-only view. Orders reduce stock. Restocking, refunds, login and real email delivery are outside this exercise.

See [Technical decisions](docs/TECHNICAL_DECISIONS.md) for locking, receipt history, queue failures and limitations.

## Automated checks

**Use an isolated test database.** `phpunit.xml` forces PostgreSQL and `nexus_testing`. The suite uses `RefreshDatabase` and can recreate tables. Confirm that the configured host and role are local, `DB_URL` is unset and `nexus_testing` contains no valuable records.

```sh
php artisan config:clear
php artisan test
node --test tests/Frontend/nexus.test.mjs
```

To isolate rollback and stock cases, run `php artisan test --filter=OrderStockTest`. The PHP suite covers calculations, validation, database changes, pagination, Blade rendering and queued mail. The Node suite exercises client-side state and calculations.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| SQL error near `CONSTRAINT` | Confirm `DB_CONNECTION=pgsql` and clear cached configuration. |
| Missing Vite manifest or unstyled page | Run `npm ci` and `npm run build`. Remove a stale `public/hot` only if the Vite development server has stopped. |
| Sale succeeds but no confirmation appears | Check `meta.confirmation_queued`, the queue worker terminal and `php artisan queue:failed`. Restart workers after changing configuration. |
| Stock changed during checkout | Review the refreshed quantities and adjust the cart. If a request timed out, check history before resubmitting. |
