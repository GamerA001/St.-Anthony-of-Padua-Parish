@inject('album_service', 'App\Services\AlbumService')

@if ($albums->isEmpty())
    <div class="text-center text-muted py-5 bg-white rounded shadow-sm">No albums found.</div>
@else
    <div class="row g-3">
        @foreach ($albums as $album)
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card shadow-sm h-100">
                    <a href="{{ route('admin.albums.show', ['album' => $album->slug]) }}">
                        <img src="{{ $album_service->thumbUrl($album->album_thumb) }}" alt="" loading="lazy"
                             class="card-img-top object-fit-cover" style="height: 12rem;">
                    </a>

                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <a href="{{ route('admin.albums.show', ['album' => $album->slug]) }}"
                               class="fw-semibold text-decoration-none text-body">{{ $album->album_title }}</a>

                            @canany(['update', 'delete'], $album)
                                <x-dropdown label="⋮" aria-label="Actions for {{ $album->album_title }}">
                                    @can('update', $album)
                                        <button type="button" class="dropdown-item"
                                                data-bs-toggle="modal" data-bs-target="#album_edit_modal"
                                                data-fill-form="#album_edit_form"
                                                data-fill-action="{{ route('admin.albums.update', $album) }}"
                                                data-fill-values="{{ json_encode([
                                                    'edit_id' => $album->id,
                                                    'album_title' => $album->album_title,
                                                    'description' => $album->description,
                                                ]) }}">Edit</button>
                                    @endcan
                                    @can('delete', $album)
                                        <button type="button" class="dropdown-item text-danger"
                                                data-bs-toggle="modal" data-bs-target="#album_delete_modal"
                                                data-fill-form="#album_delete_form"
                                                data-fill-action="{{ route('admin.albums.destroy', $album) }}"
                                                data-fill-values="{{ json_encode(['album_title' => $album->album_title]) }}">Delete</button>
                                    @endcan
                                </x-dropdown>
                            @endcanany
                        </div>

                        @if ($album->description)
                            <p class="text-muted small mb-2">{{ $album->description }}</p>
                        @endif

                        <div class="d-flex justify-content-between text-muted small mt-2">
                            <span>{{ $album->img_count }} {{ \Illuminate\Support\Str::plural('image', $album->img_count) }}</span>
                            <span>{{ $album->created_at?->format('M j, Y') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
    <div class="text-muted small">{{ $albums->count() }} of {{ $albums->total() }}</div>
    <div>{{ $albums->links('pagination::bootstrap-5') }}</div>
</div>