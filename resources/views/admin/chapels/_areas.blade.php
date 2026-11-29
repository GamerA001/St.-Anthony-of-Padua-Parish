@if ($areas->isEmpty())
    <div class="text-center text-muted py-4 bg-white rounded shadow-sm">There's no area found.</div>
@else
    <div class="row g-3">
        @foreach ($areas as $area)
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <span class="fw-semibold text-break">{{ $area->area_name }}</span>

                            @can('update', $area)
                                <x-dropdown label="⋮" aria-label="Actions for {{ $area->area_name }}">
                                    <button type="button" class="dropdown-item"
                                            data-bs-toggle="modal" data-bs-target="#area_edit_modal"
                                            data-fill-form="#area_edit_form"
                                            data-fill-action="{{ route('admin.chapel_areas.update', $area) }}"
                                            data-fill-values="{{ json_encode([
                                                'edit_id' => $area->id,
                                                'area_name' => $area->area_name,
                                            ]) }}">Edit</button>

                                    @if ($area->status === 'active')
                                        <button type="button" class="dropdown-item text-danger"
                                                data-bs-toggle="modal" data-bs-target="#area_disable_modal"
                                                data-fill-form="#area_disable_modal_form"
                                                data-fill-action="{{ route('admin.chapel_areas.disable', $area) }}"
                                                data-fill-values="{{ json_encode(['area_name' => $area->area_name]) }}">Disable</button>
                                    @else
                                        <button type="button" class="dropdown-item text-success"
                                                data-bs-toggle="modal" data-bs-target="#area_enable_modal"
                                                data-fill-form="#area_enable_modal_form"
                                                data-fill-action="{{ route('admin.chapel_areas.enable', $area) }}"
                                                data-fill-values="{{ json_encode(['area_name' => $area->area_name]) }}">Enable</button>
                                    @endif
                                </x-dropdown>
                            @endcan
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <span class="badge {{ $area->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                {{ ucfirst($area->status) }}
                            </span>
                            <span class="text-muted small">{{ $area->chapel_count }} &middot; chapel/s</span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
    <div class="text-muted small">{{ $areas->count() }} of {{ $areas->total() }}</div>
    <div>{{ $areas->links('pagination::bootstrap-5') }}</div>
</div>