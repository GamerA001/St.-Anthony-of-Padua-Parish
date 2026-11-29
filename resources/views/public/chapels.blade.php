@extends('layouts.public')

@section('title', 'Chapels')

@inject('album_service', 'App\Services\AlbumService')

@section('content')
    <h1 class="h3 mb-3">Chapels</h1>

    @forelse ($chapel_groups as $chapels)
        <section class="mb-4">
            <h2 class="h5 border-bottom pb-2 mb-3">{{ $chapels->first()->area->area_name }}</h2>

            <div class="row g-3">
                @foreach ($chapels as $chapel)
                    <div class="col-12 col-md-6 col-lg-4">
                        <article class="card shadow-sm h-100">
                            <img src="{{ $album_service->thumbUrl($chapel->chapel_thumbnail) }}" alt="" loading="lazy"
                                 class="card-img-top object-fit-cover" style="height: 12rem;">

                            <div class="card-body">
                                <h3 class="h6">{{ $chapel->chapel_name }}</h3>
                                <dl class="small mb-0">
                                    <dt>Address</dt>
                                    <dd>{{ $chapel->chapel_address }}</dd>
                                    <dt>Patron saint</dt>
                                    <dd>{{ $chapel->patron_st }}</dd>
                                    <dt>Fiesta</dt>
                                    <dd class="mb-0">{{ $chapel->fiesta }}</dd>
                                    @if ($chapel->est_at)
                                        <dt class="mt-2">Established</dt>
                                        <dd class="mb-0">{{ $chapel->est_at->format('M j, Y') }}</dd>
                                    @endif
                                </dl>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>
    @empty
        <div class="text-center text-muted py-5 bg-white rounded shadow-sm">No chapels to show yet.</div>
    @endforelse
@endsection