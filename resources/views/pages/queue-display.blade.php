<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mediora Hospital — Live queue</title>
    @include('layouts.theme')
    <link rel="stylesheet" href="{{ asset('css/queue-display.css') }}?v={{ filemtime(public_path('css/queue-display.css')) }}">
</head>
<body>
    @include('pages.partials.ambient')
    <header class="display-header">
        <div><a class="brand" href="{{ route('landing') }}">Mediora</a><p>Hospital waiting room</p></div>
        <div class="display-clock"><time id="display-time">{{ $snapshot['time'] }}</time><span id="display-date">{{ $snapshot['date'] }} &middot; WIB</span></div>
        <div class="controls">
            <button id="audio-toggle" type="button" aria-pressed="false">Enable voice</button>
            <button id="fullscreen-toggle" type="button">Full screen</button>
        </div>
    </header>
    <main>
        <div class="display-heading">
            <h1>Live queue</h1>
            <div class="live-status" id="connection-status" role="status">Live &middot; updates every 5s</div>
        </div>
        <div class="queue-grid" id="display-grid">
            @forelse ($snapshot['queues'] as $queue)
                <article class="queue-card">
                    <div class="department">{{ $queue['department'] }}</div>
                    <h2>{{ $queue['doctor'] }}</h2>
                    <p class="small-label">Now serving</p>
                    <p class="serving-number" style="--code-length: {{ strlen($queue['serving'] ?? '00000') }}">{{ $queue['serving'] ?? '—' }}</p>
                    <div class="upcoming"><span>Up next</span><div class="next-numbers">
                        @forelse($queue['upcoming'] as $number)<span>{{ $number }}</span>@empty<span>—</span>@endforelse
                    </div></div>
                    <p class="waiting">{{ $queue['waiting'] }} waiting</p>
                </article>
            @empty
                <p>No doctors are available on the display.</p>
            @endforelse
        </div>
    </main>
    <footer><span>Please have your queue ticket ready.</span><span>Live updates &middot; Western Indonesia Time</span></footer>
    <script id="display-snapshot" type="application/json">@json($snapshot)</script>
    <script id="display-script" src="{{ asset('js/queue-display.js') }}?v={{ filemtime(public_path('js/queue-display.js')) }}" data-url="{{ route('queue-display.data') }}" defer></script>
</body>
</html>
