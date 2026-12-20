# Store Price Ledger

A PHP and MySQL catalog for tracking prices at a family-owned sari-sari store.

## Requirements

- PHP 8.2 or newer with `mysqli`
- MySQL 8.0 or compatible MariaDB
- Apache (XAMPP is suitable for local development)
- Docker is optional

The application uses PHP MySQLi. It does not use MongoDB. Bootstrap, Font Awesome, and Google Fonts are loaded from CDNs by the pages.

## Local setup with XAMPP

1. Copy/clone this repository to `C:\xampp\htdocs\store_price_ledger` (or another folder under `htdocs`).
2. Start Apache and MySQL in the XAMPP Control Panel.
3. In phpMyAdmin, create a database named `store_price_ledger_db` using `utf8mb4`.
4. Import `schema.sql` in phpMyAdmin to create the tables with the required constraints and indexes.
5. The default local connection is `127.0.0.1:3306`, user `root`, and an empty password. If your local MySQL differs, set `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, and `DB_PORT` in the environment used by Apache.
6. Open `http://localhost/store_price_ledger/` (adjust the URL to match your folder name).
7. Signup is off by default. Temporarily set `ALLOW_PUBLIC_SIGNUP=true` in Apache's environment and restart Apache to create the first account, then set it back to `false` and restart. Every authenticated account can edit products because this single-store app has no roles; keep signup off except during account setup.

## Database schema

`schema.sql` is the source of truth for fresh installs. It creates the users, products, product activity, and login-throttle tables with `utf8mb4`, constraints, and indexes.

For existing installations, back up first, inspect and repair rows as described in each migration, then apply `001_product_integrity.sql`, `002_activity_and_recovery.sql`, `003_nonempty_product_names.sql`, and `004_login_session_security.sql` in order. Existing sessions will be asked to sign in again after migration 004.

## Configuration

The app reads these environment variables for the MySQL connection. Local XAMPP requests may use the documented localhost defaults. Requests on any other host require all five variables; there are no production credential fallbacks. `.env.example` shows the variable names and local values.

| Variable | Default | Description |
| --- | --- | --- |
| `DB_HOST` | `127.0.0.1` | MySQL host |
| `DB_USER` | `root` | MySQL username |
| `DB_PASS` | empty | MySQL password |
| `DB_NAME` | `store_price_ledger_db` | Database name |
| `DB_PORT` | `3306` | MySQL port |

`ALLOW_PUBLIC_SIGNUP` defaults to `false`. Set it to `true` only while creating accounts, then turn it off again.

Do not commit real credentials. `.env` files are ignored by Git, and PHP does not load `.env` files automatically; configure variables in Apache, Docker, or the hosting provider.

All POST forms include session-bound CSRF tokens. Forms with a missing or invalid token are rejected with HTTP 403.

Login is limited to 10 failed attempts per IP in a 15-minute window. Session cookies are HttpOnly and SameSite=Lax, are marked Secure over HTTPS, and idle sessions expire after 30 minutes. Changing a password invalidates other sessions on their next request.

## Docker

Build and run the app from the repository root:

```sh
docker build -t store-price-ledger .
docker run --rm -p 8080:80 \
  -e DB_HOST=host.docker.internal \
  -e DB_USER=root \
  -e DB_PASS=your-password \
  -e DB_NAME=store_price_ledger_db \
  -e DB_PORT=3306 \
  store-price-ledger
```

The MySQL database must be reachable from the container. On Linux, configure the database host/network appropriately instead of using `host.docker.internal` if it is unavailable.

## Features

- Browse and search the product catalog, with category filtering
- View catalog price statistics
- Sign in and change a password
- Authenticated users can add, edit, and delete products, including stock on hand
- Add and edit products through modal forms
- Search by product name or category and sort by name or price
- Review product activity and price/stock changes
- Restore recently deleted products for up to 30 days

Admin and user management pages are not included because role-based administration is not implemented. Planned work includes product size variations and bulk updates.

## Verification

Run `scripts/check-php.ps1` in PowerShell to lint every PHP file. For a local functional smoke check, start Apache/MySQL with the schema above and verify:

1. The catalog loads while signed out.
2. Temporarily enable signup as described above, create an account, disable signup again, and verify login plus the generic invalid-credentials message.
3. While signed in, create a product and confirm it appears in the catalog.
4. Edit its name, price, category, and stock on hand; confirm the new values appear.
5. Delete the test product and confirm it is gone.
6. Restore it from Activity and confirm it reappears in the catalog.
7. Check Activity for the create, edit, delete, and restore entries.
8. Change the password, sign out, and sign in using the new password.

## License

This project is privately used for a family business.
