<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KedaiStock — know what's in the pantry</title>

    {{-- Bootstrap 5: grid, navbar, cards, buttons --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    {{-- Tailwind (compiled by Vite): spacing, colours, utilities --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { background: #f8fafc; }
        .hero {
            background:
                radial-gradient(circle at 15% 20%, rgba(99, 102, 241, .35), transparent 40%),
                radial-gradient(circle at 85% 80%, rgba(16, 185, 129, .25), transparent 45%),
                #0f1115;
        }
        .item-card { transition: transform .15s ease, box-shadow .15s ease; }
        .item-card:hover { transform: translateY(-3px); box-shadow: 0 .75rem 1.5rem rgba(15, 17, 21, .12) !important; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark" style="background:#0f1115">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('home') }}">☕ KedaiStock</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
                <li class="nav-item"><a class="nav-link active" href="{{ route('home') }}">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="#stock">Stock</a></li>
                <li class="nav-item mt-2 mt-lg-0">
                    <a class="btn btn-light btn-sm px-3" href="{{ route('login') }}">Staff login</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<header class="hero text-white">
    <div class="container py-5">
        <div class="row align-items-center g-5 py-lg-4">
            <div class="col-lg-7">
                <span class="badge rounded-pill text-bg-light mb-3">Live data from MySQL</span>
                <h1 class="display-4 fw-bold lh-1 mb-3">Know what's in the pantry.</h1>
                <p class="lead text-white-50 mb-4">
                    KedaiStock keeps a small café's ingredients, quantities and expiry dates in one
                    place — so nothing runs out and nothing quietly goes off.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="#stock" class="btn btn-light btn-lg px-4">See the stock</a>
                    <a href="{{ route('login') }}" class="btn btn-outline-light btn-lg px-4">Staff login</a>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-lg rounded-4">
                    <div class="card-body p-4 text-dark">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h5 fw-bold mb-0">Pantry snapshot</h2>
                            <span class="text-muted small">Updated now</span>
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Total items</span>
                            <span class="fw-bold">{{ $total }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">OK</span>
                            <span class="fw-bold text-success">{{ $ok }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Low stock</span>
                            <span class="fw-bold text-warning-emphasis">{{ $low }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Expiring soon</span>
                            <span class="fw-bold text-warning">{{ $expiring }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-2">
                            <span class="text-muted">Expired</span>
                            <span class="fw-bold text-danger">{{ $expired }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<section id="stock" class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <h2 class="fw-bold mb-1">What's in the pantry</h2>
                <p class="text-muted mb-0">
                    Showing {{ $items->count() }} of {{ $total }} items, straight from the database.
                </p>

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a href="{{ route('home') }}"
                       class="btn btn-sm rounded-pill {{ $selectedCategory ? 'btn-outline-dark' : 'btn-dark' }}">All</a>
                    @foreach ($categories as $category)
                        <a href="{{ route('home', ['category' => $category->id]) }}"
                           class="btn btn-sm rounded-pill {{ (string) $selectedCategory === (string) $category->id ? 'btn-dark' : 'btn-outline-dark' }}">
                            {{ $category->name }} <span class="opacity-75">({{ $category->items_count }})</span>
                        </a>
                    @endforeach
                </div>
            </div>
            <a href="{{ route('login') }}" class="btn btn-dark px-4">Manage stock</a>
        </div>

        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            @forelse ($items as $item)
                <div class="col">
                    <div class="card h-100 border-0 shadow-sm rounded-4 item-card">
                        <div class="card-body d-flex flex-column p-4">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <h3 class="h6 fw-bold mb-0">{{ $item->name }}</h3>
                                @include('partials.status-badge', ['item' => $item])
                            </div>

                            <p class="text-muted small mb-3 mt-1">
                                {{ $item->category?->name ?? 'Uncategorised' }}
                                @if ($item->supplier)
                                    · {{ $item->supplier->name }}
                                @endif
                            </p>

                            <div class="mt-auto d-flex justify-content-between align-items-end">
                                <div>
                                    <div class="text-muted small">In stock</div>
                                    <div class="fs-5 fw-bold">{{ (float) $item->quantity }} {{ $item->unit }}</div>
                                </div>
                                <div class="text-end">
                                    <div class="text-muted small">Expiry</div>
                                    <div class="small fw-semibold">
                                        {{ $item->expiry_date?->format('d M Y') ?? 'No expiry' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="alert alert-secondary mb-0">
                        @if ($selectedCategory)
                            No items in this category. <a href="{{ route('home') }}" class="alert-link">View all items</a>.
                        @else
                            No stock yet. <a href="{{ route('login') }}" class="alert-link">Log in</a> and add the first item.
                        @endif
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>

<section class="pb-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="p-4 bg-white rounded-4 shadow-sm h-100">
                    <h3 class="h6 fw-bold">One source of truth</h3>
                    <p class="text-muted small mb-0">Every card above is a row in the <code>items</code> table — the same data the staff dashboard edits.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-4 bg-white rounded-4 shadow-sm h-100">
                    <h3 class="h6 fw-bold">Status at a glance</h3>
                    <p class="text-muted small mb-0">Expired, expiring within 7 days, or at/below its low-stock level. The rule is one method in the model.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-4 bg-white rounded-4 shadow-sm h-100">
                    <h3 class="h6 fw-bold">Built for a small café</h3>
                    <p class="text-muted small mb-0">Laravel + MySQL on the back end, Bootstrap and Tailwind on the front end.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="py-4 border-top bg-white">
    <div class="container d-flex flex-wrap justify-content-between gap-2">
        <span class="text-muted small">© {{ date('Y') }} KedaiStock. Demo data only.</span>
        <a href="{{ route('login') }}" class="small text-decoration-none">Staff area →</a>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
