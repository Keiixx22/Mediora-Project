@extends('layouts.app')

@section('title', 'MEDIORA — Smart Hospital Queue & Doctor Booking')
@section('html_class', 'scroll-smooth')
@section('body_attributes')class="bg-editorial-cream text-light-on-surface font-body antialiased selection:bg-teal-tint selection:text-teal-ink"@endsection

@push('head')
    <link rel="preload" as="image" href="{{ asset('images/hospital-entrance.webp') }}" fetchpriority="high">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500&amp;family=Inter:wght@400;500;600;800&amp;family=JetBrains+Mono:wght@400;500&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/liquid-glass.css') }}?v={{ filemtime(public_path('css/liquid-glass.css')) }}">
@endpush

@section('content')
  @if (! $errors->register->any() && ! $errors->login->any() && ! request()->has('login'))
  <!-- Editorial Preloader -->
  <div id="mediora-preloader" aria-hidden="true" style="display:none" class="fixed inset-0 z-[100] bg-obsidian text-obsidian-text flex flex-col justify-between px-6 md:px-12 py-10">
    <div class="flex items-center justify-between">
      <span class="font-mono text-mono-sm tracking-widest uppercase text-dark-on-surface-variant">MEDIORA</span>
      <span class="font-mono text-mono-sm text-soft-mint">LOADING</span>
    </div>
    <div class="max-w-xl mx-auto w-full flex flex-col items-center gap-6 text-center">
      <div class="font-display text-display-lg-mobile md:text-display-lg tracking-tight text-obsidian-text">
        MEDIORA
      </div>
      <div class="w-full max-w-xs flex flex-col gap-2">
        <div class="w-full h-[2px] bg-dark-surface-variant overflow-hidden rounded-full">
          <div id="preloader-bar" class="h-full bg-soft-mint transition-all duration-150 ease-out" style="width: 0%;"></div>
        </div>
        <div class="flex items-center justify-between font-mono text-mono-sm text-dark-on-surface-variant">
          <span>Smart Hospital Queue</span>
          <span id="preloader-pct" class="tabular-nums text-soft-mint">0%</span>
        </div>
      </div>
    </div>
    <div class="flex items-center justify-between font-mono text-mono-sm text-dark-on-surface-variant">
      <span>Care that respects your time.</span>
      <span>2026</span>
    </div>
  </div>
  <script>
    // Self-contained so a stale/failed landing.js can never leave the page blocked.
    (function () {
      var el = document.getElementById('mediora-preloader');
      var bar = document.getElementById('preloader-bar');
      var pct = document.getElementById('preloader-pct');
      if (!el || !bar || !pct) return;
      // Start hidden so returning to this tab never flashes the overlay.
      try {
        if (sessionStorage.getItem('mediora.splashSeen')) {
          el.remove();
          return;
        }
        sessionStorage.setItem('mediora.splashSeen', '1');
      } catch {
        el.remove();
        return;
      }
      el.style.removeProperty('display');
      var progress = 0;
      var hidden = false;

      function hide() {
        if (hidden) return;
        hidden = true;
        el.classList.add('preloader-done');
        document.dispatchEvent(new CustomEvent('mediora:preloader-done'));
      }

      function dismiss() {
        bar.style.width = '100%';
        pct.textContent = '100%';
        setTimeout(hide, 300);
      }

      (function step() {
        progress = Math.min(100, progress + Math.floor(Math.random() * 5) + 3);
        bar.style.width = progress + '%';
        pct.textContent = progress + '%';
        if (progress < 100) {
          setTimeout(step, 75);
        } else {
          setTimeout(hide, 380);
        }
      })();

      // Failsafe: never keep the page behind the preloader for more than 4s.
      setTimeout(dismiss, 4000);
    })();
  </script>
  @endif

  <!-- Floating Minimalist Glass Navbar -->
  <nav aria-label="Primary Navigation" class="fixed top-6 left-1/2 -translate-x-1/2 z-50 w-[92%] max-w-4xl">
    <div class="liquid-glass" data-lg-tone="auto">
      <div class="liquid-glass__content flex items-center justify-between px-5 py-2.5">
      <a href="#hero" class="font-headline text-title-md tracking-tight text-light-on-surface">
        <span data-design-text-token="title-md">MEDIORA</span>
      </a>
      <div class="flex items-center gap-1.5 sm:gap-4">
        <a href="#directory" class="px-2 sm:px-3 py-1.5 rounded-full font-label text-label-sm text-light-on-surface-variant hover:text-light-primary transition-colors duration-state-change whitespace-nowrap">
          <span data-design-text-token="label-sm">Find Doctors</span>
        </a>
        <a href="{{ route('queue') }}" class="px-2 sm:px-3 py-1.5 rounded-full font-label text-label-sm text-light-on-surface-variant hover:text-light-primary transition-colors duration-state-change whitespace-nowrap">
          <span data-design-text-token="label-sm">My Queue</span>
        </a>
        @auth
        <a href="{{ url('/home') }}" class="hidden sm:inline px-2 font-label text-label-sm text-light-primary hover:underline whitespace-nowrap"><span data-design-text-token="label-sm">Dashboard</span></a>
        @if (auth()->user()->role === 'patient')
        <a href="{{ route('profile') }}" title="Edit profile" aria-label="Edit profile" class="inline-flex shrink-0 items-center justify-center w-9 h-9 rounded-full overflow-hidden border border-light-outline-variant bg-crisp-white text-light-on-surface-variant hover:text-light-primary hover:border-light-primary transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary">
          @if (auth()->user()->avatarUrl())
            <img src="{{ auth()->user()->avatarUrl() }}" alt="" class="w-full h-full object-cover">
          @else
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/></svg>
          @endif
        </a>
        @endif
        <span class="hidden sm:inline px-2 font-label text-label-sm text-light-on-surface-variant whitespace-nowrap max-w-[10rem] truncate" title="{{ auth()->user()->name }}">
          <span data-design-text-token="label-sm">{{ auth()->user()->name }}</span>
        </span>
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" data-component-id="button-nav" data-component-type="button" data-component-variant="primary" class="inline-flex items-center justify-center px-4 py-1.5 rounded-full bg-light-primary text-light-on-primary font-label text-label-sm hover:bg-teal-ink transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary whitespace-nowrap">
            <span data-design-text-token="label-sm">Logout</span>
          </button>
        </form>
        @else
        <button type="button" id="open-login-btn" data-component-id="button-nav" data-component-type="button" data-component-variant="primary" class="inline-flex items-center justify-center px-4 py-1.5 rounded-full bg-light-primary text-light-on-primary font-label text-label-sm hover:bg-teal-ink transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary whitespace-nowrap">
          <span data-design-text-token="label-sm">Login</span>
        </button>
        @endauth
      </div>
    </div>
  </nav>

  <nav class="page-ruler" aria-label="Page sections">
    <div class="ruler-scale" aria-hidden="true"></div>
    <span class="ruler-marker" aria-hidden="true">0%</span>
    <input type="range" min="0" max="100" value="0" step="0.1" aria-label="Page position">
    <div class="ruler-links">
      <a href="#hero">Mediora</a>
      <a href="#problem">Overview</a>
      <a href="#live-queue">Live queue</a>
      <a href="#directory">Doctors</a>
      <a href="#mediora-ascii-footer">Footer</a>
    </div>
  </nav>

  <main>
    <!-- SECTION 01: Full-Bleed Hero (01 / 04) -->
    <section id="hero" class="relative min-h-[1024px] flex flex-col justify-between overflow-hidden bg-obsidian px-6 md:px-12 py-10" data-stitch-vh="min-h-[1024px]===min-h-screen">
      <!-- Hospital entrance -->
      <div class="absolute inset-0 z-0">
        <img src="{{ asset('images/hospital-entrance.webp') }}" alt="" fetchpriority="high" data-parallax="0.28" data-parallax-scale="1.1" class="parallax-media w-full h-full object-cover will-change-transform">
        <div class="hero-shade absolute inset-0"></div>
      </div>

      <!-- Top Corner Labels -->
      <header data-reveal="fade" class="relative z-10 flex items-center justify-between pt-14 md:pt-2">
        <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-obsidian-text tracking-widest uppercase">MEDIORA</span>
        <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-obsidian-text tabular-nums">01 / 04</span>
      </header>

      <!-- Hero Centerpiece -->
      <div data-parallax="-0.1" class="relative z-10 max-w-5xl mx-auto text-center my-auto flex flex-col items-center gap-8 py-12 will-change-transform">
        <!-- Subtle Floating Live-Queue Preview Badge -->
        <div data-reveal="scale" class="inline-flex items-center gap-2.5 px-4 py-2 rounded-full bg-obsidian/70 backdrop-blur-md border border-obsidian-text/25 text-obsidian-text">
          <span class="w-2 h-2 rounded-full bg-soft-mint animate-mint-pulse" aria-hidden="true"></span>
          <span data-design-text-token="mono-sm" class="font-mono text-mono-sm tabular-nums">Now Serving: <strong id="hero-now-serving" class="font-medium text-soft-mint">A-004</strong> • Demo</span>
        </div>

        <h1 data-reveal data-design-text-token="display-xl" class="font-display text-display-xl-mobile md:text-display-xl text-obsidian-text text-balance">
          Care that respects your time.
        </h1>

        <p data-reveal data-design-text-token="body-lg" class="font-body text-body-lg text-obsidian-text max-w-xl text-pretty">
          Reserve your specialist online, receive a digital queue number, and arrive right when your consultation begins.
        </p>

        <!-- Sleek Floating Glass Pill CTA -->
        <a href="#directory" data-reveal class="inline-flex items-center gap-3 px-7 py-3.5 rounded-full bg-obsidian/65 backdrop-blur-md border border-obsidian-text/35 text-obsidian-text font-label text-label-lg hover:bg-obsidian/80 transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-soft-mint">
          <span data-design-text-token="label-lg">Book a Doctor</span>
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span>
        </a>
      </div>

      <!-- Subtle Bottom Scroll Cue -->
      <div data-reveal="fade" class="relative z-10 flex items-center justify-between text-obsidian-text">
        <span data-design-text-token="label-sm" class="font-label text-label-sm">Smart Hospital Queue</span>
        <a href="#problem" class="inline-flex items-center gap-1.5 font-mono text-mono-sm hover:text-soft-mint transition-colors duration-state-change">
          <span data-design-text-token="mono-sm">Scroll</span>
          <span class="material-symbols-outlined text-body-md" aria-hidden="true">south</span>
        </a>
      </div>
    </section>

    <!-- SECTION 02: Editorial Statement on Warm Canvas (02 / 04) -->
    <section id="problem" class="min-h-[1024px] bg-warm-sand text-light-on-surface flex flex-col justify-between px-6 md:px-12 py-12" data-stitch-vh="min-h-[1024px]===min-h-screen">
      <header data-reveal="fade" class="flex items-center justify-between pt-8">
        <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface-variant">The Problem</span>
        <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">02 / 04</span>
      </header>

      <div class="w-full md:w-4/5 mx-auto text-center my-auto py-16 flex flex-col items-center gap-10">
        <h2 data-reveal data-design-text-token="display-lg" class="font-display text-display-lg-mobile md:text-display-lg text-medical-teal text-balance">
          Skip the waiting room. Book your doctor online, get a digital queue number, and wait anywhere with confidence.
        </h2>
        <p data-reveal data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant max-w-xl mx-auto text-pretty">
          Real-time queue tracking with automatic WhatsApp and email alerts when 5 patients remain ahead.
        </p>
      </div>

      <div data-reveal="fade" class="flex items-center justify-between text-light-on-surface-variant">
        <span data-design-text-token="label-sm" class="font-label text-label-sm">Zero Lobby Crowding</span>
        <a href="#live-queue" class="font-mono text-mono-sm hover:text-medical-teal transition-colors duration-state-change">
          <span data-design-text-token="mono-sm">Next: Live Queue ↓</span>
        </a>
      </div>
    </section>

    <!-- SECTION 03: Dark Editorial Contrast (03 / 04) -->
    <section id="live-queue" class="min-h-[1024px] bg-obsidian text-obsidian-text flex flex-col justify-between px-6 md:px-12 py-12" data-stitch-vh="min-h-[1024px]===min-h-screen">
      <header data-reveal="fade" class="flex items-center justify-between pt-8">
        <span data-design-text-token="label-lg" class="font-label text-label-lg text-dark-on-surface-variant">Live Queue</span>
        <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-dark-on-surface-variant tabular-nums">03 / 04</span>
      </header>

      <div class="w-full md:w-4/5 mx-auto text-center my-auto py-12 flex flex-col items-center gap-12">
        <h2 data-reveal data-design-text-token="display-lg" class="font-display text-display-lg-mobile md:text-display-lg text-obsidian-text text-balance">
          Know exactly when your turn arrives. No crowding, no guessing, just seamless care.
        </h2>

        <!-- Interactive Dark-Mode Glassmorphic Live Queue Preview Widget -->
        <div data-reveal="scale" class="w-full max-w-xl rounded-xl bg-crisp-white/10 backdrop-blur-md border border-crisp-white/15 p-6 md:p-8 text-left flex flex-col gap-6">
          <div class="flex items-center justify-between gap-4">
            <div class="flex flex-col gap-1">
              <span data-design-text-token="label-sm" class="font-label text-label-sm text-dark-on-surface-variant uppercase tracking-wider">Your Digital Ticket</span>
              <span id="widget-ticket-number" data-design-text-token="mono-lg" class="font-mono text-mono-lg text-obsidian-text tabular-nums">A-007</span>
            </div>
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-dark-surface-variant border border-dark-outline-variant">
              <span class="w-2 h-2 rounded-full bg-soft-mint animate-mint-pulse" aria-hidden="true"></span>
              <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-soft-mint">LIVE</span>
            </div>
          </div>

          <div class="flex flex-col gap-3">
            <div class="flex items-center justify-between text-body-md">
              <span id="widget-queue-status" data-design-text-token="body-md" class="font-body text-body-md text-obsidian-text tabular-nums">3 patients ahead • ~35 mins</span>
              <span id="widget-progress-pct" data-design-text-token="mono-sm" class="font-mono text-mono-sm text-soft-mint tabular-nums">65%</span>
            </div>
            <div class="w-full h-2.5 rounded-full bg-dark-surface-variant overflow-hidden">
              <div id="widget-progress-bar" class="h-full rounded-full bg-soft-mint queue-glow transition-all duration-surface-enter" style="width: 65%;"></div>
            </div>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-4 pt-2 border-t border-crisp-white/10">
            <span data-design-text-token="body-md" class="font-body text-body-md text-dark-on-surface-variant">Dr. Nadia Kusuma • Cardiology</span>
            <button type="button" id="advance-queue-btn" class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-dark-primary text-dark-on-primary font-label text-label-sm hover:opacity-90 transition-opacity duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-soft-mint">
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">refresh</span>
              <span data-design-text-token="label-sm">Simulate Next Turn</span>
            </button>
          </div>
        </div>
      </div>

      <div data-reveal="fade" class="flex items-center justify-between text-dark-on-surface-variant">
        <span data-design-text-token="label-sm" class="font-label text-label-sm">Automated WhatsApp &amp; Email Alerts</span>
        <a href="#directory" class="font-mono text-mono-sm hover:text-soft-mint transition-colors duration-state-change">
          <span data-design-text-token="mono-sm">Find a Doctor ↓</span>
        </a>
      </div>
    </section>

    <!-- SECTION 04: Interactive Doctor Directory & Instant Booking (04 / 04) -->
    <section id="directory" class="min-h-[1024px] bg-snow-white text-light-on-surface flex flex-col justify-between px-6 md:px-12 py-12" data-stitch-vh="min-h-[1024px]===min-h-screen">
      <div class="max-w-7xl w-full mx-auto flex flex-col gap-10 pt-8">
        <!-- Section Corner Header -->
        <header data-reveal="fade" class="flex items-center justify-between">
          <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface-variant">Specialist Directory</span>
          <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">04 / 04</span>
        </header>

        <!-- Directory Title, Search Bar & Filter Pills -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
          <div data-reveal class="flex flex-col gap-2 max-w-xl">
            <h2 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile md:text-headline-lg text-light-on-surface text-balance">
              Book your specialist in seconds.
            </h2>
            <p data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant text-pretty">
              Select a department or search by doctor name to view live slot availability and reserve your queue ticket.
            </p>
          </div>

          <!-- COMPONENT: searchbar-standard -->
          <form data-reveal="right" data-component-id="searchbar-standard" data-component-type="searchbar" data-component-variant="standard" role="search" onsubmit="event.preventDefault();" class="relative flex items-center w-full lg:w-96 bg-crisp-white border border-light-outline-variant rounded-full px-4 py-2 focus-within:border-light-primary focus-within:ring-2 focus-within:ring-light-primary/20 transition-colors duration-state-change">
            <input id="doctor-search-input" type="search" aria-label="Search doctors or specialties" placeholder="Search doctor, specialty, or day..." class="w-full bg-transparent border-none focus:ring-0 text-body-md text-light-on-surface placeholder:text-light-outline pr-10">
            <button type="submit" aria-label="Submit search" class="inline-flex items-center justify-center w-8 h-8 rounded-full text-light-on-surface-variant hover:text-light-primary">
              <span class="material-symbols-outlined text-title-md" aria-hidden="true">search</span>
            </button>
          </form>
        </div>

        <!-- Department Filter Pills -->
        <div data-reveal="fade" class="flex flex-wrap items-center gap-2.5" role="group" aria-label="Filter by department">
          <button type="button" data-dept="All" data-component-id="chip-filter-active" data-component-type="chip" data-component-variant="filter" aria-pressed="true" class="dept-filter-btn px-4 py-2 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg transition-colors duration-state-change">
            <span data-design-text-token="label-lg">All</span>
          </button>
          @foreach ($departments as $dep)
          <button type="button" data-dept="{{ $dep->name }}" data-component-id="chip-action" data-component-type="chip" data-component-variant="action" aria-pressed="false" class="dept-filter-btn px-4 py-2 rounded-full bg-crisp-white border border-light-outline-variant text-light-on-surface-variant font-label text-label-lg hover:border-light-primary hover:text-light-primary transition-colors duration-state-change">
            <span data-design-text-token="label-lg">{{ $dep->name }}</span>
          </button>
          @endforeach
        </div>

        <!-- 3-Column Bento Grid of Doctor Cards -->
        <div id="doctor-grid" data-reveal-group class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-stretch">
          @foreach ($doctors as $d)
          <article data-reveal data-doctor-name="{{ $d->fullName() }}" data-doctor-dept="{{ $d->department->name }}" data-doctor-days="{{ $d->dayNames() }}" class="doctor-card h-full p-6 rounded-xl bg-crisp-white border border-light-outline-variant shadow-sm flex flex-col justify-between gap-5 hover:shadow-md transition-shadow duration-state-change">
            <div class="flex flex-col gap-4">
              <!-- Identitas Dokter: Foto, Nama Lengkap, Gelar & Nomor Izin Praktik -->
              <div class="flex items-start gap-4">
                @if ($d->photo)
                  <img loading="lazy" decoding="async" src="{{ $d->photo }}" alt="Foto {{ $d->fullName() }}" class="w-16 h-16 rounded-full object-cover border border-light-outline-variant shrink-0">
                @else
                  <div class="w-16 h-16 rounded-full bg-teal-tint text-teal-ink font-title text-title-md flex items-center justify-center border border-light-outline-variant shrink-0" aria-hidden="true">
                    {{ $d->initials() }}
                  </div>
                @endif
                <div class="flex flex-col gap-1 min-w-0">
                  <span class="w-fit px-2.5 py-0.5 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm">{{ $d->department->name }}</span>
                  <h3 class="font-title text-title-md text-light-on-surface leading-snug">{{ $d->fullName() }}</h3>
                  <p class="font-mono text-mono-sm text-light-on-surface-variant truncate" title="Nomor Izin Praktik">
                    SIP: {{ $d->license_number ?: 'Terverifikasi' }}
                  </p>
                </div>
              </div>

              <!-- Jadwal Praktik -->
              <div class="flex items-center gap-2 text-body-md text-light-on-surface-variant">
                <span class="material-symbols-outlined text-title-md text-light-primary shrink-0" aria-hidden="true">calendar_month</span>
                <span>{{ $d->dayNames() }}, {{ $d->shift_start }}–{{ $d->shift_end }}</span>
              </div>
            </div>

            <!-- Aksi -->
            <div class="pt-3 border-t border-light-outline-variant">
              <div class="grid grid-cols-2 gap-2.5">
                <a href="{{ route('doctors.show', $d) }}" class="text-center py-2.5 px-3 rounded-full bg-crisp-white border border-light-outline-variant text-light-on-surface font-label text-label-lg hover:border-light-primary hover:text-light-primary transition-colors duration-state-change">Detail Profil</a>
                <a href="{{ route('book', $d) }}" class="text-center py-2.5 px-3 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-teal-ink transition-colors duration-state-change">Book Now</a>
              </div>
            </div>
          </article>
          @endforeach
        </div>

        <!-- Empty State for Search/Filter -->
        <div id="empty-directory-state" class="hidden py-12 text-center rounded-xl bg-crisp-white border border-light-outline-variant">
          <p data-design-text-token="body-lg" class="font-body text-body-lg text-light-on-surface-variant">No specialists match your filter. Try selecting &#34;All&#34; departments.</p>
        </div>
      </div>

      <!-- AsciiFooter (MEDIORA) -->
      <div class="af mt-16" id="mediora-ascii-footer">
        <footer class="af-foot">
          <div class="af-top" data-reveal-group>
            <div class="af-brand" data-reveal>
              <b>MEDIORA</b>
              <p>Smart hospital queue tracking and instant specialist booking. Wait anywhere with confidence.</p>
            </div>
            <div class="af-col" data-reveal>
              <h4>Product</h4>
              <a href="#directory">Find Doctors</a>
              <a href="#live-queue">Live Queue</a>
              <a href="#problem">WhatsApp Alerts</a>
              <a href="#hero">Overview</a>
            </div>
            <div class="af-col" data-reveal>
              <h4>Company</h4>
              <a href="#problem">About</a>
              <a href="#directory">Specialists</a>
              <a href="#live-queue">Hospitals</a>
            </div>
            <div class="af-col" data-reveal>
              <h4>Resources</h4>
              <a href="#live-queue">Queue Guide</a>
              <a href="#directory">Departments</a>
              <a href="#problem">Support</a>
            </div>
            <div class="af-col" data-reveal>
              <h4>Legal</h4>
              <a href="#hero">Privacy</a>
              <a href="#hero">Terms</a>
            </div>
            <div class="af-col" data-reveal>
              <h4>Contact</h4>
              @include('pages.partials.contact-info', ['variant' => 'landing'])
            </div>
          </div>
          <div class="af-bot" data-reveal="fade">
            <div>© 2026 MEDIORA Healthcare</div>
            <div class="af-r">
              <a href="#hero" id="af-back-to-top">Back to top ↑</a>
              <button id="af-theme-toggle" type="button" class="af-tg" aria-pressed="false" aria-label="Switch to dark theme">
                <span class="af-knob">
                  <svg class="af-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"></path></svg>
                  <svg class="af-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"></path></svg>
                </span>
              </button>
            </div>
          </div>
          <div class="af-mark">
            <canvas id="af-canvas" aria-label="MEDIORA" role="img"></canvas>
            <div class="af-pb" aria-hidden="true"><div></div><div></div><div></div><div></div></div>
          </div>
        </footer>
      </div>
    </section>
  </main>

  @guest
  <!-- Login / Register Modal -->
  <div id="login-modal" data-open="{{ $errors->register->any() ? 'register' : ($errors->login->any() ? 'login' : '') }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-obsidian/60 backdrop-blur-sm p-4" role="dialog" aria-modal="true" aria-labelledby="login-modal-title">
    <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-xl bg-crisp-white border border-light-outline-variant p-6 md:p-8 shadow-xl flex flex-col gap-5">
      <div class="flex items-center justify-between">
        <h3 id="login-modal-title" data-design-text-token="headline-md" class="font-body text-headline-md text-light-on-surface">Patient Account</h3>
        <button type="button" id="close-login-modal" aria-label="Close login dialog" class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-snow-white border border-light-outline-variant text-light-on-surface hover:bg-teal-tint">
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">close</span>
        </button>
      </div>

      <!-- Tabs -->
      <div class="grid grid-cols-2 gap-1 p-1 rounded-full bg-snow-white border border-light-outline-variant">
        <button type="button" data-auth-tab="login" class="py-1.5 rounded-full font-label text-label-sm transition-colors">Sign In</button>
        <button type="button" data-auth-tab="register" class="py-1.5 rounded-full font-label text-label-sm transition-colors">Register</button>
      </div>

      <!-- Sign In -->
      <form data-auth-panel="login" method="POST" action="{{ route('login.submit') }}" class="flex flex-col gap-4">
        @csrf
        <div class="flex flex-col gap-1.5">
          <label for="login-email" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Email or Phone</label>
          <input id="login-email" name="identifier" type="text" required autocomplete="username" value="{{ old('identifier') }}" placeholder="patient@@mediora.id" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
          @error('identifier', 'login')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="login-password" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Password</label>
          <input id="login-password" name="password" type="password" required autocomplete="current-password" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
          @error('password', 'login')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <label class="inline-flex items-center gap-2 font-body text-body-sm text-light-on-surface-variant">
          <input type="checkbox" name="remember" value="1" class="rounded border-light-outline-variant text-light-primary focus:ring-light-primary"> Remember me
        </label>
        <button type="submit" class="w-full py-2.5 px-4 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-teal-ink transition-colors duration-state-change">
          <span data-design-text-token="label-lg">Sign In</span>
        </button>
      </form>

      <!-- Register -->
      <form data-auth-panel="register" method="POST" action="{{ route('register.submit') }}" class="hidden flex-col gap-4">
        <div id="register-alert" role="alert" class="{{ $errors->register->any() ? '' : 'hidden ' }}rounded-lg border border-red-200 bg-red-50 px-4 py-3 font-body text-body-sm text-red-700">{{ $errors->register->any() ? 'Please fix the highlighted fields.' : '' }}</div>
        @csrf
          <div class="flex flex-col gap-1.5">
            <label for="reg-name" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Full Name</label>
            <input id="reg-name" name="name" type="text" required value="{{ old('name') }}" autocomplete="name" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
            @error('name', 'register')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
          </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="flex flex-col gap-1.5">
            <label for="reg-birth" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Date of Birth</label>
            <input id="reg-birth" name="birth_date" type="date" required value="{{ old('birth_date') }}" autocomplete="bday" max="{{ now()->subDay()->toDateString() }}" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
            @error('birth_date', 'register')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
          </div>
          <div class="flex flex-col gap-1.5">
            <label for="reg-gender" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Gender</label>
            <select id="reg-gender" name="gender" required class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
              <option value="" disabled @selected(! old('gender'))>Select</option>
              <option value="male" @selected(old('gender') === 'male')>Male</option>
              <option value="female" @selected(old('gender') === 'female')>Female</option>
            </select>
            @error('gender', 'register')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
          </div>
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="reg-address" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Address</label>
          <textarea id="reg-address" name="address" rows="2" required autocomplete="street-address" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">{{ old('address') }}</textarea>
          @error('address', 'register')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="flex flex-col gap-1.5">
            <label for="reg-phone" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Phone Number</label>
            <input id="reg-phone" name="phone" type="tel" inputmode="tel" required value="{{ old('phone') }}" autocomplete="tel" placeholder="08123456789" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
            @error('phone', 'register')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
            <p id="reg-phone-error" class="hidden font-body text-body-sm text-red-600">Invalid phone number. Use an Indonesian number, e.g. 08123456789 or +628123456789.</p>
          </div>
          <div class="flex flex-col gap-1.5">
            <label for="reg-email" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Email</label>
            <input id="reg-email" name="email" type="email" required value="{{ old('email') }}" autocomplete="email" placeholder="patient@@mediora.id" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
            @error('email', 'register')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="flex flex-col gap-1.5">
            <label for="reg-password" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Password</label>
            <input id="reg-password" name="password" type="password" required autocomplete="new-password" minlength="8" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
            @error('password', 'register')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
            <p class="font-body text-body-sm text-light-on-surface-variant">Min. 8 characters, with letters and numbers.</p>
          </div>
          <div class="flex flex-col gap-1.5">
            <label for="reg-password2" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Confirm Password</label>
            <input id="reg-password2" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
          </div>
        </div>
        <button type="submit" class="w-full py-2.5 px-4 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-teal-ink transition-colors duration-state-change">
          <span data-design-text-token="label-lg">Create Account</span>
        </button>
      </form>
    </div>
  </div>
  @endguest
  
@endsection

@push('scripts')
    <script src="{{ asset('js/liquid-glass.js') }}?v={{ filemtime(public_path('js/liquid-glass.js')) }}"></script>
    <script src="{{ asset('js/vendor/gsap.min.js') }}"></script>
    <script src="{{ asset('js/vendor/ScrollTrigger.min.js') }}"></script>
    <script src="{{ asset('js/landing.js') }}?v={{ filemtime(public_path('js/landing.js')) }}"></script>
@endpush
