<aside class="sf-sidebar" aria-label="Main navigation">
    <a class="sf-brand text-decoration-none text-white" href="{{ route('dashboard') }}">
        <span class="sf-brand-mark">SF</span>
        <span>SanFin Hub</span>
    </a>
    <nav class="sf-nav">
        <div class="sf-nav-label">Overview</div>
        <a class="sf-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="sf-nav-icon">⌂</span> Dashboard</a>
        <div class="sf-nav-label">Master Data</div>
        <a class="sf-nav-link {{ request()->routeIs('entities.*') ? 'active' : '' }}" href="{{ route('entities.index') }}"><span class="sf-nav-icon">&bull;</span> Entity Settings</a>
        <a class="sf-nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}" href="{{ route('customers.index') }}"><span class="sf-nav-icon">◉</span> Customers</a>
        <a class="sf-nav-link {{ request()->routeIs('services.*') ? 'active' : '' }}" href="{{ route('services.index') }}"><span class="sf-nav-icon">◆</span> Services</a>
        <a class="sf-nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}" href="{{ route('products.index') }}"><span class="sf-nav-icon">▣</span> Products & Stock</a>
        <a class="sf-nav-link {{ request()->routeIs('accounts.*') ? 'active' : '' }}" href="{{ route('accounts.index') }}"><span class="sf-nav-icon">≡</span> Accounts</a>
        <div class="sf-nav-label">Transactions</div>
        <a class="sf-nav-link {{ request()->routeIs('income.*') ? 'active' : '' }}" href="{{ route('income.index') }}"><span class="sf-nav-icon">↗</span> Income / Sales</a>
        <a class="sf-nav-link {{ request()->routeIs('expenses.*') ? 'active' : '' }}" href="{{ route('expenses.index') }}"><span class="sf-nav-icon">↘</span> Expenses</a>
        <div class="sf-nav-label">Insights</div>
        @if(Route::has('reports.index'))<a class="sf-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}"><span class="sf-nav-icon">▤</span> Reports & Exports</a>@endif
        <a class="sf-nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}"><span class="sf-nav-icon">●</span> Notifications</a>
    </nav>
</aside>
