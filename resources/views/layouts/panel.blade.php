<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MEDIORA: @yield('title')</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script src="{{ asset('js/tailwind-config.js') }}"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/liquid-glass.css') }}?v={{ filemtime(public_path('css/liquid-glass.css')) }}">
    <style type="text/tailwindcss">
        body { @apply min-h-screen bg-editorial-cream text-light-on-surface font-body antialiased; }
        h1 { @apply font-display text-headline-lg mb-6; }
        h2 { @apply font-headline text-headline-md mt-10 mb-4; }
        .card { @apply rounded-xl bg-crisp-white border border-light-outline-variant p-5 shadow-sm; }
        .btn { @apply inline-flex items-center justify-center px-4 py-2 rounded-full bg-light-primary text-light-on-primary text-label-lg hover:bg-teal-ink; }
        .btn-alt { @apply inline-flex items-center justify-center px-4 py-2 rounded-full border border-light-outline-variant bg-crisp-white text-label-lg hover:border-light-primary; }
        .field { @apply w-full rounded border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary; }
        label { @apply flex flex-col gap-1 text-label-sm; }
        table { @apply w-full text-left text-body-md; }
        th, td { @apply py-2 pr-4 border-b border-light-outline-variant align-top; }
    </style>
</head>
<body>
<header class="sticky top-0 z-40 px-4 pt-4 pb-2">
    <div class="liquid-glass liquid-glass--bar max-w-6xl mx-auto" data-lg-light="0.65" data-lg-frost="8">
        <nav class="liquid-glass__content flex flex-wrap items-center gap-4 px-5 py-3 text-label-lg">
            <a href="{{ route('landing') }}" class="font-headline text-title-md mr-auto">MEDIORA</a>
            @auth
                @if (auth()->user()->role === 'patient') <a href="{{ route('queue') }}">My Queue</a> <a href="{{ route('landing') }}#directory">Find Doctors</a> @endif
                @if (auth()->user()->role === 'doctor') <a href="{{ route('doctor') }}">Today's Queue</a> @endif
                @if (in_array(auth()->user()->role, ['admin', 'staff'])) <a href="{{ route('desk') }}">Front Desk</a> @endif
                @if (auth()->user()->role === 'admin') <a href="{{ route('admin') }}">Manage</a> @endif
                @if (auth()->user()->role === 'patient')
                    <a href="{{ route('profile') }}" title="Edit profile" aria-label="Edit profile"
                       class="inline-flex items-center justify-center w-9 h-9 rounded-full overflow-hidden border border-light-outline-variant bg-crisp-white text-light-on-surface hover:border-light-primary {{ request()->routeIs('profile') ? 'ring-2 ring-light-primary' : '' }}">
                        @if (auth()->user()->avatarUrl())
                            <img src="{{ auth()->user()->avatarUrl() }}" alt="" class="w-full h-full object-cover">
                        @else
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/></svg>
                        @endif
                    </a>
                @endif
                <form method="post" action="{{ route('logout') }}">@csrf <button class="btn-alt">Log out</button></form>
            @else
                <a href="{{ route('landing', ['login' => 1]) }}">Log in / Register</a>
            @endauth
        </nav>
    </div>
</header>
<main class="max-w-6xl mx-auto px-4 py-8">
    @if (session('ok')) <p role="status" class="card mb-4 bg-teal-tint">{{ session('ok') }}</p> @endif
    @if ($errors->any()) <div role="alert" class="card mb-4 text-crimson">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div> @endif
    @yield('content')
</main>
@stack('scripts')
<script src="{{ asset('js/liquid-glass.js') }}?v={{ filemtime(public_path('js/liquid-glass.js')) }}"></script>
</body>
</html>
