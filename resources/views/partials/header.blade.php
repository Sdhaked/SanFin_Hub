<header class="sf-header">
    <div class="d-flex align-items-center gap-2">
        <button class="sf-toggle" type="button" data-sidebar-toggle aria-label="Toggle menu">☰</button>
        <div>
            <div class="fw-bold">Central Finance Control Room</div>
            <small class="text-muted d-none d-sm-inline" title="{{ $entitySummaryLabel ?: 'No active entities' }}">{{ Illuminate\Support\Str::limit($entitySummaryLabel ?: 'No active entities', 90) }}</small>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a class="btn btn-sm btn-light position-relative" href="{{ route('notifications.index') }}" aria-label="Notifications">
            Alerts
            @isset($notificationCount)
                @if($notificationCount > 0)<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $notificationCount }}</span>@endif
            @endisset
        </a>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" data-bs-display="static" type="button" aria-expanded="false">{{ auth()->user()->name ?? 'Account' }}</button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text small text-muted">{{ auth()->user()->email ?? '' }}</span></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item" type="submit">Logout</button></form>
                </li>
            </ul>
        </div>
    </div>
</header>
