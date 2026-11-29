<div class="table-responsive-lg">
    <table class="table table-hover align-middle bg-white shadow-sm mb-0">
        <thead class="table-light">
            <tr>
                <th scope="col">Image and Name</th>
                <th scope="col">Role</th>
                <th scope="col">Sacerdotal</th>
                <th scope="col">Birthday</th>
                <th scope="col">Start of service</th>
                <th scope="col">End of service</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($clergies as $clergy)
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            @if ($clergy->profile_image)
                                <img src="{{ asset('storage/'.$clergy->profile_image) }}" alt="" width="40" height="40"
                                     loading="lazy" class="rounded-circle object-fit-cover me-2">
                            @else
                                <span class="rounded-circle bg-secondary text-white d-inline-flex align-items-center justify-content-center me-2"
                                      style="width: 40px; height: 40px;">{{ mb_strtoupper(mb_substr($clergy->clergy_name, 0, 1)) }}</span>
                            @endif
                            <span>{{ $clergy->clergy_name }}</span>
                        </div>
                    </td>
                    <td>{{ $clergy->clergy_role }}</td>
                    <td>{{ $clergy->sacerdotal_date?->format('M j, Y') ?? '—' }}</td>
                    <td>{{ $clergy->birthdate?->format('M j, Y') }}</td>
                    <td>{{ $clergy->start_at?->format('M j, Y') }}</td>
                    <td>{{ $clergy->end_at?->format('M j, Y') }}</td>
                    <td>
                        <span class="badge {{ $clergy->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">
                            {{ ucfirst($clergy->status) }}
                        </span>
                    </td>
                    <td class="text-end">
                        @can('update', $clergy)
                            <div class="dropdown">
                                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown"
                                        aria-expanded="false" aria-label="Actions for {{ $clergy->clergy_name }}">&#8942;</button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <button type="button" class="dropdown-item"
                                                data-bs-toggle="modal" data-bs-target="#clergy_edit_modal"
                                                data-fill-form="#clergy_edit_form"
                                                data-fill-action="{{ route('admin.clergies.update', $clergy) }}"
                                                data-fill-values="{{ json_encode([
                                                    'edit_id' => $clergy->id,
                                                    'clergy_name' => $clergy->clergy_name,
                                                    'clergy_role' => $clergy->clergy_role,
                                                    'birthdate' => $clergy->birthdate?->format('Y-m-d'),
                                                    'sacerdotal_date' => $clergy->sacerdotal_date?->format('Y-m-d'),
                                                    'start_at' => $clergy->start_at?->format('Y-m-d'),
                                                    'end_at' => $clergy->end_at?->format('Y-m-d'),
                                                ]) }}">Edit</button>
                                    </li>
                                </ul>
                            </div>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">No clergies found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
    <div class="text-muted small">{{ $clergies->count() }} of {{ $clergies->total() }}</div>
    <div>{{ $clergies->links('pagination::bootstrap-5') }}</div>
</div>