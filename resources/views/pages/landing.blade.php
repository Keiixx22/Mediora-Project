@extends('layouts.app')

@section('title', 'Mediora Hospital — Book a Doctor & Track Your Queue')
@section('body_attributes')class="landing"@endsection

@push('head')
  <meta name="description" content="Choose a doctor at Mediora Hospital, book a visit and track your queue number and estimated wait.">
  <link rel="preload" as="font" type="font/woff2" href="{{ asset('fonts/manrope.woff2') }}" crossorigin>
  <link rel="preload" as="image" href="{{ asset('images/mediora-campus.webp') }}">
  <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
@endpush

@section('content')
  @php
    $patient = !auth()->check() || auth()->user()->role === 'patient';
    $queueUrl = route($patient ? 'queue' : 'queue-display');
    $queueLabel = $patient ? 'My queue' : 'Queue display';
  @endphp
  <svg class="icon-library" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="mark" viewBox="0 0 40 40">
      <path fill="#008d89" d="M13 13V6a6 6 0 0 1 6-6h8v13h7a6 6 0 0 1 6 6v8H27v7a6 6 0 0 1-6 6h-8V27H6a6 6 0 0 1-6-6v-8Z"/>
      <path fill="#29c5b4" d="M13 13V6a6 6 0 0 1 6-6h8v13L13 27Z"/>
      <path fill="#086b70" d="M13 27l14-14v14Z"/>
    </symbol>
    <symbol id="i-up-right" viewBox="0 0 24 24"><path d="M5 19 19 5M6 5h13v13"/></symbol>
    <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M3 12h17m-7-7 7 7-7 7"/></symbol>
    <symbol id="i-down" viewBox="0 0 24 24"><path d="M12 3v17m-7-7 7 7 7-7"/></symbol>
    <symbol id="i-close" viewBox="0 0 24 24"><path d="M5 5l14 14M5 19 19 5"/></symbol>
    <symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7.5 3v4m9-4v4M3 10h18m-13 5.5 2.5 2.5 5-5"/></symbol>
    <symbol id="i-ticket" viewBox="0 0 24 24"><path d="M4 5h16a1 1 0 0 1 1 1v3a3 3 0 0 0 0 6v3a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-3a3 3 0 0 0 0-6V6a1 1 0 0 1 1-1ZM15 5v2m0 4v2m0 4v2"/></symbol>
    <symbol id="i-find" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5"/></symbol>
    <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-8 16-8 16 0"/></symbol>
    <symbol id="i-pulse" viewBox="0 0 32 22"><path d="M1 12h7l4-10 6 18 4-11 2 3h7"/></symbol>
  </svg>
  @if (! $errors->register->any() && ! $errors->login->any() && ! request()->has('login'))
    <div id="mediora-preloader" hidden aria-hidden="true">
      <svg class="brand-mark"><use href="#mark"/></svg> Mediora
    </div>
    <script>
      try {
        if (!sessionStorage.getItem('mediora.splashSeen') && !location.hash && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
          sessionStorage.setItem('mediora.splashSeen', '1');
          const intro = document.getElementById('mediora-preloader');
          intro.hidden = false;
          setTimeout(() => intro.remove(), 900);
        }
      } catch {}
    </script>
  @endif

  <a class="skip-link" href="#directory">Skip to doctor booking</a>
  <header class="site-header">
    <div class="wrap topbar">
      <a href="#hero" class="brand"><svg class="brand-mark" aria-hidden="true"><use href="#mark"/></svg>Mediora</a>
      <nav id="site-links" aria-label="Main navigation">
        <a href="#hero" aria-current="location">Home</a>
        <a href="#directory">Find a doctor</a>
        <a href="{{ $queueUrl }}">{{ $queueLabel }}</a>
        <a href="#guide">How it works</a>
        @auth
          <a class="mobile-link" href="{{ url('/home') }}">Dashboard</a>
          @if ($patient)<a class="mobile-link" href="{{ route('profile') }}">Edit profile</a>@endif
        @endauth
      </nav>
      <div class="user-actions">
        @auth
          <a href="{{ url('/home') }}" class="dashboard-link">Dashboard</a>
          @if ($patient)
            <a href="{{ route('profile') }}" class="profile-link" aria-label="Edit profile">
              @if (auth()->user()->avatarUrl())
                <img src="{{ auth()->user()->avatarUrl() }}" alt="">
              @else
                <svg class="icon" aria-hidden="true"><use href="#i-user"/></svg>
              @endif
            </a>
          @endif
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="login-btn" type="submit">Log out</button>
          </form>
        @else
          <button type="button" id="open-login-btn" class="login-btn">Log in <svg class="icon" aria-hidden="true"><use href="#i-up-right"/></svg></button>
        @endauth
        <button id="menu-toggle" type="button" aria-controls="site-links" aria-expanded="false" aria-label="Menu">
          <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 8h18M3 16h18"/></svg>
        </button>
      </div>
    </div>
  </header>
  <div class="page-ruler" aria-hidden="true"><span></span></div>
  <main>
    <section id="hero" aria-label="Mediora Hospital tour">
      <div class="stage">
        <div class="scenery" aria-hidden="true">
          <div class="orbit"></div>
          <div class="campus-shadow"></div>
          <img class="campus" src="{{ asset('images/mediora-campus.webp') }}" fetchpriority="high" alt="">
        </div>
        <canvas id="hospital" aria-hidden="true" data-module="{{ asset('js/hospital.min.js') }}?v={{ filemtime(public_path('js/hospital.min.js')) }}"></canvas>
        <div class="wrap introduction">
          <div class="hero-copy">
            <p class="eyebrow"><svg class="icon" aria-hidden="true"><use href="#i-pulse"/></svg>Mediora Hospital</p>
            <h1>Your care,<br><em>on your time.</em></h1>
            <p class="intro-text">Book an appointment with your doctor and track your place in the queue in real time.</p>
            <div class="actions">
              <a href="#directory" class="action primary"><svg class="icon" aria-hidden="true"><use href="#i-calendar"/></svg>Book appointment</a>
              <a href="{{ $queueUrl }}" class="action secondary"><svg class="icon" aria-hidden="true"><use href="#i-ticket"/></svg>{{ $queueLabel }}</a>
            </div>
          </div>
        </div>
        <div id="reception">
          <div class="wrap">
            <div class="welcome">
              <p class="eyebrow">Reception</p>
              <h2>Already booked?</h2>
              <p>Check your number and estimated wait. Show your QR ticket at the desk when you arrive.</p>
              <div class="actions">
                <a href="{{ $queueUrl }}" class="action primary"><svg class="icon" aria-hidden="true"><use href="#i-ticket"/></svg>{{ $queueLabel }}</a>
                <a href="#directory" class="text-link">Find a doctor <svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>
              </div>
            </div>
          </div>
        </div>
        <div class="wrap tour-controls">
          <a class="scroll-cue" href="#reception"><span class="mouse"></span><span class="cue-text">Scroll to enter</span><svg class="icon" aria-hidden="true"><use href="#i-down"/></svg></a>
          <div class="chapters" role="group" aria-label="Hospital tour stops">
            <span id="stop-name">Hospital exterior</span>
            <button type="button" data-stop="0" aria-label="Hospital exterior" aria-pressed="true"></button>
            <button type="button" data-stop="0.43" aria-label="Main entrance" aria-pressed="false"></button>
            <button type="button" data-stop="0.95" aria-label="Reception" aria-pressed="false"></button>
          </div>
        </div>
      </div>
    </section>

    <section id="directory" class="content-section">
      <div class="wrap">
        <div class="directory-top">
          <div>
            <p class="eyebrow">Appointments</p>
            <h2>Find a doctor</h2>
          </div>
          <label class="search">
            <svg class="icon" aria-hidden="true"><use href="#i-find"/></svg>
            <input id="doctor-search-input" type="search" aria-label="Search doctors, specialties or days" placeholder="Search by name, specialty or day">
          </label>
        </div>
        <div class="departments" role="group" aria-label="Filter by department">
          <button type="button" class="dept-filter-btn" data-dept="" aria-pressed="true">All</button>
          @foreach ($departments as $dep)
            <button type="button" class="dept-filter-btn" data-dept="{{ $dep->name }}" aria-pressed="false">{{ $dep->name }}</button>
          @endforeach
        </div>
        <div id="doctor-grid">
          @foreach ($doctors as $d)
            <article class="doctor-card" data-doctor-name="{{ $d->fullName() }}" data-doctor-dept="{{ $d->department->name }}" data-doctor-days="{{ $d->dayNames() }}">
              <div class="doctor-intro">
                @if ($d->photo)
                  <img loading="lazy" decoding="async" src="{{ $d->photo }}" alt="">
                @else
                  <span aria-hidden="true">{{ $d->initials() }}</span>
                @endif
                <div>
                  <p>{{ $d->department->name }}</p>
                  <h3>{{ $d->fullName() }}</h3>
                  @if ($d->license_number)<small>{{ $d->license_number }}</small>@endif
                </div>
              </div>
              <p class="schedule"><svg class="icon" aria-hidden="true"><use href="#i-calendar"/></svg>
                <span>{{ $d->dayNames() }}<br>{{ $d->shift_start }} – {{ $d->shift_end }}</span>
              </p>
              <div class="card-actions">
                <a href="{{ route('doctors.show', $d) }}" class="text-link">View profile</a>
                @if ($patient)
                  <a href="{{ route('book', $d) }}" class="action primary">Book now <svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>
                @endif
              </div>
            </article>
          @endforeach
        </div>
        <div id="empty-directory-state" role="status" @if($doctors->isNotEmpty()) hidden @endif>
          @if ($doctors->isEmpty())
            No doctors are listed yet. Please contact reception for help.
          @else
            No doctors match this search. <button id="clear-search" type="button">Clear filters</button>
          @endif
        </div>
      </div>
    </section>
    <section id="guide" class="content-section">
      <div class="wrap">
        <p class="eyebrow">Your visit</p>
        <h2>How it works</h2>
        <ol class="steps">
          <li><h3>Choose your doctor</h3><p>Filter by department or day. Open a doctor’s profile to see their schedule and consultation fee.</p>
            <a href="#directory" class="text-link">Find a doctor <svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a></li>
          <li><h3>Book your visit</h3><p>Sign in, review the next available date and describe your symptoms. Your queue ticket will appear in My queue.</p>
            <a href="{{ $queueUrl }}" class="text-link">{{ $queueLabel }} <svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a></li>
          <li><h3>Check in at reception</h3><p>Show your ticket’s QR code at the desk. Follow your place on your phone or watch for your number on the waiting room display.</p>
            <a href="{{ route('queue-display') }}" class="text-link">Waiting room display <svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a></li>
        </ol>
      </div>
    </section>
  </main>
  <footer class="site-footer">
    <div class="wrap">
      <a class="brand" href="#hero"><svg class="brand-mark" aria-hidden="true"><use href="#mark"/></svg>Mediora</a>
      <div class="contact">@include('pages.partials.contact-info', ['variant' => 'landing'])</div>
      <a class="text-link" href="#hero">Back to top <svg class="icon" aria-hidden="true"><use href="#i-down"/></svg></a>
    </div>
  </footer>
  @include('pages.partials.landing-auth')
@endsection

@push('scripts')
  <script src="{{ asset('js/landing.js') }}?v={{ filemtime(public_path('js/landing.js')) }}"></script>
@endpush
