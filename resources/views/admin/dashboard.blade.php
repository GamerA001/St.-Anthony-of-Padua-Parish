@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    {{-- Ang flash 'Successfully logged in!' ay lumalabas na sa <x-flash /> ng layouts/admin. --}}

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h1 class="h3 mb-1">Welcome Admin {{ $user->firstname }}!</h1>
            <p class="text-muted mb-0">St. Anthony Padua Parish Admin Dashboard</p>
        </div>
    </section>

    <h2 class="h6 text-uppercase text-muted mb-3">Overview</h2>
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Active Clergies</div>
                    <div class="display-6">{{ $stats['clergies'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Albums</div>
                    <div class="display-6">{{ $stats['albums'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Active Chapels</div>
                    <div class="display-6">{{ $stats['chapels'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <section class="card shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h6 text-uppercase text-muted mb-3">Reminders</h2>

            @if ($reminders['clergy_notices']->isNotEmpty())
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <p class="mb-0 fw-semibold">These clergies reached their 3-years of service, please add the new ones.</p>
                        <a href="{{ url('/admin/clergies') }}" class="btn btn-sm btn-outline-primary">View all</a>
                    </div>

                    @foreach ($reminders['clergy_notices'] as $notice)
                        <div class="card border-warning mb-2">
                            <div class="card-body py-2 d-flex justify-content-between align-items-center gap-3">
                                <div>
                                    <strong>{{ $notice->data['clergy_name'] ?? 'Clergy' }}</strong>
                                    @if (! empty($notice->data['message']))
                                        <div class="text-muted small">{{ $notice->data['message'] }}</div>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('admin.notifications.read', $notice->id) }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">Mark as read</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @foreach ($reminders['birthdays'] as $clergy)
                <div class="card border-info mb-2">
                    <div class="card-body py-2">
                        {{ $clergy->clergy_name }} celebrates their birthday today, don't miss it out!
                    </div>
                </div>
            @endforeach

            @foreach ($reminders['sacerdotal'] as $clergy)
                <div class="card border-info mb-2">
                    <div class="card-body py-2">
                        {{ $clergy->clergy_name }} celebrates their sacerdotal anniversary today, don't miss it out!
                    </div>
                </div>
            @endforeach

            @if ($reminders['clergy_notices']->isEmpty() && $reminders['birthdays']->isEmpty() && $reminders['sacerdotal']->isEmpty())
                <p class="text-muted mb-0">No reminders for today.</p>
            @endif
        </div>
    </section>

    <section class="card shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 text-uppercase text-muted mb-0">Recent Activities</h2>
                <a href="{{ url('/admin/audit-logs') }}" class="btn btn-sm btn-outline-primary">View all</a>
            </div>

            @forelse ($recent_logs as $log)
                <div class="card mb-2">
                    <div class="card-body py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <div class="fw-semibold">{{ $log->action }}</div>
                            <div class="text-muted small">
                                {{ $log->email_address }} &middot; {{ $log->target_table }} &middot; {{ $log->device_model }}
                            </div>
                        </div>
                        <div class="text-muted small">{{ $log->logged_at?->format('M d, Y h:i A') }}</div>
                    </div>
                </div>
            @empty
                <p class="text-muted mb-0">No activities yet.</p>
            @endforelse
        </div>
    </section>
@endsection