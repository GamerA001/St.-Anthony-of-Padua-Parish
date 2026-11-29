@extends('layouts.public')

@section('title', $album->album_title)

@section('content')
    <a href="{{ route('public.albums.index') }}" class="small text-decoration-none">&larr; Back to albums</a>

    <h1 class="h3 mt-1 mb-1">{{ $album->album_title }}</h1>
    @if ($album->description)
        <p class="text-muted">{{ $album->description }}</p>
    @endif

    @forelse ($groups as $month => $photos)
        <h2 class="h5 mt-4 mb-3">{{ $month }}</h2>

        {{-- Masonry gamit ang CSS columns. --}}
        <div style="column-width: 16rem; column-gap: 1rem;">
            @foreach ($photos as $photo)
                <div class="mb-3 rounded overflow-hidden bg-white shadow-sm" style="break-inside: avoid;">
                    <img src="{{ asset('storage/'.$photo->photo_path) }}"
                         alt="Photo from {{ $album->album_title }}" loading="lazy"
                         class="d-block w-100 h-auto">
                </div>
            @endforeach
        </div>
    @empty
        <div class="text-center text-muted py-5 bg-white rounded shadow-sm mt-3">No photos in this album yet.</div>
    @endforelse
@endsection