<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') — Mediora Hospital</title>
    <link rel="stylesheet" href="{{ asset('css/app.min.css') }}?v={{ filemtime(public_path('css/app.min.css')) }}">
    @include('layouts.theme')
</head>
<body class="panel" data-page="{{ request()->route()->getName() }}">
@include('pages.partials.preloader')
@include('pages.partials.ambient')
@php($role = auth()->user()?->role)
<header class="portal-header">
    <div class="portal-bar">
        <a class="brand" href="{{ route('landing') }}">Mediora</a>
        <nav aria-label="Main navigation">
            @if (!$role || $role === 'patient')
                <a href="{{ route('landing') }}#directory" @if(request()->routeIs('doctors.show', 'book')) aria-current="location" @endif>Find a doctor</a>
                <a href="{{ route('queue') }}" @if(request()->routeIs('queue')) aria-current="page" @endif>My queue</a>
            @elseif ($role === 'doctor')
                <a href="{{ route('doctor') }}" @if(request()->routeIs('doctor', 'doctor.patient')) aria-current="location" @endif>Today's queue</a>
                <a href="{{ route('doctor.settings') }}" @if(request()->routeIs('doctor.settings')) aria-current="page" @endif>Settings</a>
            @else
                <a href="{{ route('desk') }}" @if(request()->routeIs('desk', 'desk.scanner')) aria-current="location" @endif>Front desk</a>
                @if ($role === 'admin')
                    <a href="{{ route('admin.analytics') }}" @if(request()->routeIs('admin.analytics')) aria-current="page" @endif>Analytics</a>
                    <a href="{{ route('admin') }}" @if(request()->routeIs('admin')) aria-current="page" @endif>Manage</a>
                @endif
            @endif
        </nav>
        <div class="portal-actions">
            @auth
                @if ($role === 'patient')
                    <a href="{{ route('profile') }}" title="Edit profile" aria-label="Edit profile" class="account-avatar" @if(request()->routeIs('profile')) aria-current="page" @endif>
                        @if (auth()->user()->avatarUrl())
                            <img src="{{ auth()->user()->avatarUrl() }}" alt="">
                        @else
                            {{ auth()->user()->initials() }}
                        @endif
                    </a>
                @endif
                <form method="post" action="{{ route('logout') }}">@csrf <button class="access-btn">Log out</button></form>
            @else
                <a class="access-btn" href="{{ route('landing', ['login' => 1]) }}">Log in</a>
            @endauth
        </div>
    </div>
    <div class="reading-progress" aria-hidden="true"></div>
</header>
<main class="portal-main">
    @if (session('ok')) <p role="status" class="card mb-4 bg-teal-tint">{{ session('ok') }}</p> @endif
    @if ($errors->any()) <div role="alert" class="card mb-4 text-crimson">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div> @endif
    @yield('content')
</main>
@include('pages.partials.contact-info', ['variant' => 'panel'])
@stack('scripts')
</body>
</html>
