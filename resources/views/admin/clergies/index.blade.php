@extends('layouts.admin')

@section('title', 'Clergies')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">Clergies</h1>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <form id="clergy_filter_form" method="GET" action="{{ route('admin.clergies.index') }}"
                  class="d-flex flex-wrap align-items-center gap-2 m-0"
                  data-live-search data-live-target="#clergy_results">
                <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" autocomplete="off"
                       placeholder="Search..." aria-label="Search clergies" class="form-control" style="width: 16rem;">

                <div class="dropdown">
                    <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                            data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">Filter</button>
                    <div class="dropdown-menu dropdown-menu-end p-3" style="min-width: 16rem;">
                        <div class="mb-2">
                            <label for="filter_role" class="form-label small mb-1">Role</label>
                            <select id="filter_role" name="role" class="form-select form-select-sm">
                                <option value="">All roles</option>
                                @foreach ($options['roles'] as $role)
                                    <option value="{{ $role }}" @selected($filters['role'] === $role)>{{ $role }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-2">
                            <label for="filter_year" class="form-label small mb-1">Year of service</label>
                            <select id="filter_year" name="year" class="form-select form-select-sm">
                                <option value="">All years</option>
                                @foreach ($options['years'] as $year)
                                    <option value="{{ $year }}" @selected($filters['year'] === (int) $year)>{{ $year }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="filter_status" class="form-label small mb-1">Status</label>
                            <select id="filter_status" name="status" class="form-select form-select-sm">
                                <option value="">All</option>
                                <option value="active" @selected($filters['status'] === 'active')>Active</option>
                                <option value="former" @selected($filters['status'] === 'former')>Former</option>
                            </select>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <button type="button" class="btn btn-sm btn-link p-0" data-live-reset>Reset</button>
                            <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                        </div>
                    </div>
                </div>
            </form>

            @can('create', \App\Models\Clergy::class)
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#clergy_add_modal">Add clergy</button>
            @endcan
        </div>
    </div>

    <div id="clergy_results" aria-live="polite">
        @include('admin.clergies._results')
    </div>

    {{-- Auto-open ng modal na nag-fail sa validation (hawak ng live_search.js). --}}
    @if ($errors->getBag('clergy_store')->any())
        <button type="button" class="d-none" data-bs-toggle="modal" data-bs-target="#clergy_add_modal"
                data-auto-open tabindex="-1" aria-hidden="true"></button>
    @endif
    @if ($edit_clergy_id > 0 && $errors->getBag('clergy_update')->any())
        <button type="button" class="d-none" data-bs-toggle="modal" data-bs-target="#clergy_edit_modal"
                data-auto-open tabindex="-1" aria-hidden="true"></button>
    @endif

    <x-modal id="clergy_add_modal" title="Add clergy">
        <form id="clergy_add_form" method="POST" action="{{ route('admin.clergies.store') }}"
              enctype="multipart/form-data" data-lock-on-submit>
            @csrf
            @include('admin.clergies._fields', [
                'mode' => 'create',
                'err' => $errors->getBag('clergy_store'),
                'idp' => 'add',
            ])
        </form>

        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" form="clergy_add_form" class="btn btn-primary">Save</button>
        </x-slot:footer>
    </x-modal>

    <x-modal id="clergy_edit_modal" title="Edit clergy">
        <form id="clergy_edit_form" method="POST" action="{{ $edit_url }}"
              enctype="multipart/form-data" data-lock-on-submit>
            @csrf
            @method('PUT')
            <input type="hidden" name="edit_id" value="{{ $edit_clergy_id > 0 ? $edit_clergy_id : '' }}">
            @include('admin.clergies._fields', [
                'mode' => 'edit',
                'err' => $errors->getBag('clergy_update'),
                'idp' => 'edit',
            ])
        </form>

        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" form="clergy_edit_form" class="btn btn-primary">Save changes</button>
        </x-slot:footer>
    </x-modal>
@endsection