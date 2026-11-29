<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="{{ route('admin.dashboard') }}">{{ config('app.name') }}</a>
            <ul class="navbar-nav ms-auto align-items-center flex-wrap column-gap-2">
                <li class="nav-item"><a class="nav-link" href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('admin.clergies.index') }}">Clergies</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('admin.albums.index') }}">Albums</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('admin.chapels.index') }}">Chapels</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('admin.settings') }}">Settings</a></li>
                <li class="nav-item">
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-link nav-link">Log out</button>
                    </form>
                </li>
            </ul>
        </div>
    </nav>

    <main class="container py-4">
        <x-flash />

        @yield('content')
    </main>
</body>
</html>