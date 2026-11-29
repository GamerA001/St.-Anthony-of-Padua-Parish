@extends('layouts.admin')

@section('title', 'Albums')

@section('content')
    @php
        $upload_errors = $errors->getBag('photo_upload');
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">Albums</h1>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <form id="album_filter_form" method="GET" action="{{ route('admin.albums.index') }}"
                  class="d-flex flex-wrap align-items-center gap-2 m-0"
                  data-live-search data-live-target="#album_results">
                <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" autocomplete="off"
                       placeholder="Search..." aria-label="Search albums" class="form-control" style="width: 16rem;">

                <x-dropdown label="Filter" button-class="btn btn-outline-secondary dropdown-toggle"
                            menu-class="p-3" menu-width="16rem" auto-close="outside">
                    <div class="mb-3">
                        <label for="filter_sort" class="form-label small mb-1">Sort by</label>
                        <select id="filter_sort" name="sort" class="form-select form-select-sm">
                            <option value="created_desc" @selected($filters['sort'] === 'created_desc')>Created (newest first)</option>
                            <option value="created_asc" @selected($filters['sort'] === 'created_asc')>Created (oldest first)</option>
                            <option value="title_asc" @selected($filters['sort'] === 'title_asc')>Album name (A-Z)</option>
                        </select>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <button type="button" class="btn btn-sm btn-link p-0" data-live-reset>Reset</button>
                        <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                    </div>
                </x-dropdown>
            </form>

            @can('create', \App\Models\Gallery::class)
                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#album_upload_modal">Upload photos</button>
            @endcan
            @can('create', \App\Models\Album::class)
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#album_create_modal">Create album</button>
            @endcan
        </div>
    </div>

    <div id="album_results" aria-live="polite">
        @include('admin.albums._results')
    </div>

    {{-- Auto-open ng modal na nag-fail sa validation (hawak ng live_search.js). --}}
    @if ($errors->getBag('album_store')->any())
        <button type="button" class="d-none" data-bs-toggle="modal" data-bs-target="#album_create_modal"
                data-auto-open tabindex="-1" aria-hidden="true"></button>
    @endif
    @if ($edit_album_id > 0 && $errors->getBag('album_update')->any())
        <button type="button" class="d-none" data-bs-toggle="modal" data-bs-target="#album_edit_modal"
                data-auto-open tabindex="-1" aria-hidden="true"></button>
    @endif
    @if ($upload_errors->any())
        <button type="button" class="d-none" data-bs-toggle="modal" data-bs-target="#album_upload_modal"
                data-auto-open tabindex="-1" aria-hidden="true"></button>
    @endif

    <x-modal id="album_create_modal" title="Create album">
        <form id="album_create_form" method="POST" action="{{ route('admin.albums.store') }}" data-lock-on-submit>
            @csrf
            @include('admin.albums._fields', ['err' => $errors->getBag('album_store'), 'idp' => 'create'])
        </form>

        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" form="album_create_form" class="btn btn-primary">Create</button>
        </x-slot:footer>
    </x-modal>

    <x-modal id="album_edit_modal" title="Edit album">
        <form id="album_edit_form" method="POST" action="{{ $edit_url }}" data-lock-on-submit>
            @csrf
            @method('PUT')
            <input type="hidden" name="edit_id" value="{{ $edit_album_id > 0 ? $edit_album_id : '' }}">
            @include('admin.albums._fields', ['err' => $errors->getBag('album_update'), 'idp' => 'edit'])
        </form>

        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" form="album_edit_form" class="btn btn-primary">Save changes</button>
        </x-slot:footer>
    </x-modal>

    <x-modal id="album_delete_modal" title="Delete album">
        <form id="album_delete_form" method="POST" action="" data-lock-on-submit>
            @csrf
            @method('DELETE')
            <div class="alert alert-warning">
                This will permanently delete the album and <strong>all of its photos</strong>. This cannot be undone.
            </div>
            <label for="delete_album_title" class="form-label small text-muted mb-0">Album</label>
            <input type="text" id="delete_album_title" name="album_title" readonly class="form-control-plaintext fw-semibold">
        </form>

        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" form="album_delete_form" class="btn btn-danger">Delete album</button>
        </x-slot:footer>
    </x-modal>

    <x-modal id="album_upload_modal" title="Upload photos">
        <form id="album_upload_form" method="POST" action="{{ route('admin.albums.upload') }}"
              enctype="multipart/form-data" data-lock-on-submit>
            @csrf

            @if ($upload_errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0 ps-3">
                        @foreach ($upload_errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="border border-2 border-secondary-subtle rounded p-3 text-center mb-3" style="border-style: dashed !important;">
                <div class="fw-semibold mb-2">
                    Upload images max: {{ config('parish.upload.max_total_mb') }} mb (png, jpeg, or jpg)
                </div>
                <input type="file" name="photos[]" multiple required accept="image/jpeg,image/png"
                       aria-label="Photos" class="form-control"
                       data-max-files="{{ config('parish.upload.max_files_per_request') }}"
                       data-max-total-mb="{{ config('parish.upload.max_total_mb') }}"
                       data-max-file-mb="{{ config('parish.upload.max_file_mb') }}">
                <div class="form-text">
                    Up to {{ config('parish.upload.max_files_per_request') }} photos at a time,
                    {{ config('parish.upload.max_file_mb') }} MB each.
                </div>
                <div class="text-danger small mt-1 d-none" data-upload-feedback role="alert"></div>
            </div>

            <div class="mb-0">
                <label for="upload_album_id" class="form-label">Select album:</label>
                @if ($album_options->isEmpty())
                    <div class="text-muted small">there's no albums yet</div>
                @else
                    <select id="upload_album_id" name="album_id" required
                            class="form-select @if ($upload_errors->has('album_id')) is-invalid @endif">
                        <option value="">-- Select Album --</option>
                        @foreach ($album_options as $option)
                            <option value="{{ $option->id }}" @selected((int) old('album_id') === $option->id)>{{ $option->album_title }}</option>
                        @endforeach
                    </select>
                    @if ($upload_errors->has('album_id'))
                        <div class="invalid-feedback">{{ $upload_errors->first('album_id') }}</div>
                    @endif
                @endif
            </div>
        </form>

        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" form="album_upload_form" class="btn btn-primary"
                    @if ($album_options->isEmpty()) disabled @endif>Upload</button>
        </x-slot:footer>
    </x-modal>
@endsection