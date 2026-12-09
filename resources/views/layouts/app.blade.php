<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ $companyProfile['company_name'] }} UBMS</title>
    <link rel="stylesheet" href="{{ asset('css/ubms.css') }}">
</head>
<body class="app-page">
    <div class="app-frame">
        <aside class="sidebar" id="sidebar">
            <a class="brand-lockup sidebar-brand" href="{{ route('dashboard') }}">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32" fill="none"><path d="M3 5h4l3.2 15.1a2 2 0 0 0 2 1.6h12.7a2 2 0 0 0 1.9-1.4L30 10H9" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/><circle cx="13" cy="27" r="2" fill="currentColor"/><circle cx="24" cy="27" r="2" fill="currentColor"/></svg>
                </span>
                <span><strong>{{ $companyProfile['company_name'] }}</strong><small>UBMS · v1.0</small></span>
            </a>
            <div class="sidebar-caption">WORKSPACE</div>
            <nav class="side-nav" aria-label="Main navigation">
                <a class="side-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif><span class="nav-icon">▦</span>Dashboard</a>
                @if (auth()->user()->hasPermission('inventory.view'))
                    <a class="side-link {{ request()->routeIs('inventory.products.*') ? 'is-active' : '' }}" href="{{ route('inventory.products.index') }}" @if (request()->routeIs('inventory.products.*')) aria-current="page" @endif><span class="nav-icon">⬡</span>Inventory</a>
                @endif
                @if (auth()->user()->hasPermission('purchasing.view'))
                    <a class="side-link {{ request()->routeIs('purchasing.*') ? 'is-active' : '' }}" href="{{ route('purchasing.orders.index') }}" @if (request()->routeIs('purchasing.*')) aria-current="page" @endif><span class="nav-icon">▣</span>Purchasing</a>
                @endif
                @if (auth()->user()->hasPermission('sales.view'))
                    <a class="side-link {{ request()->routeIs('sales.*') ? 'is-active' : '' }}" href="{{ route('sales.index') }}" @if (request()->routeIs('sales.*')) aria-current="page" @endif><span class="nav-icon">🛒</span>Sales &amp; POS</a>
                @endif
                @if (auth()->user()->hasPermission('services.view'))
                    <a class="side-link {{ request()->routeIs('services.*') ? 'is-active' : '' }}" href="{{ route('services.index') }}" @if (request()->routeIs('services.*')) aria-current="page" @endif><span class="nav-icon">⚙</span>Service jobs</a>
                @endif
                @if (auth()->user()->hasPermission('customers.manage'))
                    <a class="side-link {{ request()->routeIs('customers.*') ? 'is-active' : '' }}" href="{{ route('customers.index') }}" @if (request()->routeIs('customers.*')) aria-current="page" @endif><span class="nav-icon">♧</span>Customers</a>
                @endif
                @if (auth()->user()->hasPermission('employees.view'))
                    <a class="side-link {{ request()->routeIs('employees.*') ? 'is-active' : '' }}" href="{{ route('employees.index') }}" @if (request()->routeIs('employees.*')) aria-current="page" @endif><span class="nav-icon">♙</span>Employees &amp; HR</a>
                @endif
                @if (auth()->user()->hasPermission('attendance.view'))
                    <a class="side-link {{ request()->routeIs('attendance.*') ? 'is-active' : '' }}" href="{{ route('attendance.index') }}" @if (request()->routeIs('attendance.*')) aria-current="page" @endif><span class="nav-icon">◷</span>Attendance</a>
                @endif
                @if (auth()->user()->hasPermission('payroll.view'))
                    <a class="side-link {{ request()->routeIs('payroll.*') ? 'is-active' : '' }}" href="{{ route('payroll.index') }}" @if (request()->routeIs('payroll.*')) aria-current="page" @endif><span class="nav-icon">₱</span>Payroll</a>
                @endif
                @if (auth()->user()->hasPermission('leave.request') || auth()->user()->hasPermission('leave.manage') || auth()->user()->managedEmployees()->exists())
                    <a class="side-link {{ request()->routeIs('leave.*') ? 'is-active' : '' }}" href="{{ route('leave.index') }}" @if (request()->routeIs('leave.*')) aria-current="page" @endif><span class="nav-icon">▣</span>Leave</a>
                @endif
                @if (auth()->user()->hasPermission('reports.view'))
                    <a class="side-link {{ request()->routeIs('reports.*') ? 'is-active' : '' }}" href="{{ route('reports.sales') }}" @if (request()->routeIs('reports.*')) aria-current="page" @endif><span class="nav-icon">▤</span>Sales report</a>
                @endif
                @if (auth()->user()->hasPermission('users.manage'))
                    <a class="side-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}" href="{{ route('admin.users.index') }}" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif><span class="nav-icon">♙</span>User administration</a>
                @endif
                @if (auth()->user()->hasPermission('settings.manage'))
                    <a class="side-link {{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}" href="{{ route('admin.settings.index') }}" @if (request()->routeIs('admin.settings.*')) aria-current="page" @endif><span class="nav-icon">⚙</span>System settings</a>
                @endif
            </nav>
            <div class="sidebar-bottom">
                <div class="account-chip">
                    <span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="account-meta"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->roles->first()?->label ?? 'User' }}</small></span>
                    <span class="online-dot" title="Signed in"></span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="side-link logout-link" type="submit"><span class="nav-icon">↪</span>Sign out</button>
                </form>
                <small class="sidebar-version">High-End Retail © {{ now()->year }}</small>
            </div>
        </aside>
        <button class="sidebar-backdrop" type="button" aria-label="Close navigation"></button>

        <div class="main-column">
            <header class="topbar">
                <button class="mobile-menu" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="sidebar">☰</button>
                <div class="topbar-context">
                    <span class="topbar-context-mark" aria-hidden="true">◈</span>
                    <span><small>WORKSPACE</small><strong>@yield('title', 'Dashboard')</strong></span>
                </div>
                <div class="topbar-right">
                    <span class="date-label">{{ now()->format('D, M j, Y') }}</span>
                    <span class="topbar-user">{{ auth()->user()->name }}</span>
                    <span class="avatar avatar-small">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                </div>
            </header>

            <main class="page-content">
                @yield('content')
            </main>
        </div>
    </div>
    <script>
        const menuButton = document.querySelector('.mobile-menu');
        const sidebar = document.querySelector('.sidebar');
        const sidebarBackdrop = document.querySelector('.sidebar-backdrop');

        const closeSidebar = () => {
            sidebar.classList.remove('is-open');
            menuButton?.setAttribute('aria-expanded', 'false');
        };

        menuButton?.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('is-open');
            menuButton.setAttribute('aria-expanded', String(isOpen));
        });

        sidebarBackdrop?.addEventListener('click', closeSidebar);
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeSidebar();
            }
        });
    </script>
</body>
</html>
