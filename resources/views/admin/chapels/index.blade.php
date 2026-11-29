@extends('layouts.admin')

@section('title', 'Chapels')

@section('content')
    <h1 class="h4 mb-3">Chapels</h1>

    {{-- ===== Areas ===== --}}
    <section class="mb-5">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h5 mb-0">Areas</h2>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <form id="area_filter_form" method="GET" action="{{ route('admin.chapels.index') }}" class="m-0"
                      data-live-search data-live-target="#area_results"
                      data-live-params="area_q,areas_page,section">
                    <input type="hidden" name="section" value="areas">
                    <input type="search" name="area_q" value="{{ $area_q }}" maxlength="100" autocomplete="off"
                           placeholder="Search..." aria-label="Search areas" class="form-control" style="width: 16rem;">
                </form>

                @can('create', \App\Models\ChapelArea::class)
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#area_add_modal">Add area</button>
                @endcan
            </div>
        </div>

        <div id="area_results" aria-live="polite">
            @include('admin.chapels._areas')
        </div>
    </section>

    {{-- ===== Chapels ===== --}}
    <section>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h5 mb-0">Chapels</h2>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <form id="chapel_filter_form" method="GET" action="{{ route('admin.chapels.index') }}"
                      class="d-flex flex-wrap align-items-center gap-2 m-0"
                      data-live-search data-live-target="#chapel_results"
                      data-live-params="q,area,patron,est_at,chapels_page,section">
                    <input type="hidden" name="section" value="chapels">
                    <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" autocomplete="off"
                           placeholder="Search..." aria-label="Search chapels" class="form-control" style="width: 16rem;">

                    <x-dropdown label="Filter" button-class="btn btn-outline-secondary dropdown-toggle"
                                menu-class="p-3" menu-width="16rem" auto-close="outside">
                        <div class="mb-2">
                            <label for="filter_area" class="form-label small mb-1">Area</label>
                            <select id="filter_area" name="area" class="form-select form-select-sm">
                                <option value="">All areas</option>
                                @foreach ($options['areas'] as $area_option)
                                    <option value="{{ $area_option->id }}" @selected($filters['area'] === (int) $area_option->id)>{{ $area_option->area_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-2">
                            <label for="filter_patron" class="form-label small mb-1">Patron saint</label>
                            <select id="filter_patron" name="patron" class="form-select form-select-sm">
                                <option value="">All patrons</option>
                                @foreach ($options['patrons'] as $patron)
                                    <option value="{{ $patron }}" @selected($filters['patron'] === $patron)>{{ $patron }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="filter_est_at" class="form-label small mb-1">Establish date</label>
                            <select id="filter_est_at" name="est_at" class="form-select form-select-sm">
                                <option value="">Default (latest added)</option>
                                <option value="asc" @selected($filters['est_at'] === 'asc')>Ascending</option>
                                <option value="desc" @selected($filters['est_at'] === 'desc')>Descending</option>
                            </select>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <button type="button" class="btn btn-sm btn-link p-0" data-live-reset>Reset</button>
                            <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                        </div>
                    </x-dropdown>
                </form>

                @can('create', \App\Models\Chapel::class)
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#chapel_add_modal">Add chapel</button>
                @endcan
            </div>
        </div>

        <div id="chapel_results" aria-live="polite">
            @include('admin.chapels._results')
        </div>
    </section>

    {{-- Auto-open ng modal na nag-fail sa validation (hawak ng live_search.js). --}}
    @if ($errors->getBag('area_store')->any())
        <button type="button" class="d-none" data-bs-toggle="modal" data-bs-target="#area_add_modal"
                data-auto-open tabindex="-1" aria-hidden="true"></button>
    @endif
    @if ($edit_id > 0 && $errors->getBag('area_update')->any())
        <button type="button" class="d-none" data-bs-toggle="modal" data-bs-target="#area_edit_modal"
                data-auto-open tabindex="-1" aria-hidden="true"></button>
    @endif
    @if ($errors->getBag('chapel_store')->any())
        <button type="button" class="d-none" data-bs-toggle="modal" data-bs-target="#chapel_add_modal"
                data-auto-open tabindex="-1" aria-hidden="true"></button>
    @endif
    @if ($edit_id > 0 && $errors->getBag('chapel_update')->any())
        <button type="button" class="d-none" data-bs-toggle="modal" data-bs-target="#chapel_edit_modal"
                data-auto-open tabindex="-1" aria-hidden="true"></button>
    @endif

    {{-- ===== Area modals ===== --}}
    <x-modal id="area_add_modal" title="Add area">
        <form id="area_add_form" method="POST" action="{{ route('admin.chapel_areas.store') }}" data-lock-on-submit>
            @csrf
            <label for="add_area_name" class="form-label">Area name</label>
            <input type="text" id="add_area_name" name="area_name" maxlength="100" required
                   value="{{ $errors->getBag('area_store')->any() ? old('area_name') : '' }}"
                   class="form-control @if ($errors->getBag('area_store')->has('area_name')) is-invalid @endif">
            @if ($errors->getBag('area_store')->has('area_name'))
                <div class="invalid-feedback">{{ $errors->getBag('area_store')->first('area_name') }}</div>
            @endif
        </form>

        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" form="area_add_form" class="btn btn-primary">Save</button>
        </x-slot:footer>
    </x-modal>

    <x-modal id="area_edit_modal" title="Edit area">
        <form id="area_edit_form" method="POST"
              action="{{ $errors->getBag('area_update')->any() ? $area_edit_url : '' }}" data-lock-on-submit>
            @csrf
            @method('PUT')
            <input type="hidden" name="edit_id"
                   value="{{ $errors->getBag('area_update')->any() ? $edit_id : '' }}">
            <label for="edit_area_name" class="form-label">Area name</label>
            <input type="text" id="edit_area_name" name="area_name" maxlength="100" required
                   value="{{ $errors->getBag('area_update')->any() ? old('area_name') : '' }}"
                   class="form-control @if ($errors->getBag('area_update')->has('area_name')) is-invalid @endif">
            @if ($errors->getBag('area_update')->has('area_name'))
                <div class="invalid-feedback">{{ $errors->getBag('area_update')->first('area_name') }}</div>
            @endif
        </form>

        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" form="area_edit_form" class="btn btn-primary">Save changes</button>
        </x-slot:footer>
    </x-modal>

    @include('admin.chapels._status_modal', [
        'id' => 'area_disable_modal',
        'title' => 'Disable area',
        'message' => 'This area and all of its chapels will be hidden from the public website. The status of each chapel will not change.',
        'label' => 'Area',
        'field' => 'area_name',
        'button' => 'Disable area',
        'button_class' => 'btn-danger',
    ])

    @include('admin.chapels._status_modal', [
        'id' => 'area_enable_modal',
        'title' => 'Enable area',
        'message' => 'This area will be enabled. Its active chapels will be visible on the public website again.',
        'label' => 'Area',
        'field' => 'area_name',
        'button' => 'Enable area',
        'button_class' => 'btn-success',
    ])

    {{-- ===== Chapel modals ===== --}}
    <x-modal id="chapel_add_modal" title="Add chapel">
        <form id="chapel_add_form" method="POST" action="{{ route('admin.chapels.store') }}"
              enctype="multipart/form-data" data-lock-on-submit>
            @csrf
            @include('admin.chapels._fields', [
                'mode' => 'create',
                'err' => $errors->getBag('chapel_store'),
                'idp' => 'add',
                'areas_list' => $options['areas'],
            ])
        </form>

        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" form="chapel_add_form" class="btn btn-primary"
                    @if ($options['areas']->isEmpty()) disabled @endif>Save</button>
        </x-slot:footer>
    </x-modal>

    <x-modal id="chapel_edit_modal" title="Edit chapel">
        <form id="chapel_edit_form" method="POST"
              action="{{ $errors->getBag('chapel_update')->any() ? $chapel_edit_url : '' }}"
              enctype="multipart/form-data" data-lock-on-submit>
            @csrf
            @method('PUT')
            <input type="hidden" name="edit_id"
                   value="{{ $errors->getBag('chapel_update')->any() ? $edit_id : '' }}">
            @include('admin.chapels._fields', [
                'mode' => 'edit',
                'err' => $errors->getBag('chapel_update'),
                'idp' => 'edit',
                'areas_list' => $options['areas'],
            ])
        </form>

        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" form="chapel_edit_form" class="btn btn-primary">Save changes</button>
        </x-slot:footer>
    </x-modal>

    @include('admin.chapels._status_modal', [
        'id' => 'chapel_disable_modal',
        'title' => 'Disable chapel',
        'message' => 'This chapel will be hidden from the public website.',
        'label' => 'Chapel',
        'field' => 'chapel_name',
        'button' => 'Disable chapel',
        'button_class' => 'btn-danger',
    ])

    @include('admin.chapels._status_modal', [
        'id' => 'chapel_enable_modal',
        'title' => 'Enable chapel',
        'message' => 'This chapel will be enabled. It will be visible on the public website only if its area is also active.',
        'label' => 'Chapel',
        'field' => 'chapel_name',
        'button' => 'Enable chapel',
        'button_class' => 'btn-success',
    ])
@endsection