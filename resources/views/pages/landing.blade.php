@extends('layouts.app')

@section('title', 'MEDIORA — Smart Hospital Queue & Doctor Booking')
@section('html_class', 'scroll-smooth')
@section('body_attributes')class="bg-editorial-cream text-light-on-surface font-body antialiased selection:bg-teal-tint selection:text-teal-ink"@endsection

@push('head')
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500&amp;family=Inter:wght@400;500;600;800&amp;family=JetBrains+Mono:wght@400;500&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
@endpush

@section('content')
  <!-- Floating Minimalist Glass Navbar -->
  <nav aria-label="Primary Navigation" class="fixed top-6 left-1/2 -translate-x-1/2 z-50 w-[92%] max-w-4xl">
    <div class="flex items-center justify-between px-5 py-2.5 rounded-full bg-crisp-white/75 backdrop-blur-md border border-light-outline-variant/80 shadow-sm">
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

  <main>
    <!-- SECTION 01: Full-Bleed Hero (01 / 04) -->
    <section id="hero" class="relative min-h-[1024px] flex flex-col justify-between overflow-hidden bg-obsidian px-6 md:px-12 py-10" data-stitch-vh="min-h-[1024px]===min-h-screen">
      <!-- Atmospheric Architectural Photo + Subtle Dark Scrim -->
      <div class="absolute inset-0 z-0">
        <img src="https://lh3.googleusercontent.com/aida/ALJJyrC2Cw3QvqKs7Dhv0QwwtyusX82BmNSUdTLBzHYwX_GRPDt1NwWWjwFdAKLhncqmQp5PSN-dNdUZPb0lmQUcTqMXp5TLMS1fKxOTC5DhAGyO8m5-Jz0NklZnAnp-W3AUSwrJh69Zyw1o6i1iKVXcQi2XVVczSsqIRWQD4CZcmlA-NsSax55ue8TaJP5pp7AhANHFpEh5S_4IDVvhr6sG7HwtjcBSB1oa4_dOX4SDfnbiKeYW8goLth7esS-nm365" alt="Calm, sunlit modern hospital atrium lobby" class="w-full h-full object-cover object-center">
        <div class="absolute inset-0 bg-obsidian/70"></div>
      </div>

      <!-- Top Corner Labels -->
      <header class="relative z-10 flex items-center justify-between pt-14 md:pt-2">
        <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-obsidian-text tracking-widest uppercase">MEDIORA</span>
        <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-obsidian-text tabular-nums">01 / 04</span>
      </header>

      <!-- Hero Centerpiece -->
      <div class="relative z-10 max-w-5xl mx-auto text-center my-auto flex flex-col items-center gap-8 py-12">
        <!-- Subtle Floating Live-Queue Preview Badge -->
        <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-full bg-obsidian/70 backdrop-blur-md border border-obsidian-text/25 text-obsidian-text">
          <span class="w-2 h-2 rounded-full bg-soft-mint animate-mint-pulse" aria-hidden="true"></span>
          <span data-design-text-token="mono-sm" class="font-mono text-mono-sm tabular-nums">Now Serving: <strong id="hero-now-serving" class="font-medium text-soft-mint">A-004</strong> • Live</span>
        </div>

        <h1 data-design-text-token="display-xl" class="font-display text-display-xl-mobile md:text-display-xl text-obsidian-text text-balance">
          Care that respects your time.
        </h1>

        <p data-design-text-token="body-lg" class="font-body text-body-lg text-obsidian-text max-w-xl text-pretty">
          Reserve your specialist online, receive a digital queue number, and arrive right when your consultation begins.
        </p>

        <!-- Sleek Floating Glass Pill CTA -->
        <a href="#directory" class="inline-flex items-center gap-3 px-7 py-3.5 rounded-full bg-obsidian/65 backdrop-blur-md border border-obsidian-text/35 text-obsidian-text font-label text-label-lg hover:bg-obsidian/80 transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-soft-mint">
          <span data-design-text-token="label-lg">Book a Doctor</span>
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span>
        </a>
      </div>

      <!-- Subtle Bottom Scroll Cue -->
      <div class="relative z-10 flex items-center justify-between text-obsidian-text">
        <span data-design-text-token="label-sm" class="font-label text-label-sm">Smart Hospital Queue</span>
        <a href="#problem" class="inline-flex items-center gap-1.5 font-mono text-mono-sm hover:text-soft-mint transition-colors duration-state-change">
          <span data-design-text-token="mono-sm">Scroll</span>
          <span class="material-symbols-outlined text-body-md" aria-hidden="true">south</span>
        </a>
      </div>
    </section>

    <!-- SECTION 02: Editorial Statement on Warm Canvas (02 / 04) -->
    <section id="problem" class="min-h-[1024px] bg-warm-sand text-light-on-surface flex flex-col justify-between px-6 md:px-12 py-12" data-stitch-vh="min-h-[1024px]===min-h-screen">
      <header class="flex items-center justify-between pt-8">
        <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface-variant">The Problem</span>
        <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">02 / 04</span>
      </header>

      <div class="w-full md:w-4/5 mx-auto text-center my-auto py-16 flex flex-col items-center gap-10">
        <h2 data-design-text-token="display-lg" class="font-display text-display-lg-mobile md:text-display-lg text-medical-teal text-balance">
          Skip the waiting room. Book your doctor online, get a digital queue number, and wait anywhere with confidence.
        </h2>
        <p data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant max-w-xl mx-auto text-pretty">
          Real-time queue tracking with automatic WhatsApp and email alerts when 5 patients remain ahead.
        </p>
      </div>

      <div class="flex items-center justify-between text-light-on-surface-variant">
        <span data-design-text-token="label-sm" class="font-label text-label-sm">Zero Lobby Crowding</span>
        <a href="#live-queue" class="font-mono text-mono-sm hover:text-medical-teal transition-colors duration-state-change">
          <span data-design-text-token="mono-sm">Next: Live Queue ↓</span>
        </a>
      </div>
    </section>

    <!-- SECTION 03: Dark Editorial Contrast (03 / 04) -->
    <section id="live-queue" class="min-h-[1024px] bg-obsidian text-obsidian-text flex flex-col justify-between px-6 md:px-12 py-12" data-stitch-vh="min-h-[1024px]===min-h-screen">
      <header class="flex items-center justify-between pt-8">
        <span data-design-text-token="label-lg" class="font-label text-label-lg text-dark-on-surface-variant">Live Queue</span>
        <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-dark-on-surface-variant tabular-nums">03 / 04</span>
      </header>

      <div class="w-full md:w-4/5 mx-auto text-center my-auto py-12 flex flex-col items-center gap-12">
        <h2 data-design-text-token="display-lg" class="font-display text-display-lg-mobile md:text-display-lg text-obsidian-text text-balance">
          Know exactly when your turn arrives. No crowding, no guessing, just seamless care.
        </h2>

        <!-- Interactive Dark-Mode Glassmorphic Live Queue Preview Widget -->
        <div class="w-full max-w-xl rounded-xl bg-crisp-white/10 backdrop-blur-md border border-crisp-white/15 p-6 md:p-8 text-left flex flex-col gap-6">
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

      <div class="flex items-center justify-between text-dark-on-surface-variant">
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
        <header class="flex items-center justify-between">
          <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface-variant">Specialist Directory</span>
          <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">04 / 04</span>
        </header>

        <!-- Directory Title, Search Bar & Filter Pills -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
          <div class="flex flex-col gap-2 max-w-xl">
            <h2 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile md:text-headline-lg text-light-on-surface text-balance">
              Book your specialist in seconds.
            </h2>
            <p data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant text-pretty">
              Select a department or search by doctor name to view live slot availability and reserve your queue ticket.
            </p>
          </div>

          <!-- COMPONENT: searchbar-standard -->
          <form data-component-id="searchbar-standard" data-component-type="searchbar" data-component-variant="standard" role="search" onsubmit="event.preventDefault();" class="relative flex items-center w-full lg:w-96 bg-crisp-white border border-light-outline-variant rounded-full px-4 py-2 focus-within:border-light-primary focus-within:ring-2 focus-within:ring-light-primary/20 transition-colors duration-state-change">
            <input id="doctor-search-input" type="search" aria-label="Search doctors or specialties" placeholder="Search doctor, specialty, or day..." class="w-full bg-transparent border-none focus:ring-0 text-body-md text-light-on-surface placeholder:text-light-outline pr-10">
            <button type="submit" aria-label="Submit search" class="inline-flex items-center justify-center w-8 h-8 rounded-full text-light-on-surface-variant hover:text-light-primary">
              <span class="material-symbols-outlined text-title-md" aria-hidden="true">search</span>
            </button>
          </form>
        </div>

        <!-- Department Filter Pills -->
        <div class="flex flex-wrap items-center gap-2.5" role="group" aria-label="Filter by department">
          <button type="button" data-dept="All" data-component-id="chip-filter-active" data-component-type="chip" data-component-variant="filter" aria-pressed="true" class="dept-filter-btn px-4 py-2 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg transition-colors duration-state-change">
            <span data-design-text-token="label-lg">All</span>
          </button>
          <button type="button" data-dept="Cardiology" data-component-id="chip-action" data-component-type="chip" data-component-variant="action" aria-pressed="false" class="dept-filter-btn px-4 py-2 rounded-full bg-crisp-white border border-light-outline-variant text-light-on-surface-variant font-label text-label-lg hover:border-light-primary hover:text-light-primary transition-colors duration-state-change">
            <span data-design-text-token="label-lg">Cardiology</span>
          </button>
          <button type="button" data-dept="Pediatrics" data-component-id="chip-action" data-component-type="chip" data-component-variant="action" aria-pressed="false" class="dept-filter-btn px-4 py-2 rounded-full bg-crisp-white border border-light-outline-variant text-light-on-surface-variant font-label text-label-lg hover:border-light-primary hover:text-light-primary transition-colors duration-state-change">
            <span data-design-text-token="label-lg">Pediatrics</span>
          </button>
          <button type="button" data-dept="Dermatology" data-component-id="chip-action" data-component-type="chip" data-component-variant="action" aria-pressed="false" class="dept-filter-btn px-4 py-2 rounded-full bg-crisp-white border border-light-outline-variant text-light-on-surface-variant font-label text-label-lg hover:border-light-primary hover:text-light-primary transition-colors duration-state-change">
            <span data-design-text-token="label-lg">Dermatology</span>
          </button>
          <button type="button" data-dept="General" data-component-id="chip-action" data-component-type="chip" data-component-variant="action" aria-pressed="false" class="dept-filter-btn px-4 py-2 rounded-full bg-crisp-white border border-light-outline-variant text-light-on-surface-variant font-label text-label-lg hover:border-light-primary hover:text-light-primary transition-colors duration-state-change">
            <span data-design-text-token="label-lg">General</span>
          </button>
        </div>

        <!-- 3-Column Bento Grid of Doctor Cards -->
        <div id="doctor-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-stretch">
          <!-- Doctor 1 -->
          <article data-component-id="card-action" data-component-type="card" data-component-variant="action" data-doctor-name="Dr. Nadia Kusuma, Sp.JP" data-doctor-dept="Cardiology" data-doctor-days="Mon / Wed / Fri" data-doctor-fee="Rp 250.000" class="doctor-card h-full p-6 rounded-xl bg-crisp-white border border-light-outline-variant shadow-sm flex flex-col justify-between gap-5 transition-shadow duration-state-change hover:shadow-md">
            <div class="flex flex-col gap-4">
              <header class="flex items-center gap-4">
                <img src="https://lh3.googleusercontent.com/aida/ALJJyrCPFBwkMu4sTvRHB9PYgxbKHuSYM_lsqVLXDh7fuvrYMZjgrd91nVRNcbIpmgl98lP46LUCiKxOmAjINRn5cLS8hsHZMNx43HHK5WkdrGmcK_D_LliMky5aXh54On9iy_DtDHnEhEvCtRl9UQX1MIqbVJpb_HkhxbVB2xigAg_XpiS9ySJwHsPc_BX4ieR5Q-tJWgZfo_GehsvyFsOyokURqPSsY6j0CbkFCjQDI3i-r0mFqr_h" alt="Dr. Nadia Kusuma, Sp.JP" class="w-16 h-16 rounded-full object-cover shrink-0 border border-light-outline-variant">
                <div class="flex flex-col gap-1">
                  <span data-design-text-token="label-sm" class="inline-block w-fit px-2.5 py-0.5 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm">Cardiology</span>
                  <h3 data-design-text-token="title-md" class="font-title text-title-md text-light-on-surface">Dr. Nadia Kusuma, Sp.JP</h3>
                </div>
              </header>
              <div class="flex items-center gap-2 text-light-on-surface-variant">
                <span class="material-symbols-outlined text-body-md" aria-hidden="true">calendar_today</span>
                <span data-design-text-token="body-md" class="font-body text-body-md">Mon / Wed / Fri • 09:00–14:00</span>
              </div>
            </div>

            <div class="flex flex-col gap-4">
              <div class="flex items-center justify-between pt-3 border-t border-light-outline-variant">
                <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface tabular-nums">Rp 250.000</span>
                <span data-design-text-token="label-sm" class="px-3 py-1 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm">Tomorrow • 2 slots left</span>
              </div>
              <footer>
                <button type="button" data-component-id="button-primary" data-component-type="button" data-component-variant="primary" class="book-doctor-btn w-full py-2.5 px-4 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-teal-ink transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary">
                  <span data-design-text-token="label-lg">Book Now</span>
                </button>
              </footer>
            </div>
          </article>

          <!-- Doctor 2 -->
          <article data-component-id="card-action" data-component-type="card" data-component-variant="action" data-doctor-name="Dr. Hendrik Wijaya, Sp.A" data-doctor-dept="Pediatrics" data-doctor-days="Tue / Thu / Sat" data-doctor-fee="Rp 185.000" class="doctor-card h-full p-6 rounded-xl bg-crisp-white border border-light-outline-variant shadow-sm flex flex-col justify-between gap-5 transition-shadow duration-state-change hover:shadow-md">
            <div class="flex flex-col gap-4">
              <header class="flex items-center gap-4">
                <img src="https://lh3.googleusercontent.com/aida/ALJJyrBYZq4tJC-XQ2SALZKkxSknyB23Fi1ohmpIVOluRYG671zfgpGE4SQsS0wK_vp-0vt2PmgI_nxgLYBEH-kry0pwcNxBDI8eJ4mNgr20jRXGKvOOLm0JFGCE9o3UJEaAuUOyGyBsx_jQPds3HJzs02mZvkAB-qkJ-XYAlNDbAWM3X1cIxmYEtbN7gr2f0eBU-neX2bsVz9lf5LoefR1JKEjBaJVhT8WzuLYjyed98Qj5s7NH2_DvQFjA" alt="Dr. Hendrik Wijaya, Sp.A" class="w-16 h-16 rounded-full object-cover shrink-0 border border-light-outline-variant">
                <div class="flex flex-col gap-1">
                  <span data-design-text-token="label-sm" class="inline-block w-fit px-2.5 py-0.5 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm">Pediatrics</span>
                  <h3 data-design-text-token="title-md" class="font-title text-title-md text-light-on-surface">Dr. Hendrik Wijaya, Sp.A</h3>
                </div>
              </header>
              <div class="flex items-center gap-2 text-light-on-surface-variant">
                <span class="material-symbols-outlined text-body-md" aria-hidden="true">calendar_today</span>
                <span data-design-text-token="body-md" class="font-body text-body-md">Tue / Thu / Sat • 08:30–13:00</span>
              </div>
            </div>

            <div class="flex flex-col gap-4">
              <div class="flex items-center justify-between pt-3 border-t border-light-outline-variant">
                <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface tabular-nums">Rp 185.000</span>
                <span data-design-text-token="label-sm" class="px-3 py-1 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm">Today • 1 slot left</span>
              </div>
              <footer>
                <button type="button" data-component-id="button-primary" data-component-type="button" data-component-variant="primary" class="book-doctor-btn w-full py-2.5 px-4 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-teal-ink transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary">
                  <span data-design-text-token="label-lg">Book Now</span>
                </button>
              </footer>
            </div>
          </article>

          <!-- Doctor 3 -->
          <article data-component-id="card-action" data-component-type="card" data-component-variant="action" data-doctor-name="Dr. Clarissa Tan, Sp.KK" data-doctor-dept="Dermatology" data-doctor-days="Mon / Thu / Fri" data-doctor-fee="Rp 220.000" class="doctor-card h-full p-6 rounded-xl bg-crisp-white border border-light-outline-variant shadow-sm flex flex-col justify-between gap-5 transition-shadow duration-state-change hover:shadow-md">
            <div class="flex flex-col gap-4">
              <header class="flex items-center gap-4">
                <img src="https://lh3.googleusercontent.com/aida/ALJJyrCU1_k5mua5u9tZV4YX6lRkFowSPzTs6YtWrQJ2geLaBguVQ8JeJty5CbMufSkgw83P4wC9G-TzRAoRaCUMJOCJV3MNCQXNfvdtLj2h0ziB1jzEFNC6X8G_VXIR4V30gc3ap-5Lvf856B-1Jb7K0Cwbx0A4eovbBXLIju5Bo-IAoaF5qTar7pfNMa4ECU_BVKKDi5pc-qmaT9K0WiN0CwSZSpybztaAUIwzwafu8rZ46GBTeKSns55FYmE" alt="Dr. Clarissa Tan, Sp.KK" class="w-16 h-16 rounded-full object-cover shrink-0 border border-light-outline-variant">
                <div class="flex flex-col gap-1">
                  <span data-design-text-token="label-sm" class="inline-block w-fit px-2.5 py-0.5 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm">Dermatology</span>
                  <h3 data-design-text-token="title-md" class="font-title text-title-md text-light-on-surface">Dr. Clarissa Tan, Sp.KK</h3>
                </div>
              </header>
              <div class="flex items-center gap-2 text-light-on-surface-variant">
                <span class="material-symbols-outlined text-body-md" aria-hidden="true">calendar_today</span>
                <span data-design-text-token="body-md" class="font-body text-body-md">Mon / Thu / Fri • 10:00–16:00</span>
              </div>
            </div>

            <div class="flex flex-col gap-4">
              <div class="flex items-center justify-between pt-3 border-t border-light-outline-variant">
                <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface tabular-nums">Rp 220.000</span>
                <span data-design-text-token="label-sm" class="px-3 py-1 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm">Tomorrow • 4 slots left</span>
              </div>
              <footer>
                <button type="button" data-component-id="button-primary" data-component-type="button" data-component-variant="primary" class="book-doctor-btn w-full py-2.5 px-4 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-teal-ink transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary">
                  <span data-design-text-token="label-lg">Book Now</span>
                </button>
              </footer>
            </div>
          </article>

          <!-- Doctor 4 -->
          <article data-component-id="card-action" data-component-type="card" data-component-variant="action" data-doctor-name="Dr. Arya Pratama" data-doctor-dept="General" data-doctor-days="Mon – Fri" data-doctor-fee="Rp 150.000" class="doctor-card h-full p-6 rounded-xl bg-crisp-white border border-light-outline-variant shadow-sm flex flex-col justify-between gap-5 transition-shadow duration-state-change hover:shadow-md">
            <div class="flex flex-col gap-4">
              <header class="flex items-center gap-4">
                <img src="https://lh3.googleusercontent.com/aida/ALJJyrArGCs4SnIog7u9ri2IRPO68AMTwO_qRA8Du6rvKjenfCCAfPqG0nCHucXOG69jiZkcOcUi_LbqdFNdlQrenBRbXBUFg92L0PGLuZiKPC35_o4llgrNw25iVAVZvHVIRmfSTYpsd0lXkhXsTjdwamAZklqPTD5Lrwm4A19_UBn09K1WCC3U1LNBPp8a8NWYMWBFmWPzk153YXbO7NVZLnILcodpeU9jV9V5FVnq9jn3ClvDS3M-" alt="Dr. Arya Pratama" class="w-16 h-16 rounded-full object-cover shrink-0 border border-light-outline-variant">
                <div class="flex flex-col gap-1">
                  <span data-design-text-token="label-sm" class="inline-block w-fit px-2.5 py-0.5 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm">General</span>
                  <h3 data-design-text-token="title-md" class="font-title text-title-md text-light-on-surface">Dr. Arya Pratama</h3>
                </div>
              </header>
              <div class="flex items-center gap-2 text-light-on-surface-variant">
                <span class="material-symbols-outlined text-body-md" aria-hidden="true">calendar_today</span>
                <span data-design-text-token="body-md" class="font-body text-body-md">Mon – Fri • 08:00–17:00</span>
              </div>
            </div>

            <div class="flex flex-col gap-4">
              <div class="flex items-center justify-between pt-3 border-t border-light-outline-variant">
                <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface tabular-nums">Rp 150.000</span>
                <span data-design-text-token="label-sm" class="px-3 py-1 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm">Today • 5 slots left</span>
              </div>
              <footer>
                <button type="button" data-component-id="button-primary" data-component-type="button" data-component-variant="primary" class="book-doctor-btn w-full py-2.5 px-4 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-teal-ink transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary">
                  <span data-design-text-token="label-lg">Book Now</span>
                </button>
              </footer>
            </div>
          </article>

          <!-- Doctor 5 -->
          <article data-component-id="card-action" data-component-type="card" data-component-variant="action" data-doctor-name="Dr. Siti Rahmawati, Sp.JP" data-doctor-dept="Cardiology" data-doctor-days="Tue / Thu" data-doctor-fee="Rp 265.000" class="doctor-card h-full p-6 rounded-xl bg-crisp-white border border-light-outline-variant shadow-sm flex flex-col justify-between gap-5 transition-shadow duration-state-change hover:shadow-md">
            <div class="flex flex-col gap-4">
              <header class="flex items-center gap-4">
                <img src="https://lh3.googleusercontent.com/aida/ALJJyrBfJBJ8XngwL0RlQ8Z0aHdCSejkGAYAxG1yVbktGr77DGAMrQTeJnbZxHVylYXBA4ODibg9Mh0rIITabhXafwGpYrP8uhLgt6hCx5SUjKJX6VzuBOFNUQPPu-xE5jP9Pdpu7L7DIgY5TcPvJG3Sln0GE1a34VarVuecb_sMzwE03WwORHScHPd8GDGRDrVclGIN85IJu3d3foPRdeXmnGxtWf3yCKcMdIdB4WgUqZZzmN92iUQ" alt="Dr. Siti Rahmawati, Sp.JP" class="w-16 h-16 rounded-full object-cover shrink-0 border border-light-outline-variant">
                <div class="flex flex-col gap-1">
                  <span data-design-text-token="label-sm" class="inline-block w-fit px-2.5 py-0.5 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm">Cardiology</span>
                  <h3 data-design-text-token="title-md" class="font-title text-title-md text-light-on-surface">Dr. Siti Rahmawati, Sp.JP</h3>
                </div>
              </header>
              <div class="flex items-center gap-2 text-light-on-surface-variant">
                <span class="material-symbols-outlined text-body-md" aria-hidden="true">calendar_today</span>
                <span data-design-text-token="body-md" class="font-body text-body-md">Tue / Thu • 13:00–18:00</span>
              </div>
            </div>

            <div class="flex flex-col gap-4">
              <div class="flex items-center justify-between pt-3 border-t border-light-outline-variant">
                <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface tabular-nums">Rp 265.000</span>
                <span data-design-text-token="label-sm" class="px-3 py-1 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm">Thu • 3 slots left</span>
              </div>
              <footer>
                <button type="button" data-component-id="button-primary" data-component-type="button" data-component-variant="primary" class="book-doctor-btn w-full py-2.5 px-4 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-teal-ink transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary">
                  <span data-design-text-token="label-lg">Book Now</span>
                </button>
              </footer>
            </div>
          </article>

          <!-- Doctor 6 -->
          <article data-component-id="card-action" data-component-type="card" data-component-variant="action" data-doctor-name="Dr. Reza Gunawan, Sp.A" data-doctor-dept="Pediatrics" data-doctor-days="Mon / Wed / Sat" data-doctor-fee="Rp 190.000" class="doctor-card h-full p-6 rounded-xl bg-crisp-white border border-light-outline-variant shadow-sm flex flex-col justify-between gap-5 transition-shadow duration-state-change hover:shadow-md">
            <div class="flex flex-col gap-4">
              <header class="flex items-center gap-4">
                <img src="https://lh3.googleusercontent.com/aida/ALJJyrDb7zcX3PAxaJSvLBtUhSiaXpae49u_12O0INUmhvM07A_OdPzujG3V6Jk8MFkLHwFSmH0X3VCcAc2vKGG4Dp6Jx5DtMgdmeyT1J9r8SNNjVq6i6wlP21uWTHes76MSJKV87zAkGAKDOV215OAp9xlnkyLlcVwtnqB0MyGmazIAMxLuZcV1jQemMNHrA8m2MKL1jMBjsz9M74ssqxe5uDFIs5JknJ_RAjestvpyjNF7tqEP-I0r" alt="Dr. Reza Gunawan, Sp.A" class="w-16 h-16 rounded-full object-cover shrink-0 border border-light-outline-variant">
                <div class="flex flex-col gap-1">
                  <span data-design-text-token="label-sm" class="inline-block w-fit px-2.5 py-0.5 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm">Pediatrics</span>
                  <h3 data-design-text-token="title-md" class="font-title text-title-md text-light-on-surface">Dr. Reza Gunawan, Sp.A</h3>
                </div>
              </header>
              <div class="flex items-center gap-2 text-light-on-surface-variant">
                <span class="material-symbols-outlined text-body-md" aria-hidden="true">calendar_today</span>
                <span data-design-text-token="body-md" class="font-body text-body-md">Mon / Wed / Sat • 09:00–14:30</span>
              </div>
            </div>

            <div class="flex flex-col gap-4">
              <div class="flex items-center justify-between pt-3 border-t border-light-outline-variant">
                <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface tabular-nums">Rp 190.000</span>
                <span data-design-text-token="label-sm" class="px-3 py-1 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm">Tomorrow • 2 slots left</span>
              </div>
              <footer>
                <button type="button" data-component-id="button-primary" data-component-type="button" data-component-variant="primary" class="book-doctor-btn w-full py-2.5 px-4 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-teal-ink transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary">
                  <span data-design-text-token="label-lg">Book Now</span>
                </button>
              </footer>
            </div>
          </article>
        </div>

        <!-- Empty State for Search/Filter -->
        <div id="empty-directory-state" class="hidden py-12 text-center rounded-xl bg-crisp-white border border-light-outline-variant">
          <p data-design-text-token="body-lg" class="font-body text-body-lg text-light-on-surface-variant">No specialists match your filter. Try selecting &#34;All&#34; departments.</p>
        </div>
      </div>

      <!-- AsciiFooter (MEDIORA) -->
      <div class="af mt-16" id="mediora-ascii-footer">
        <footer class="af-foot">
          <div class="af-top">
            <div class="af-brand">
              <b>MEDIORA</b>
              <p>Smart hospital queue tracking and instant specialist booking. Wait anywhere with confidence.</p>
            </div>
            <div class="af-col">
              <h4>Product</h4>
              <a href="#directory">Find Doctors</a>
              <a href="#live-queue">Live Queue</a>
              <a href="#problem">WhatsApp Alerts</a>
              <a href="#hero">Overview</a>
            </div>
            <div class="af-col">
              <h4>Company</h4>
              <a href="#problem">About</a>
              <a href="#directory">Specialists</a>
              <a href="#live-queue">Hospitals</a>
            </div>
            <div class="af-col">
              <h4>Resources</h4>
              <a href="#live-queue">Queue Guide</a>
              <a href="#directory">Departments</a>
              <a href="#problem">Support</a>
            </div>
            <div class="af-col">
              <h4>Legal</h4>
              <a href="#hero">Privacy</a>
              <a href="#hero">Terms</a>
            </div>
          </div>
          <div class="af-bot">
            <div>© 2026 MEDIORA Healthcare</div>
            <div class="af-r">
              <a href="#hero">X</a>
              <a href="#hero">GitHub</a>
              <a href="#hero">LinkedIn</a>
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

  <!-- Instant Booking Modal -->
  <div id="booking-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-obsidian/60 backdrop-blur-sm p-4" role="dialog" aria-modal="true" aria-labelledby="booking-modal-title">
    <div class="w-full max-w-md rounded-xl bg-crisp-white border border-light-outline-variant p-6 md:p-8 shadow-xl flex flex-col gap-6">
      <div class="flex items-start justify-between gap-4">
        <div>
          <span data-design-text-token="label-sm" class="font-label text-label-sm text-medical-teal uppercase tracking-wider">Instant Queue Reservation</span>
          <h3 id="booking-modal-title" data-design-text-token="headline-md" class="font-body text-headline-md text-light-on-surface mt-1">Dr. Nadia Kusuma, Sp.JP</h3>
          <p id="booking-modal-meta" data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant">Cardiology • Rp 250.000</p>
        </div>
        <button type="button" id="close-booking-modal" data-component-id="button-icon" data-component-type="button" data-component-variant="icon" aria-label="Close booking dialog" class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-snow-white border border-light-outline-variant text-light-on-surface hover:bg-teal-tint transition-colors duration-state-change">
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">close</span>
        </button>
      </div>

      <form id="booking-form" class="flex flex-col gap-4">
        <div class="flex flex-col gap-1.5">
          <label for="patient-name" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Patient Full Name</label>
          <input id="patient-name" type="text" required placeholder="e.g. Rina Permata" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="patient-whatsapp" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">WhatsApp Number (for 5-ahead alerts)</label>
          <input id="patient-whatsapp" type="tel" required placeholder="+62 812 3456 7890" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
        </div>
        <button type="submit" data-component-id="button-primary" data-component-type="button" data-component-variant="primary" class="w-full py-3 px-5 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-teal-ink transition-colors duration-state-change mt-2">
          <span data-design-text-token="label-lg">Confirm &amp; Get Queue Ticket</span>
        </button>
      </form>

      <div id="booking-confirmation" class="hidden flex-col items-center text-center gap-3 py-4 px-4 rounded-lg bg-teal-tint">
        <span class="material-symbols-outlined text-headline-lg text-light-primary" aria-hidden="true">verified</span>
        <p data-design-text-token="label-sm" class="font-label text-label-sm text-teal-ink uppercase">Ticket Reserved</p>
        <p id="confirmed-ticket-code" data-design-text-token="mono-lg" class="font-mono text-mono-lg text-light-primary tabular-nums">A-008</p>
        <p data-design-text-token="body-md" class="font-body text-body-md text-teal-ink">We will send a WhatsApp alert when 5 patients remain ahead of you.</p>
      </div>
    </div>
  </div>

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
    <script src="{{ asset('js/landing.js') }}"></script>
@endpush
