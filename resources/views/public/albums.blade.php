@extends('layouts.public')

@section('title', 'Albums')

@inject('album_service', 'App\Services\AlbumService')

@section('content')
    <h1 class="h3 mb-3">Albums</h1>

    @if ($albums->isEmpty())
        <div class="text-center text-muted py-5 bg-white rounded shadow-sm">No albums to show yet.</div>
    @else
        <div class="row g-3">
            @foreach ($albums as $album)
                <div class="col-12 col-md-6 col-lg-4">
                    <article class="card shadow-sm h-100">
                        <img src="{{ $album_service->thumbUrl($album->album_thumb) }}" alt="" loading="lazy"
                             class="card-img-top object-fit-cover" style="height: 12rem;">

                        <div class="card-body">
                            <h2 class="h6">
                                <a href="{{ route('public.albums.show', ['album' => $album->slug]) }}"
                                   class="stretched-link text-decoration-none text-body">{{ $album->album_title }}</a>
                            </h2>

                            @if ($album->description)
                                <p class="text-muted small mb-2">{{ $album->description }}</p>
                            @endif

                            <div class="d-flex justify-content-between text-muted small">
                                <span>{{ $album->img_count }} {{ \Illuminate\Support\Str::plural('image', $album->img_count) }}</span>
                                <span>{{ $album->created_at?->format('M j, Y') }}</span>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    @endif

    <div class="d-flex justify-content-center mt-4">
        {{ $albums->links('pagination::bootstrap-5') }}
    </div>
@endsection