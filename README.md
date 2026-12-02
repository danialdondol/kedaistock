# KedaiStock

A medium-sized café stock tracker built with **Laravel 13**, **Breeze**, **MySQL**,
**Bootstrap 5** and **Tailwind CSS**. Same idea as CaféStock, reduced to one coherent
app instead of a team-sized project.

**Full build walkthrough: [TUTORIAL.md](TUTORIAL.md)** — every command and file,
from `composer create-project` to the live tunnel.

## What it does

- Public home page with live stock, status badges and category filter
- Login and register (every staff page requires a login)
- Dashboard: total items, low stock, expiring soon, expired, recent movements
- Items CRUD with category, supplier, quantity, low-stock level and expiry date
- Categories and suppliers CRUD with item counts
- Stock log: record stock in/out; item quantity updates in a DB transaction
- Search and filter items by name, category, supplier and status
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
The home page is public; the dashboard and stock pages need the demo login.

## Tests

```bash
php artisan test
```

33 tests: home page, item CRUD, stock transactions, category assignment,
Breeze auth and profile.
