@extends('layouts.public')

@section('title', 'Home')

@section('content')
    <section class="bg-white rounded shadow-sm text-center p-5 mb-4">
        <h1 class="display-6 mb-2">Welcome to St. Anthony Padua Parish</h1>
        <p class="text-muted mb-0">Get to know our parish, our clergies, and our chapels.</p>
    </section>

    <div class="row g-3">
        @foreach ([
            ['public.albums.index', 'Albums', 'Photos from parish celebrations and activities.'],
            ['public.clergies.index', 'Clergies', 'Meet the clergies serving our parish.'],
            ['public.chapels.index', 'Chapels', 'Find the chapels in each area.'],
        ] as [$route_name, $title, $text])
            <div class="col-12 col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body text-center">
                        <h2 class="h5">
                            <a href="{{ route($route_name) }}" class="stretched-link text-decoration-none">{{ $title }}</a>
                        </h2>
                        <p class="text-muted mb-0">{{ $text }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection