@extends('layouts.admin')

@section('title', $album->album_title)

@section('content')
    <div class="mb-3">
        <a href="{{ route('admin.albums.index') }}" class="small text-decoration-none">&larr; Back to albums</a>

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mt-1">
            <div>
                <h1 class="h4 mb-0">{{ $album->album_title }}</h1>
                @if ($album->description)
                    <p class="text-muted mb-0">{{ $album->description }}</p>
                @endif
            </div>
            <div class="text-muted small">
                {{ $album->img_count }} {{ \Illuminate\Support\Str::plural('image', $album->img_count) }}
            </div>
        </div>
    </div>

    <div data-gallery class="pb-5">
        @forelse ($groups as $month => $photos)
            <h2 class="h5 mt-4 mb-3">{{ $month }}</h2>

            {{-- Masonry gamit ang CSS columns. --}}
            <div style="column-width: 16rem; column-gap: 1rem;">
                @foreach ($photos as $photo)
                    <div class="position-relative mb-3 rounded overflow-hidden bg-white shadow-sm"
                         style="break-inside: avoid; user-select: none; -webkit-touch-callout: none; touch-action: pan-y;"
                         data-photo-id="{{ $photo->id }}" tabindex="0" role="checkbox" aria-checked="false"
                         aria-label="Photo uploaded {{ $photo->uploaded_at?->format('M j, Y') }}">
                        <img src="{{ asset('storage/'.$photo->photo_path) }}" alt="" loading="lazy" draggable="false"
                             class="d-block w-100 h-auto">
                        <span class="position-absolute top-0 end-0 m-2 badge rounded-pill text-bg-primary d-none" data-check>&#10003;</span>
                    </div>
                @endforeach
            </div>
        @empty
            <div class="text-center text-muted py-5 bg-white rounded shadow-sm">
                No photos in this album yet. Use "Upload photos" in the Albums page to add some.
            </div>
        @endforelse
    </div>

    @can('update', \App\Models\Gallery::class)
        {{-- Selection bar: lalabas lang kapag may piniling photo (hawak ng gallery_select.js). --}}
        <div class="fixed-bottom d-none pe-none" data-selection-bar>
            <div class="container pb-3 d-flex justify-content-center">
                <div class="card shadow-lg border-0 pe-auto">
                    <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center gap-2">
                        <span class="me-2"><span data-selected-count>0</span> selected</span>

                        <x-dropdown label="Move to other album" direction="up" align="start"
                                    button-class="btn btn-sm btn-outline-primary"
                                    menu-class="p-3" menu-width="16rem" auto-close="outside">
                            @if ($other_albums->isEmpty())
                                <span class="text-muted small">there's no albums yet</span>
                            @else
                                <form id="gallery_move_form" method="POST" action="{{ route('admin.galleries.move') }}" data-lock-on-submit>
                                    @csrf
                                    <input type="hidden" name="from_album_id" value="{{ $album->id }}">
                                    <div data-selected-inputs></div>

                                    <label for="move_album_id" class="form-label small mb-1">Move to</label>
                                    <select id="move_album_id" name="album_id" required class="form-select form-select-sm mb-2">
                                        <option value="">-- Select album --</option>
                                        @foreach ($other_albums as $option)
                                            <option value="{{ $option->id }}">{{ $option->album_title }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary w-100">Move</button>
                                </form>
                            @endif
                        </x-dropdown>

                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal"
                                data-bs-target="#gallery_delete_modal">Delete</button>
                        <button type="button" class="btn btn-sm btn-link" data-selection-clear>Clear</button>
                    </div>
                </div>
            </div>
        </div>

        <x-modal id="gallery_delete_modal" title="Delete photos">
            <form id="gallery_delete_form" method="POST" action="{{ route('admin.galleries.destroy') }}" data-lock-on-submit>
                @csrf
                @method('DELETE')
                <input type="hidden" name="from_album_id" value="{{ $album->id }}">
                <div data-selected-inputs></div>

                <div class="alert alert-warning mb-0">
                    This will permanently delete <strong><span data-selected-count>0</span></strong> photo(s)
                    from this album. This cannot be undone.
                </div>
            </form>

            <x-slot:footer>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="gallery_delete_form" class="btn btn-danger">Delete</button>
            </x-slot:footer>
        </x-modal>
    @endcan
@endsection