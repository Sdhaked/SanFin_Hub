@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
@include('partials.page-heading', ['title' => 'Notifications & Record Checks', 'subtitle' => 'Actionable stock, proof and invoice reminders.'])
<div class="sf-card"><div class="sf-card-body">@forelse($alerts as $alert)<div class="d-flex gap-3 align-items-start border-bottom py-3"><span class="sf-alert-dot mt-2"></span><div class="flex-grow-1"><h2 class="h6 mb-1">{{ $alert['title'] }}</h2><p class="text-muted mb-1">{{ $alert['message'] }}</p>@if(isset($alert['url']))<a class="small" href="{{ $alert['url'] }}">Review record</a>@endif</div><span class="badge bg-light text-dark">{{ $alert['level'] ?? 'Notice' }}</span></div>@empty<div class="sf-empty">No alerts. All records are in good order.</div>@endforelse</div></div>
@endsection
