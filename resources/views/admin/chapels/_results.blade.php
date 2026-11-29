@if ($chapels->isEmpty())
    <div class="text-center text-muted py-5 bg-white rounded shadow-sm">
        There is no chapels found. Please add a new ones.
    </div>
@else
    <div class="table-responsive-xl">
        <table class="table table-hover align-middle bg-white shadow-sm mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Coordinator</th>
                    <th scope="col">Address</th>
                    <th scope="col">Area</th>
                    <th scope="col">Fiesta</th>
                    <th scope="col">Patron</th>
                    <th scope="col">Establish</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($chapels as $chapel)
                    <tr>
                        <td>{{ $chapel->chapel_name }}</td>
                        <td>{{ $chapel->chapel_coordinator }}</td>
                        <td>{{ $chapel->chapel_address }}</td>
                        <td>
                            {{ $chapel->area?->area_name }}
                            @if ($chapel->area?->status === 'disabled')
                                <span class="text-muted small">(disabled)</span>
                            @endif
                        </td>
                        <td>{{ $chapel->fiesta }}</td>
                        <td>{{ $chapel->patron_st }}</td>
                        <td>{{ $chapel->est_at?->format('M j, Y') ?? '—' }}</td>
                        <td>
                            <span class="badge {{ $chapel->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                {{ ucfirst($chapel->status) }}
                            </span>
                        </td>
                        <td class="text-end">
                            @can('update', $chapel)
                                <x-dropdown label="⋮" aria-label="Actions for {{ $chapel->chapel_name }}">
                                    <button type="button" class="dropdown-item"
                                            data-bs-toggle="modal" data-bs-target="#chapel_edit_modal"
                                            data-fill-form="#chapel_edit_form"
                                            data-fill-action="{{ route('admin.chapels.update', $chapel) }}"
                                            data-fill-values="{{ json_encode([
                                                'edit_id' => $chapel->id,
                                                'area_id' => $chapel->area_id,
                                                'chapel_name' => $chapel->chapel_name,
                                                'chapel_address' => $chapel->chapel_address,
                                                'chapel_coordinator' => $chapel->chapel_coordinator,
                                                'patron_st' => $chapel->patron_st,
                                                'fiesta' => $chapel->fiesta,
                                                'est_at' => $chapel->est_at?->format('Y-m-d'),
                                            ]) }}">Edit</button>

                                    @if ($chapel->status === 'active')
                                        <button type="button" class="dropdown-item text-danger"
                                                data-bs-toggle="modal" data-bs-target="#chapel_disable_modal"
                                                data-fill-form="#chapel_disable_modal_form"
                                                data-fill-action="{{ route('admin.chapels.disable', $chapel) }}"
                                                data-fill-values="{{ json_encode(['chapel_name' => $chapel->chapel_name]) }}">Disable</button>
                                    @else
                                        <button type="button" class="dropdown-item text-success"
                                                data-bs-toggle="modal" data-bs-target="#chapel_enable_modal"
                                                data-fill-form="#chapel_enable_modal_form"
                                                data-fill-action="{{ route('admin.chapels.enable', $chapel) }}"
                                                data-fill-values="{{ json_encode(['chapel_name' => $chapel->chapel_name]) }}">Enable</button>
                                    @endif
                                </x-dropdown>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <div class="text-muted small">{{ $chapels->count() }} of {{ $chapels->total() }}</div>
        <div>{{ $chapels->links('pagination::bootstrap-5') }}</div>
    </div>
@endif