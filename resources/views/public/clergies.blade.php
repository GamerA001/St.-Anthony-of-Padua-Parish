@extends('layouts.public')

@section('title', 'Clergies')

@inject('album_service', 'App\Services\AlbumService')

@section('content')
    <h1 class="h3 mb-3">Clergies</h1>

    @if ($clergies->isEmpty())
        <div class="text-center text-muted py-5 bg-white rounded shadow-sm">No clergies to show yet.</div>
    @else
        <div class="row g-3">
            @foreach ($clergies as $clergy)
                <div class="col-12 col-sm-6 col-lg-3">
                    <article class="card shadow-sm h-100 text-center">
                        <div class="card-body">
                            <img src="{{ $album_service->thumbUrl($clergy->profile_image ?? config('parish.default_images.clergy')) }}"
                                 alt="" width="128" height="128" loading="lazy"
                                 class="rounded-circle object-fit-cover mb-3">
                            <h2 class="h6 mb-1">{{ $clergy->clergy_name }}</h2>
                            <p class="text-muted small mb-0">{{ $clergy->clergy_role }}</p>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    @endif
@endsection