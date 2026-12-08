<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — KedaiStock</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root { --ink: #0f1115; --muted: #5d6875; --line: #e6e7e9; --canvas: #f6f7f9; }
        body { background: var(--canvas); color: var(--ink); }

        .admin-sidebar { width: 264px; flex-shrink: 0; background: var(--ink); color: #fff; }
        @media (min-width: 992px) {
            .admin-sidebar { min-height: 100vh; position: sticky; top: 0; }
        }
        .admin-sidebar .brand { color: #fff; text-decoration: none; font-weight: 700; font-size: 1.15rem; }
        .admin-sidebar .brand span { display: block; color: #8b93a0; font-size: .7rem; font-weight: 500; letter-spacing: .12em; text-transform: uppercase; }
        .admin-sidebar .nav-link { color: #a9b0ba; border-radius: 12px; padding: .65rem .85rem; font-size: .925rem; display: flex; align-items: center; }
        .admin-sidebar .nav-link i { font-size: 1.05rem; }
        .admin-sidebar .nav-link:hover { color: #fff; background: rgba(255, 255, 255, .08); }
        .admin-sidebar .nav-link.active { color: var(--ink); background: #fff; font-weight: 600; }
        .admin-sidebar .nav-link.active:hover { color: var(--ink); background: #fff; }

        .stat-card { background: #fff; border: 1px solid var(--line); border-radius: 18px; }
        .stat-icon { width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; font-size: 1.2rem; }
        .panel { background: #fff; border: 1px solid var(--line); border-radius: 18px; }
        .panel .table { margin-bottom: 0; }
        .table > :not(caption) > * > * { padding: .8rem .75rem; }
        .table thead th { font-size: .72rem; letter-spacing: .06em; text-transform: uppercase; color: var(--muted); font-weight: 600; border-bottom-color: var(--line); }
        .form-label { font-size: .83rem; font-weight: 600; color: #34404d; }
        .form-control, .form-select { border-color: #d7dbe0; }
        .form-control:focus, .form-select:focus { border-color: #0f1115; box-shadow: 0 0 0 .2rem rgba(15, 17, 21, .08); }
        .btn-dark { background: var(--ink); border-color: var(--ink); }
        .btn-dark:hover { background: #262b33; border-color: #262b33; }
    </style>
</head>
<body>

<div class="d-flex">
    <div class="offcanvas-lg offcanvas-start admin-sidebar" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
        <div class="offcanvas-header d-lg-none">
            <span class="brand" id="sidebarLabel">☕ KedaiStock</span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close"></button>
        </div>

        <div class="offcanvas-body d-flex flex-column p-3">
            <a class="brand d-none d-lg-block px-2 pt-2" href="{{ route('dashboard') }}">
                ☕ KedaiStock
                <span>Stock control</span>
            </a>

            <nav class="nav flex-column gap-1 mt-lg-4">
                <a class="nav-link @if (request()->routeIs('dashboard')) active @endif" href="{{ route('dashboard') }}">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
                <a class="nav-link @if (request()->routeIs('items.*')) active @endif" href="{{ route('items.index') }}">
                    <i class="bi bi-box-seam me-2"></i> Items
                </a>
                <a class="nav-link @if (request()->routeIs('categories.*')) active @endif" href="{{ route('categories.index') }}">
                    <i class="bi bi-tags me-2"></i> Categories
                </a>
                <a class="nav-link @if (request()->routeIs('suppliers.*')) active @endif" href="{{ route('suppliers.index') }}">
                    <i class="bi bi-truck me-2"></i> Suppliers
                </a>
                <a class="nav-link @if (request()->routeIs('stock.*')) active @endif" href="{{ route('stock.index') }}">
                    <i class="bi bi-arrow-left-right me-2"></i> Stock log
                </a>
                @if (Route::has('purchase-orders.index'))
                    <a class="nav-link @if (request()->routeIs('purchase-orders.*')) active @endif" href="{{ route('purchase-orders.index') }}">
                        <i class="bi bi-receipt me-2"></i> Purchase orders
                    </a>
                @endif
            </nav>

            <div class="mt-auto pt-4">
                <div class="px-2 pb-2 border-top border-secondary-subtle pt-3">
                    <div class="text-white-50" style="font-size:.72rem">Signed in as</div>
                    <div class="fw-semibold text-white small">{{ Auth::user()->name }}</div>
                    <div class="text-white-50" style="font-size:.72rem">{{ Auth::user()->email }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="px-1">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm w-100">
                        <i class="bi bi-box-arrow-right me-1"></i> Log out
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="flex-grow-1 d-flex flex-column min-vh-100" style="min-width:0">
        <header class="bg-white border-bottom px-3 px-lg-4 py-3 d-flex align-items-center gap-3 sticky-top">
            <button class="btn btn-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar">
                <i class="bi bi-list fs-5"></i>
            </button>

            <div>
                <div class="text-muted text-uppercase" style="font-size:.7rem;letter-spacing:.1em">@yield('eyebrow', 'KedaiStock')</div>
                <h1 class="h5 mb-0 fw-bold">@yield('title', 'Dashboard')</h1>
            </div>

            <div class="ms-auto d-flex align-items-center gap-2">
                <a href="{{ route('home') }}" target="_blank" class="btn btn-outline-dark btn-sm d-none d-sm-inline-flex">
                    View site <i class="bi bi-box-arrow-up-right ms-1"></i>
                </a>
                <div class="dropdown">
                    <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-1"></i>{{ Auth::user()->name }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item">Log out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="p-3 p-lg-4 flex-grow-1">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="px-4 py-3 border-top bg-white text-muted small d-flex flex-wrap justify-content-between gap-2">
            <span>KedaiStock · demo data only</span>
            <a href="{{ route('home') }}" class="text-decoration-none text-muted">Public site →</a>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
