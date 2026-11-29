<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Home') - St. Anthony Padua Parish</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light d-flex flex-column min-vh-100">
    <header class="bg-dark">
        <nav class="container d-flex flex-wrap align-items-center justify-content-between gap-2 py-3"
             aria-label="Main">
            <a href="{{ route('public.home') }}" class="text-white fw-semibold text-decoration-none">
                St. Anthony Padua Parish
            </a>

            <ul class="nav">
                @foreach ([
                    ['public.home', 'public.home', 'Home'],
                    ['public.albums.index', 'public.albums.*', 'Albums'],
                    ['public.clergies.index', 'public.clergies.*', 'Clergies'],
                    ['public.chapels.index', 'public.chapels.*', 'Chapels'],
                ] as [$route_name, $pattern, $label])
                    <li class="nav-item">
                        <a href="{{ route($route_name) }}"
                           class="nav-link px-2 {{ request()->routeIs($pattern) ? 'text-white fw-semibold' : 'text-white-50' }}"
                           @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </header>

    <main class="container py-4 flex-grow-1">
        @yield('content')
    </main>

    <footer class="border-top bg-white py-3">
        <div class="container text-center text-muted small">
            &copy; {{ now()->year }} St. Anthony Padua Parish
        </div>
    </footer>
</body>
</html>