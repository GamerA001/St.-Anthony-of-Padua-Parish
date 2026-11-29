<div class="table-responsive-lg">
    <table class="table table-hover align-middle bg-white shadow-sm mb-0">
        <thead class="table-light">
            <tr>
                <th scope="col">Logged at</th>
                <th scope="col">Email address</th>
                <th scope="col">Action</th>
                <th scope="col">Target table</th>
                <th scope="col">IP address</th>
                <th scope="col">Device</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="text-nowrap">{{ $log->logged_at?->format('M d, Y h:i:s A') }}</td>
                    <td class="text-break">{{ $log->email_address }}</td>
                    <td>{{ $log->action }}</td>
                    <td>{{ $log->target_table }}</td>
                    <td class="text-break">{{ $log->ip_address }}</td>
                    <td>{{ $log->device_model }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">No audit logs found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
    <div class="text-muted small">{{ $logs->count() }} of {{ $logs->total() }}</div>
    <div>{{ $logs->links('pagination::bootstrap-5') }}</div>
</div>