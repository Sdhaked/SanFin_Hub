<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="sf-page-title">{{ $title }}</h1>
        @isset($subtitle)<p class="sf-page-subtitle">{{ $subtitle }}</p>@endisset
    </div>
    @isset($actions)<div class="d-flex flex-wrap gap-2">{{ $actions }}</div>@endisset
</div>
