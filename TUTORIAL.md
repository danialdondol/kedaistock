# KedaiStock — full build tutorial

A from-zero walkthrough of this repository: a small café stock system with a public
page, staff login, items, categories, suppliers and a stock-in/stock-out log.

Stack: **Laravel 13 · MySQL 8 · Bootstrap 5 · Tailwind CSS · Vite · Laragon · Git/GitHub**.

> This is the "how it was actually built" document. Every command and file below
> exists in the repo. Follow it top to bottom on a fresh Windows machine.

---

## Contents

1. [What you are building](#1-what-you-are-building)
2. [Install the tools](#2-install-the-tools)
3. [Create the Laravel project](#3-create-the-laravel-project)
4. [Create the database](#4-create-the-database)
5. [Design the schema](#5-design-the-schema)
6. [Write the models](#6-write-the-models)
7. [Wire the routes](#7-wire-the-routes)
8. [Build the controllers](#8-build-the-controllers)
9. [Build the views and UI](#9-build-the-views-and-ui)
10. [Seed demo data](#10-seed-demo-data)
11. [Test it](#11-test-it)
12. [Run it locally](#12-run-it-locally)
13. [Push to GitHub](#13-push-to-github)
14. [Get a live link](#14-get-a-live-link)
15. [Troubleshooting](#15-troubleshooting)
16. [Command cheat sheet](#16-command-cheat-sheet)
17. [File map](#17-file-map)

---

## 1. What you are building

KedaiStock tracks a café pantry.

| Area | What it does |
| --- | --- |
| Public home page | Live stock cards, status badges, category filter |
| Auth | Register, log in, log out, profile (Laravel Breeze) |
| Dashboard | Total items, low stock, expiring soon, expired, recent movements |
| Items | CRUD, search, filter by category/supplier/status, expiry date |
| Categories | CRUD; deleting one leaves its items uncategorised |
| Suppliers | CRUD with contact details |
| Stock log | Record stock in/out; item quantity updates in a transaction |

**Status rule** — one method on the `Item` model:

1. expiry date before today → `expired`
2. expiry within 7 days → `expiring`
3. quantity at or below the low-stock level → `low`
4. otherwise → `ok`

### How the layers connect

```
Browser
  │  GET /items
  ▼
routes/web.php ──► ItemController@index
                       │
                       ├─ Item::with('category','supplier')->get()
                       │        │
                       │        ▼
                       │      MySQL (items, categories, suppliers)
                       │
                       └─ return view('items.index', [...])
                                  │
                                  ▼
                       Blade + Bootstrap + Tailwind → HTML
```

Front end = Blade templates + Bootstrap 5 components + Tailwind utilities, compiled by Vite.
Back end = Laravel routing, controllers, Eloquent models, migrations, validation.

---

## 2. Install the tools

| Tool | Version used | Why |
| --- | --- | --- |
| Laragon | any recent | Bundles Apache, PHP, MySQL, phpMyAdmin |
| PHP | 8.3.x | Laravel 13 needs 8.2+ |
| Composer | 2.x | PHP packages |
| Node.js | 20.x | Vite + Tailwind build |
| VS Code | any | Editor |
| Git | any | Version control |
| GitHub CLI (`gh`) | 2.x | Create the private repo from the terminal |

Check everything:

```bash
php -v
composer --version
node -v
npm -v
git --version
gh --version
```

Start Laragon → **Start All**. Apache and MySQL must be green.

Open the project folder in VS Code:

```bash
code C:\laragon\www\kedaistock
```

---

## 3. Create the Laravel project

Laravel's installer is not required; Composer can create the project directly.

```bash
cd C:\laragon\www
composer create-project laravel/laravel kedaistock
cd kedaistock
```

Add authentication scaffolding with Breeze (Blade stack):

```bash
composer require laravel/breeze --dev
php artisan breeze:install blade
```

Breeze writes the login/register/profile controllers, routes and views, installs
npm packages and runs the first `npm run build`. You should end with:

```
INFO Breeze scaffolding installed successfully.
```

If the build step is skipped, run it manually:

```bash
npm install
npm run build
```

What just appeared:

| Path | Meaning |
| --- | --- |
| `routes/auth.php` | login, register, logout, password reset routes |
| `app/Http/Controllers/Auth/` | auth controllers |
| `resources/views/auth/` | auth screens |
| `resources/views/layouts/` | Breeze layouts (Tailwind) |
| `public/build/` | compiled CSS/JS (not committed) |

---

## 4. Create the database

### Option A — phpMyAdmin (what a beginner should use)

1. Laragon → **Database** (opens phpMyAdmin).
2. Log in as `root`, empty password.
3. **New** → database name `kedaistock` → collation `utf8mb4_unicode_ci` → **Create**.

### Option B — terminal

```bash
mysql -uroot -e "CREATE DATABASE kedaistock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### Point Laravel at it

Edit `.env`:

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

Then:

```bash
php artisan config:clear
```

> With Laragon, the site is served at `http://localhost/kedaistock/public`.
> If you enable Laragon's pretty URLs, use `http://kedaistock.test` instead and
> update `APP_URL`.

---

## 5. Design the schema

Five tables:

```
categories 1 ──── * items * ──── 1 suppliers
                      │
                      │ 1
                      ▼
                stock_movements * ──── 1 users
```

### 5.1 Create the migration files

```bash
php artisan make:model Category -m
php artisan make:model Supplier -m
php artisan make:model StockMovement -m
php artisan make:migration add_category_and_supplier_to_items_table
```

`-m` creates the migration alongside the model. The `items` and `users` tables
already exist from Breeze / Laravel.

### 5.2 Categories

`database/migrations/*_create_categories_table.php`:

```php
Schema::create('categories', function (Blueprint $table) {
    $table->id();
    $table->string('name')->unique();
    $table->text('description')->nullable();
    $table->timestamps();
});
```

### 5.3 Suppliers

```php
Schema::create('suppliers', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('contact_name')->nullable();
    $table->string('phone', 30)->nullable();
    $table->string('email')->nullable();
    $table->timestamps();
});
```

### 5.4 Stock movements

```php
Schema::create('stock_movements', function (Blueprint $table) {
    $table->id();
    $table->foreignId('item_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
    $table->string('type', 3); // in | out
    $table->decimal('quantity', 10, 2);
    $table->string('note')->nullable();
    $table->timestamps();
});
```

`foreignId()->constrained()` creates the column, index and foreign key in one line.
`cascadeOnDelete` means deleting an item removes its history; `nullOnDelete` keeps
a movement even if the staff account is deleted.

### 5.5 Add category and supplier to items

The original items table has `name, unit, quantity, low_stock_level, expiry_date`.
Add two nullable foreign keys:

```php
Schema::table('items', function (Blueprint $table) {
    $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
});
```

The `down()` method reverses it:

```php
$table->dropConstrainedForeignId('category_id');
$table->dropConstrainedForeignId('supplier_id');
```

### 5.6 Run the migrations

```bash
php artisan migrate
```

Check phpMyAdmin → `kedaistock` → you should see `items`, `categories`,
`suppliers`, `stock_movements`, `users`.

---

## 6. Write the models

### `app/Models/Item.php`

```php
protected $fillable = [
    'name', 'category_id', 'supplier_id',
    'unit', 'quantity', 'low_stock_level', 'expiry_date',
];

protected $casts = [
    'expiry_date' => 'date',
    'quantity' => 'decimal:2',
    'low_stock_level' => 'decimal:2',
];

public function category() { return $this->belongsTo(Category::class); }
public function supplier() { return $this->belongsTo(Supplier::class); }
public function movements() { return $this->hasMany(StockMovement::class); }

public function getStatusAttribute(): string
{
    if ($this->expiry_date && $this->expiry_date->lt(today())) {
        return 'expired';
    }

    if ($this->expiry_date && $this->expiry_date->lte(today()->addDays(7))) {
        return 'expiring';
    }

    if ((float) $this->quantity <= (float) $this->low_stock_level) {
        return 'low';
    }

    return 'ok';
}
```

Why an accessor? The status depends on today's date, so storing it in the database
would go stale. Computed on read, it is always correct.

### `app/Models/Category.php` and `Supplier.php`

```php
protected $fillable = ['name', 'description'];          // Category
protected $fillable = ['name', 'contact_name', 'phone', 'email']; // Supplier

public function items(): HasMany
{
    return $this->hasMany(Item::class);
}
```

### `app/Models/StockMovement.php`

```php
protected $fillable = ['item_id', 'user_id', 'type', 'quantity', 'note'];
protected $casts = ['quantity' => 'decimal:2'];

public function item(): BelongsTo { return $this->belongsTo(Item::class); }
public function user(): BelongsTo { return $this->belongsTo(User::class); }
```

---

## 7. Wire the routes

`routes/web.php`:

```php
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('items', ItemController::class)->except('show');
    Route::resource('categories', CategoryController::class)->except('show');
    Route::resource('suppliers', SupplierController::class)->except('show');

    Route::get('stock', [StockMovementController::class, 'index'])->name('stock.index');
    Route::post('stock', [StockMovementController::class, 'store'])->name('stock.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
```

`Route::resource` generates seven routes per module. `except('show')` drops the
detail page because the table already shows everything.

Verify:

```bash
php artisan route:list
```

| Method | URL | Name | Action |
| --- | --- | --- | --- |
| GET | `/` | `home` | public page |
| GET | `/dashboard` | `dashboard` | stats |
| GET | `/items` | `items.index` | list + filters |
| POST | `/items` | `items.store` | save new |
| GET | `/items/create` | `items.create` | form |
| GET | `/items/{item}/edit` | `items.edit` | edit form |
| PUT | `/items/{item}` | `items.update` | save changes |
| DELETE | `/items/{item}` | `items.destroy` | delete |
| GET | `/stock` | `stock.index` | log + form |
| POST | `/stock` | `stock.store` | record movement |

---

## 8. Build the controllers

```bash
php artisan make:controller CategoryController --resource
php artisan make:controller SupplierController --resource
php artisan make:controller StockMovementController
php artisan make:controller DashboardController
```

### 8.1 Items — filtering

```php
$items = Item::with(['category', 'supplier'])
    ->when($request->filled('q'), fn ($q) =>
        $q->where('name', 'like', '%'.$request->q.'%'))
    ->when($request->filled('category'), fn ($q) =>
        $q->where('category_id', $request->category))
    ->when($request->filled('supplier'), fn ($q) =>
        $q->where('supplier_id', $request->supplier))
    ->orderBy('name')
    ->get();

if ($request->filled('status')) {
    $items = $items->where('status', $request->status)->values();
}
```

The text/category/supplier filters run in SQL. The status filter runs on the
collection because `status` is computed in PHP, not a column.

### 8.2 Items — validation

```php
return $request->validate([
    'name' => ['required', 'string', 'max:255'],
    'category_id' => ['nullable', 'exists:categories,id'],
    'supplier_id' => ['nullable', 'exists:suppliers,id'],
    'unit' => ['required', 'string', 'max:20'],
    'quantity' => ['required', 'numeric', 'min:0'],
    'low_stock_level' => ['required', 'numeric', 'min:0'],
    'expiry_date' => ['nullable', 'date'],
]);
```

### 8.3 The important one — recording stock

`StockMovementController@store` must do three things atomically:

1. lock the item row,
2. update its quantity,
3. insert the movement.

If any step fails, none should be saved.

```php
$data = $request->validate([
    'item_id' => ['required', 'exists:items,id'],
    'type' => ['required', 'in:in,out'],
    'quantity' => ['required', 'numeric', 'min:0.01'],
    'note' => ['nullable', 'string', 'max:255'],
]);

DB::transaction(function () use ($data) {
    $item = Item::lockForUpdate()->findOrFail($data['item_id']);
    $quantity = (float) $data['quantity'];

    $newQuantity = $data['type'] === 'in'
        ? (float) $item->quantity + $quantity
        : (float) $item->quantity - $quantity;

    if ($newQuantity < 0) {
        throw ValidationException::withMessages([
            'quantity' => 'Not enough stock. Only '.$item->quantity.' '.$item->unit.' left.',
        ]);
    }

    $item->update(['quantity' => $newQuantity]);

    StockMovement::create([
        'item_id' => $item->id,
        'user_id' => auth()->id(),
        'type' => $data['type'],
        'quantity' => $quantity,
        'note' => $data['note'] ?? null,
    ]);
});
```

`lockForUpdate()` stops two staff members from taking the last bag of beans at the
same time. `ValidationException` rolls the transaction back and puts the message
under the quantity field.

### 8.4 Dashboard

```php
$items = Item::with(['category', 'supplier'])->get();

$needsAttention = $items
    ->filter(fn (Item $item) => in_array($item->status, ['expired', 'expiring', 'low'], true))
    ->sortBy(fn (Item $item) => array_search($item->status, ['expired', 'expiring', 'low'], true))
    ->values();

return view('dashboard', [
    'total' => $items->count(),
    'ok' => $items->where('status', 'ok')->count(),
    'low' => $items->where('status', 'low')->count(),
    'expiring' => $items->where('status', 'expiring')->count(),
    'expired' => $items->where('status', 'expired')->count(),
    'categories' => Category::count(),
    'suppliers' => Supplier::count(),
    'needsAttention' => $needsAttention->take(6),
    'movements' => StockMovement::with(['item', 'user'])->latest('id')->take(6)->get(),
]);
```

### 8.5 Public home

```php
$items = Item::with(['category', 'supplier'])
    ->when($request->filled('category'), fn ($q) =>
        $q->where('category_id', $request->category))
    ->orderBy('name')
    ->get();
```

Stats are computed from **all** items so the hero numbers do not change when a
visitor filters the grid.

### 8.6 Category and supplier controllers

Standard resource CRUD. Two details worth copying:

- category name is unique, ignoring the current row while editing:

```php
'unique:categories,name'.($category ? ','.$category->id : '')
```

- `withCount('items')` on the index gives the "Items" badge without N+1 queries:

```php
$categories = Category::withCount('items')->orderBy('name')->get();
```

---

## 9. Build the views and UI

### 9.1 Two front-end systems on purpose

| Where | Main CSS | Why |
| --- | --- | --- |
| Public home | Bootstrap 5 (CDN) + Tailwind (Vite) | showcase page, Bootstrap cards/navbar, Tailwind colour utilities |
| Staff area | Bootstrap 5 (CDN) + Tailwind (Vite) | fast, consistent admin components |
| Auth pages | Tailwind (Breeze) | already generated, left untouched |

Both stylesheets are loaded in this order:

```blade
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
```

> **Cascade warning:** Bootstrap ships unlayered CSS, Tailwind v4 puts utilities in
> `@layer utilities`. Unlayered rules win on equal specificity. In practice:
> Bootstrap handles layout/components; Tailwind is safe for colours and spacing
> utilities that Bootstrap does not define. Do not expect a Tailwind `p-4` to
> override Bootstrap's own `p-4` — they have the same class name.

### 9.2 The admin layout

`resources/views/layouts/admin.blade.php` is a classic Blade layout:

- dark sidebar (264px) with five nav links,
- responsive offcanvas on mobile (`offcanvas-lg`),
- sticky top bar with page title, "View site" and user dropdown,
- flash message area,
- `@yield('content')` for each page,
- Bootstrap JS bundle at the bottom.

Pages use it like this:

```blade
@extends('layouts.admin')

@section('title', 'Items')
@section('eyebrow', 'Inventory')

@section('content')
    ...
@endsection
```

Active nav state comes from the route name:

```blade
<a class="nav-link @if (request()->routeIs('items.*')) active @endif" ...>
```

### 9.3 The status badge partial

`resources/views/partials/status-badge.blade.php` maps the computed status to a
label and two colours. It is included from the dashboard, items table and public
cards:

```blade
@include('partials.status-badge', ['item' => $item])
```

Keeping it in one file means the colours can never drift between pages.

### 9.4 Forms and validation errors

Every input mirrors its error state:

```blade
<input id="name" name="name" value="{{ old('name', $item->name) }}"
       class="form-control @error('name') is-invalid @enderror">
@error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
```

- `old()` keeps what the user typed after a failed submit.
- `@error` adds Bootstrap's red border and message.

### 9.5 Destructive actions

Delete is a real `DELETE` request with CSRF protection and a browser confirm:

```blade
<form method="POST" action="{{ route('items.destroy', $item) }}" class="d-inline"
      onsubmit="return confirm('Delete {{ $item->name }}?')">
    @csrf
    @method('DELETE')
    <button class="btn btn-sm btn-outline-danger">Delete</button>
</form>
```

### 9.6 Build the assets

After changing Tailwind classes in Blade:

```bash
npm run build
```

`public/build/` is git-ignored, so a fresh clone has no CSS until this runs.

---

## 10. Seed demo data

`database/seeders/DatabaseSeeder.php` creates, in order:

1. the demo user,
2. 5 categories,
3. 5 suppliers,
4. 15 items linked to both,
5. 20 stock movements with staggered timestamps.

Key parts:

```php
$categories = collect([
    'Coffee' => 'Beans, cocoa and dry bar stock.',
    // ...
])->mapWithKeys(fn ($description, $name) => [
    $name => Category::create(['name' => $name, 'description' => $description]),
]);
```

Items are declared as tuples so the whole dataset is readable in one screen:

```php
['Espresso beans', 'Coffee', 'Kedai Roasters', 'kg', 8, 3, 30],
// name, category, supplier, unit, quantity, low level, expiry in days
```

Movements are inserted in one query with explicit timestamps:

```php
StockMovement::insert($rows);
```

Run it:

```bash
php artisan migrate:fresh --seed
```

Expected counts: `categories 5 · suppliers 5 · items 15 · stock_movements 20`.
Check in phpMyAdmin, or:

```bash
mysql -uroot kedaistock -e "SELECT COUNT(*) FROM items;"
```

Demo login: **demo@kedaistock.test / kedaistock123**.

---

## 11. Test it

Laravel ships PHPUnit. The feature tests use an in-memory SQLite database, so they
never touch your MySQL data.

```bash
php artisan test
```

Expected: **33 tests, 85 assertions**.

What is covered:

| Test file | Checks |
| --- | --- |
| `tests/Feature/ExampleTest.php` | public home page returns 200 |
| `tests/Feature/ItemTest.php` | guest redirect, create item, low/expired status |
| `tests/Feature/InventoryTest.php` | stock in, stock out guard, category assignment, delete keeps items |
| `tests/Feature/Auth/*` | Breeze login/register/password flows |
| `tests/Feature/ProfileTest.php` | profile update/delete |

The stock test in plain words:

```php
$this->actingAs($user)->post('/stock', [
    'item_id' => $item->id, 'type' => 'in', 'quantity' => 3,
]);

$this->assertEquals(8, $item->fresh()->quantity);
```

`fresh()` re-reads the row from the database — without it you would only be
asserting against the stale in-memory model.

> If feature tests 404 while the site works, check `APP_URL`. A subdirectory such
> as `http://localhost/kedaistock/public` becomes the base path for test requests.
> `phpunit.xml` sets `APP_URL=http://localhost` for exactly this reason.

---

## 12. Run it locally

Laragon already serves `C:\laragon\www`. With Apache running:

**http://localhost/kedaistock/public**

No `artisan serve` is required. If you prefer it:

```bash
php artisan serve
# http://127.0.0.1:8000
```

Daily loop after pulling changes:

```bash
composer install
npm install
npm run build
php artisan migrate
```

Only run `migrate:fresh` when you are happy to wipe the database.

---

## 13. Push to GitHub

The repository is **private**.

```bash
git init -b main
git add .
git commit -m "Build KedaiStock: auth, items, categories, suppliers and stock log"

gh repo create kedaistock --private --source=. --remote=origin --push
```

Check:

```bash
gh repo view --json isPrivate,url
```

### What is ignored

`.env`, `vendor/`, `node_modules/`, `public/build/`, `storage/*.key` and the local
SQLite file. That is why a fresh clone needs the setup commands in section 12.

### Branch workflow

Even solo, branches keep `main` deployable:

```bash
git checkout -b feature/stock-alerts
# work
git add .
git commit -m "Add stock alerts"
git push -u origin feature/stock-alerts
gh pr create --base main --fill
```

---

## 14. Get a live link

GitHub Pages cannot host Laravel — it only serves static files, and this app needs
PHP + MySQL. Two realistic options:

### A. Quick tunnel (what this repo used)

Cloudflare Tunnel exposes your local server on a public HTTPS URL without an
account or a server.

```bash
# one-time download (Windows)
curl -L -o cloudflared.exe ^
  https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-windows-amd64.exe

# terminal 1
php artisan serve --host=127.0.0.1 --port=8000

# terminal 2
cloudflared.exe tunnel --url http://localhost:8000
```

Cloudflared prints something like:

```
https://alone-teacher-scores-interesting.trycloudflare.com
```

Laravel must trust the tunnel's forwarded headers, or generated links stay
`http://` and browsers block the CSS as mixed content. In `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->trustProxies(at: '*');
})
```

**Limits:** the URL dies when your PC sleeps, `artisan serve` stops, or
`cloudflared` exits. The hostname is random and changes on restart. Fine for a
demo, not for a submission deadline you cannot babysit.

### B. Permanent hosting

A Laravel app needs a PHP host with MySQL. Workable free/cheap choices:

| Host | Notes |
| --- | --- |
| Render | free web service; use an external MySQL (Aiven/TiDB) |
| Railway | easy Laravel template, limited free credit |
| InfinityFree / cPanel | PHP + MySQL, deploy via FTP; set docroot to `public/` |
| VPS | full control, most setup work |

Checklist for any of them:

1. document root → `public/`
2. set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`
3. create the MySQL database and run `php artisan migrate --seed`
4. `npm run build` before uploading (or build in CI)
5. writable `storage/` and `bootstrap/cache/`
6. `php artisan key:generate` if `.env` is new

---

## 15. Troubleshooting

| Symptom | Cause / fix |
| --- | --- |
| `Vite manifest not found` | `npm install && npm run build` |
| Page loads with no styling | same — `public/build` is git-ignored |
| `Unknown database 'kedaistock'` | create it in phpMyAdmin, check `.env` |
| `No application encryption key` | `php artisan key:generate` |
| `SQLSTATE[HY000] [1045] Access denied` | wrong DB user/password in `.env` |
| Item quantity does not change | record a movement on `/stock`, not by editing the item |
| Live site CSS blocked | `trustProxies(at: '*')` missing, rebuild config |
| Tests 404 but site works | `APP_URL` includes a subdirectory; set it in `phpunit.xml` |
| `php` not recognised in VS Code | use Laragon's terminal, or add PHP to PATH |
| Port 8000 already in use | stop the old `php artisan serve`, or use `--port=8001` |
| `LF will be replaced by CRLF` | harmless Windows Git warning |

Clear caches when behaviour looks stale:

```bash
php artisan optimize:clear
```

---

## 16. Command cheat sheet

```bash
# project
composer create-project laravel/laravel kedaistock
composer require laravel/breeze --dev
php artisan breeze:install blade
npm install && npm run build

# database
php artisan migrate
php artisan migrate:fresh --seed
php artisan db:seed

# generate
php artisan make:model Item -m
php artisan make:controller ItemController --resource
php artisan make:migration add_x_to_items_table

# inspect
php artisan route:list
php artisan tinker
php artisan test

# git
git status
git add .
git commit -m "message"
git push
gh repo create kedaistock --private --source=. --push
```

---

## 17. File map

```
app/
├── Http/Controllers/
│   ├── Auth/                    Breeze auth controllers
│   ├── CategoryController.php   category CRUD
│   ├── DashboardController.php  stats + recent activity
│   ├── HomeController.php       public page + category filter
│   ├── ItemController.php       item CRUD + filters
│   ├── ProfileController.php    Breeze profile
│   ├── StockMovementController.php  log + transaction
│   └── SupplierController.php   supplier CRUD
├── Models/
│   ├── Category.php
│   ├── Item.php                 status accessor lives here
│   ├── StockMovement.php
│   ├── Supplier.php
│   └── User.php

database/
├── migrations/                  users, items, categories, suppliers, movements
└── seeders/DatabaseSeeder.php    demo user + 15 items + 20 movements

resources/views/
├── layouts/admin.blade.php      sidebar + topbar shell
├── partials/status-badge.blade.php
├── home.blade.php               public Bootstrap + Tailwind page
├── dashboard.blade.php
├── items/                       index, create, edit, _form
├── categories/                  index, create, edit, _form
├── suppliers/                   index, create, edit, _form
├── stock/index.blade.php        form + paginated history
└── auth/                        Breeze screens

routes/
├── web.php                      app routes
└── auth.php                     Breeze auth routes

tests/Feature/                   home, items, inventory, auth, profile
```

---

Built for learning. Every file in this repo is intentionally small enough to read
in one sitting.
