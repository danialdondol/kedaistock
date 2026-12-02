# How this project was actually built

A record of the real steps, in order. Useful if you want to repeat it.

## 1. Tools and what each one does

| Tool | Job here |
| --- | --- |
| **Laragon** | Runs Apache, PHP 8.3 and MySQL. Serves `C:\laragon\www` at `http://localhost`. |
| **PHP 8.3** | Runs Laravel and Artisan. |
| **Composer** | Downloads Laravel and PHP packages into `vendor/`. |
| **Laravel 13** | Back end: routing, models, controllers, migrations, validation. |
| **Laravel Breeze** | Pre-built login/register/profile screens + Tailwind layout. |
| **MySQL 8.4** | Stores `users` and `items`. |
| **phpMyAdmin** | Browser UI for that database. |
| **Node + Vite** | Compiles Tailwind CSS and JS into `public/build`. |
| **VS Code** | Editor. Open the folder `C:\laragon\www\kedaistock`. |
| **Git + GitHub** | Version control and remote backup. |

## 2. Create the Laravel app

```bash
cd C:\laragon\www
composer create-project laravel/laravel kedaistock
cd kedaistock
composer require laravel/breeze --dev
php artisan breeze:install blade
```

`breeze:install blade` writes the auth controllers, routes and Blade views,
then installs npm packages and runs `npm run build` for you.
The compiled CSS/JS land in `public/build/` (not committed to Git).

## 3. Create the database

Option A — phpMyAdmin:

1. Start Laragon (**Start All**).
2. Open **http://localhost/phpmyadmin**.
3. Log in as `root` with an empty password.
4. **New** → database name `kedaistock` → collation `utf8mb4_unicode_ci` → **Create**.

Option B — command line (what was used here):

```bash
mysql -uroot -e "CREATE DATABASE kedaistock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Then point Laravel at it in `.env`:

```env
APP_NAME=KedaiStock
APP_URL=http://localhost/kedaistock/public

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kedaistock
DB_USERNAME=root
DB_PASSWORD=
```

## 4. Build the one module

```bash
php artisan make:model Item -m
php artisan make:controller ItemController --resource
```

Then wrote, by hand:

| File | What it holds |
| --- | --- |
| `database/migrations/*_create_items_table.php` | `items` table columns |
| `app/Models/Item.php` | fillable fields + `status` accessor (the badge rule) |
| `app/Http/Controllers/ItemController.php` | index/create/store/edit/update/destroy |
| `routes/web.php` | dashboard query + `Route::resource('items', ...)` |
| `database/seeders/DatabaseSeeder.php` | demo user + 12 items |
| `resources/views/items/*.blade.php` | list, add, edit, shared form |
| `resources/views/dashboard.blade.php` | four counters + recent items |
| `resources/views/layouts/navigation.blade.php` | "Items" nav link |

The status rule lives in one place — `Item::getStatusAttribute()`:

1. expiry date before today → `expired`
2. expiry date within 7 days → `expiring`
3. quantity at or below low-stock level → `low`
4. otherwise → `ok`

## 5. Create tables and demo data

```bash
php artisan migrate --seed
```

That runs every file in `database/migrations/` and then `DatabaseSeeder`.
To wipe and rebuild at any time:

```bash
php artisan migrate:fresh --seed
```

Check the result in phpMyAdmin: database `kedaistock` → tables `items`, `users`.
Or from the terminal:

```bash
mysql -uroot kedaistock -e "SELECT * FROM items;"
```

## 6. Run the site

Laragon serves the folder directly, so no `artisan serve` is needed:

**http://localhost/kedaistock/public**

Laragon's pretty URLs (`kedaistock.test`) are not enabled on this machine; that is why
the `/kedaistock/public` path is used. To enable them: Laragon → Preferences →
enable pretty URLs, then restart Laragon and update `APP_URL`.

For a quick throwaway server instead:

```bash
php artisan serve
# http://127.0.0.1:8000
```

## 7. Git and GitHub

```bash
git init
git add .
git commit -m "Build KedaiStock: auth, items CRUD, dashboard, seed data"
gh repo create kedaistock --private --source=. --remote=origin --push
```

What Git ignores (already in `.gitignore`): `.env`, `vendor/`, `node_modules/`,
`public/build/`, `storage/*.key`. A fresh clone therefore needs:

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install && npm run build
php artisan migrate --seed
```

## 8. Front end vs back end, in one sentence each

- **Back end:** the browser asks Laravel for `/items`; `routes/web.php` sends it to
  `ItemController@index`, which queries MySQL through the `Item` model and returns a Blade view.
- **Front end:** Blade + Tailwind render that data as HTML; Vite compiled the CSS/JS once
  into `public/build`, and the browser loads those files.
