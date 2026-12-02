# KedaiStock

A small café stock tracker built with **Laravel 13**, **Breeze**, **MySQL** and **Tailwind CSS**.
This is a cut-down version of CaféStock: one module instead of four.

## What it does

- Login and register (every stock page requires a login)
- Dashboard: total items, low stock, expiring soon, expired
- Items CRUD: name, unit, quantity, low-stock level, expiry date
- Search by name and filter by status
- Status badges: **Expired**, **Expiring soon** (7 days), **Low stock**, **OK**

## Demo login

| Email | Password |
| --- | --- |
| `demo@kedaistock.test` | `kedaistock123` |

## Run it

```bash
cd C:\laragon\www\kedaistock
php artisan migrate --seed     # first time only
```

Open **http://localhost/kedaistock/public** (Laragon must be running).

See [SETUP_NOTES.md](SETUP_NOTES.md) for the full build walkthrough.
