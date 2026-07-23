# BitMine

BitMine is a PHP/MySQL-based cryptocurrency mining platform prototype built for local deployment. It includes user, moderator, and admin interfaces for managing miners, deposits, withdrawals, referrals, and dashboard analytics.

## Key Features

- User registration and login
- User dashboard with mining profits, referrals, and withdrawal history
- Deposit pages for mobile money and USDT
- Miner plans and purchase flow
- Withdrawal request flow and admin moderation
- Admin panel for managing users, deposits, withdrawals, and settings
- Moderator panel for managing assigned users and referrals
- Support ticket system and transaction records
- CSRF protection and database helper utilities

## Project Structure

- `index.php` — Public homepage entry point
- `login.php`, `register.php`, `logout.php` — Authentication flow
- `config/` — Configuration, database connection, and helper functions
- `api/` — API endpoints for price fetching, CAPTCHA verification, and spin handling
- `user/` — Authenticated user pages
- `moderator/` — Moderator dashboard and tools
- `bitportal/` — Admin dashboard and management pages
- `cron/` — Scheduled earnings processing
- `schema.sql` — MySQL database schema and initial seed data

## Requirements

- PHP 8.x
- MySQL / MariaDB
- Apache / XAMPP
- Web browser

## Setup

1. Copy the `bitmine` folder into your local web server directory, for example `htdocs/bitmine` in XAMPP.
2. Create a MySQL database named `bitmine`.
3. Import `schema.sql` into the database.
4. Update database credentials in `config/db.php` if needed.
5. Open `http://localhost/bitmine` in your browser.

## Default Admin

- Username: `admin`
- Password: `Admin@123`

## Notes

- This project is designed for local development and testing.
- Use secure credentials and HTTPS if deployed publicly.
- Review and improve validation, authentication, and security before production use.

## License

This repository does not include a license file. Add one if you want to define reuse permissions.
