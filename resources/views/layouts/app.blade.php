<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'trackPOS') }}</title>
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    {{-- @vite(['resources/sass/app.scss', 'resources/js/app.js']) --}}
    
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            border-radius: 8px;
            margin: 2px 0;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .btn {
            border-radius: 8px;
        }
        .navbar-brand {
            font-size: 1.5rem;
        }
        .table th {
            border-top: none;
            font-weight: 600;
            color: #495057;
        }
        .badge {
            font-size: 0.75rem;
        }
    </style>
</head>
<body>
    <div id="app">
        @auth
        <nav class="navbar navbar-expand-md navbar-dark bg-primary shadow-sm">
            <div class="container-fluid">
                <a class="navbar-brand fw-bold" href="{{ route('dashboard') }}">
                    <i class="bi bi-shop me-2"></i>trackPOS
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                                <i class="bi bi-speedometer2 me-1"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('pos.*') ? 'active' : '' }}" href="{{ route('pos.index') }}">
                                <i class="bi bi-calculator me-1"></i>POS
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle {{ request()->routeIs('products.*') || request()->routeIs('categories.*') ? 'active' : '' }}" 
                               href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-box-seam me-1"></i>Inventory
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="{{ route('products.index') }}">Products</a></li>
                                <li><a class="dropdown-item" href="{{ route('categories.index') }}">Categories</a></li>
                            </ul>
                        </li>
                        @if(auth()->user()->isAdmin() || auth()->user()->isManager())
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle {{ request()->routeIs('locations.*') || request()->routeIs('stock.*') ? 'active' : '' }}" 
                               href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-boxes me-1"></i>Stock Mangt.
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="{{ route('stock.transfers.index') }}">Stock Transfers</a></li>
                                <li><a class="dropdown-item" href="{{ route('stock.adjustments.index') }}">Stock Adjustments</a></li>
                                <li><a class="dropdown-item" href="{{ route('locations.index') }}">Locations</a></li>
                            </ul>
                        </li>
                        @endif
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}" href="{{ route('customers.index') }}">
                                <i class="bi bi-people me-1"></i>Customers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('sales.*') ? 'active' : '' }}" href="{{ route('sales.index') }}">
                                <i class="bi bi-receipt me-1"></i>Sales
                            </a>
                        </li>
                        @if(auth()->user()->isAdmin() || auth()->user()->isManager())
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle {{ request()->routeIs('report.*') ? 'active' : '' }}" 
                               href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-graph-up me-1"></i>Reports
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="{{ route('report.stock.alerts') }}">Product Quantity Alerts</a></li>
                                <li><a class="dropdown-item" href="{{ route('report.sales') }}">Sales Report</a></li>
                                <li><a class="dropdown-item" href="{{ route('report.stockins') }}">StockIn Report</a></li>
                                <li><a class="dropdown-item" href="{{ route('report.associates.customers') }}">Customer Report</a></li>
                                <li><a class="dropdown-item" href="{{ route('report.associates.suppliers') }}">Supplier Report</a></li>
                                <li><a class="dropdown-item" href="{{ route('report.stock.location') }}">Stock Location Report</a></li>
                            </ul>
                        </li>
                        @endif
                        @if(auth()->user()->isAdmin() || auth()->user()->isManager())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}">
                                <i class="bi bi-gear me-1"></i>Settings
                            </a>
                        </li>
                        @endif
                        @if(auth()->user()->isAdmin())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('stores.*') ? 'active' : '' }}" href="{{ route('stores.index') }}">
                                <i class="bi bi-shop me-1"></i>Stores
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                                <i class="bi bi-person-gear me-1"></i>Users
                            </a>
                        </li>
                        @endif
                    </ul>

                    <ul class="navbar-nav ms-auto">
                        <!-- Store Selector -->
                        <li class="nav-item dropdown me-3">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" id="storeSelector">
                                <i class="bi bi-shop me-1"></i>
                                <span id="currentStoreName">Loading...</span>
                            </a>
                            <ul class="dropdown-menu" id="storeDropdown">
                                <li><h6 class="dropdown-header">Select Store</h6></li>
                                <li><hr class="dropdown-divider"></li>
                                <!-- Stores will be loaded here -->
                            </ul>
                        </li>
                        
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle me-1"></i>{{ Auth::user()->name }}
                                <span class="badge bg-secondary ms-1">{{ ucfirst(Auth::user()->role) }}</span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Profile</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                       onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                        <i class="bi bi-box-arrow-right me-1"></i>Logout
                                    </a>
                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
        @else
        <nav class="navbar navbar-expand-md navbar-light bg-white shadow-sm">
            <div class="container">
                <a class="navbar-brand fw-bold" href="{{ url('/') }}">
                    <i class="bi bi-shop me-2"></i>trackPOS
                </a>
                <div class="navbar-nav ms-auto">
                    @if (Route::has('login'))
                        <a class="nav-link" href="{{ route('login') }}">{{ __('Login') }}</a>
                    @endif
                    @if (Route::has('register'))
                        <a class="nav-link" href="{{ route('register') }}">{{ __('Register') }}</a>
                    @endif
                </div>
            </div>
        </nav>
        @endauth

        <main class="py-4">
            @if(session('success'))
                <div class="container">
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
            @endif

            @if(session('error'))
                <div class="container">
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    @auth
    <script>
        // Store Selector functionality
        $(document).ready(function() {
            loadStores();
        });

        function loadStores() {
            $.get('/test-stores', function(data) {
                const dropdown = $('#storeDropdown');
                const currentStoreName = $('#currentStoreName');
                
                // Clear existing items except header
                dropdown.find('li:not(:first-child):not(:nth-child(2))').remove();
                
                if (data.stores && data.stores.length > 0) {
                    data.stores.forEach(function(store) {
                        const isActive = store.id === data.current_store_id;
                        const item = $(`
                            <li>
                                <a class="dropdown-item ${isActive ? 'active' : ''}" href="#" data-store-id="${store.id}">
                                    <i class="bi bi-shop me-2"></i>${store.name}
                                    ${store.is_default ? '<span class="badge bg-primary ms-1">Default</span>' : ''}
                                    ${isActive ? '<i class="bi bi-check-circle ms-2"></i>' : ''}
                                </a>
                            </li>
                        `);
                        dropdown.append(item);
                        
                        if (isActive) {
                            currentStoreName.text(store.name);
                        }
                    });
                    
                    // Add click handlers
                    dropdown.find('a[data-store-id]').click(function(e) {
                        e.preventDefault();
                        const storeId = $(this).data('store-id');
                        switchStore(storeId);
                    });
                } else {
                    dropdown.append('<li><span class="dropdown-item text-muted">No stores available</span></li>');
                    currentStoreName.text('No Store');
                }
            }).fail(function() {
                $('#currentStoreName').text('Error Loading');
            });
        }

        function switchStore(storeId) {
            $.post('{{ route("stores.switch") }}', {
                store_id: storeId,
                _token: '{{ csrf_token() }}'
            }, function(response) {
                if (response.success) {
                    // Show success message
                    showAlert('success', response.message);
                    // Reload the page to reflect the store change
                    setTimeout(function() {
                        window.location.reload();
                    }, 1000);
                }
            }).fail(function(xhr) {
                const response = xhr.responseJSON;
                showAlert('danger', response.error || 'Failed to switch store');
            });
        }

        function showAlert(type, message) {
            const alert = $(`
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `);
            
            // Insert after navbar
            $('nav.navbar').after(alert);
            
            // Auto dismiss after 3 seconds
            setTimeout(function() {
                alert.alert('close');
            }, 3000);
        }
    </script>
    @endauth
    
    @stack('scripts')
</body>
</html>
