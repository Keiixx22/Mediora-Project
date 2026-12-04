@extends('layouts.app')

@section('title', 'MEDIORA — Doctor Queue Console')
@section('body_attributes')class="min-h-[1024px] bg-editorial-cream text-light-on-surface font-body antialiased selection:bg-teal-tint selection:text-teal-ink" data-stitch-vh="min-h-[1024px]===min-h-screen"@endsection

@push('head')
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500&amp;family=Inter:wght@400;500;600&amp;family=JetBrains+Mono:wght@400;500&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/doctor.css') }}">
@endpush

@section('content')
  <div class="min-h-[1024px] flex flex-col lg:flex-row" data-stitch-vh="min-h-[1024px]===min-h-screen">

    <!-- Slim Architectural Left Rail -->
    <aside aria-label="Doctor Console Navigation" class="w-full lg:w-64 shrink-0 bg-editorial-cream border-b lg:border-b-0 lg:border-r border-hairline px-6 py-6 flex flex-col justify-between gap-8 lg:min-h-[1024px]" data-stitch-vh="lg:min-h-[1024px]===lg:min-h-screen">
      <div class="flex flex-col gap-8">
        <!-- Brand & Clinician Identity -->
        <div class="flex items-center justify-between lg:flex-col lg:items-start gap-1">
          <a href="{{ route('landing') }}" class="font-headline text-title-md tracking-tight text-light-on-surface">
            <span data-design-text-token="title-md">MEDIORA</span>
          </a>
          <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface-variant">DOCTOR CONSOLE</span>
        </div>

        <!-- Minimalist Icon + Text Links -->
        <nav class="flex flex-row lg:flex-col gap-2 overflow-x-auto">
          <a href="#todays-queue" aria-current="page" class="inline-flex items-center gap-3 px-3.5 py-2.5 rounded-lg bg-crisp-white border border-hairline text-light-on-surface font-label text-label-lg whitespace-nowrap">
            <span class="material-symbols-outlined text-title-md text-light-primary" aria-hidden="true">clinical_notes</span>
            <span data-design-text-token="label-lg">Today&#39;s Queue</span>
          </a>
          <a href="#todays-queue" class="inline-flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-light-on-surface-variant hover:text-light-on-surface hover:bg-warm-sand transition-colors duration-state-change font-label text-label-lg whitespace-nowrap">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">calendar_month</span>
            <span data-design-text-token="label-lg">My Schedule</span>
          </a>
          <a href="#todays-queue" class="inline-flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-light-on-surface-variant hover:text-light-on-surface hover:bg-warm-sand transition-colors duration-state-change font-label text-label-lg whitespace-nowrap">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">tune</span>
            <span data-design-text-token="label-lg">Shift Settings</span>
          </a>
        </nav>
      </div>

      <!-- Bottom Availability Pill Toggle -->
      <div class="pt-4 border-t border-hairline flex items-center justify-between lg:flex-col lg:items-stretch gap-3">
        <div class="flex items-center gap-3">
          <img src="https://lh3.googleusercontent.com/aida/ALJJyrCPFBwkMu4sTvRHB9PYgxbKHuSYM_lsqVLXDh7fuvrYMZjgrd91nVRNcbIpmgl98lP46LUCiKxOmAjINRn5cLS8hsHZMNx43HHK5WkdrGmcK_D_LliMky5aXh54On9iy_DtDHnEhEvCtRl9UQX1MIqbVJpb_HkhxbVB2xigAg_XpiS9ySJwHsPc_BX4ieR5Q-tJWgZfo_GehsvyFsOyokURqPSsY6j0CbkFCjQDI3i-r0mFqr_h" alt="Dr. Nadia Kusuma, Sp.JP" class="w-9 h-9 rounded-full object-cover border border-hairline shrink-0">
          <div class="flex flex-col">
            <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Dr. Nadia Kusuma</span>
            <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">Cardiology</span>
          </div>
        </div>

        <button type="button" id="duty-toggle-btn" aria-pressed="true" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-full bg-teal-tint text-teal-ink border border-light-outline-variant font-label text-label-sm transition-colors duration-state-change hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary">
          <span id="duty-dot" class="w-2 h-2 rounded-full bg-soft-mint animate-mint-pulse" aria-hidden="true"></span>
          <span id="duty-label" data-design-text-token="label-sm">On Duty</span>
        </button>
      </div>
    </aside>

    <!-- Main Workspace -->
    <main id="todays-queue" class="flex-1 px-6 md:px-10 py-8 md:py-10 flex flex-col gap-8 max-w-6xl">

      <!-- Top Editorial Strip -->
      <header class="flex flex-col md:flex-row md:items-end justify-between gap-6 pb-6 border-b border-hairline">
        <div class="flex flex-col gap-2">
          <h1 data-design-text-token="display-lg" class="font-display text-display-lg-mobile md:text-display-lg text-light-on-surface">
            Today&#39;s Queue
          </h1>
          <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">
            FRI 04 DEC • 09:00–16:00 WIB
          </span>
        </div>

        <!-- Minimalist Capacity Bar -->
        <div class="flex flex-col gap-2 w-full md:w-64">
          <div class="flex items-center justify-between">
            <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface-variant">CAPACITY</span>
            <span id="capacity-label" data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-primary tabular-nums">04 / 07 COMPLETED</span>
          </div>
          <div class="w-full h-2 rounded-full bg-warm-sand border border-hairline overflow-hidden">
            <div id="capacity-bar" class="h-full rounded-full bg-light-primary transition-all duration-surface-enter" style="width: 57%;"></div>
          </div>
        </div>
      </header>

      <!-- Split Main Workspace (65% / 35%) -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left (65% -> 8 cols): Active Consultation Spotlight (Obsidian Card #161212) -->
        <section aria-label="Active Consultation Spotlight" class="lg:col-span-8 rounded-xl bg-obsidian text-obsidian-text border border-dark-outline-variant p-6 md:p-8 flex flex-col justify-between gap-10">

          <!-- Top Tag + Elapsed Timer -->
          <div class="flex flex-wrap items-center justify-between gap-4 pb-5 border-b border-dark-outline-variant">
            <div class="inline-flex items-center gap-2.5">
              <span class="w-2.5 h-2.5 rounded-full bg-soft-mint animate-mint-pulse" aria-hidden="true"></span>
              <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-soft-mint tracking-wider">IN CONSULTATION • 01 / ACTIVE</span>
            </div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-dark-surface-variant border border-dark-outline-variant">
              <span class="material-symbols-outlined text-body-md text-soft-mint" aria-hidden="true">timer</span>
              <span id="session-timer" data-design-text-token="mono-sm" class="font-mono text-mono-sm text-obsidian-text tabular-nums">08:42</span>
            </div>
          </div>

          <!-- Oversized Queue Number + Patient Name -->
          <div class="flex flex-col gap-3 py-2">
            <span id="active-code" data-design-text-token="mono-xl" class="font-mono text-mono-xl-mobile md:text-mono-xl text-obsidian-text tabular-nums">
              A-004
            </span>
            <h2 id="active-patient" data-design-text-token="display-lg" class="font-display text-display-lg-mobile md:text-display-lg text-obsidian-text">
              Budi Santoso
            </h2>
            <p id="active-notes" data-design-text-token="body-md" class="font-body text-body-md text-dark-on-surface-variant">
              Follow-up ECG &amp; blood pressure review • Room 302
            </p>
          </div>

          <!-- Tactile Action Footer -->
          <div class="flex flex-col gap-3 pt-6 border-t border-dark-outline-variant">
            <button type="button" id="mark-done-btn" data-component-id="button-primary" data-component-type="button" data-component-variant="primary" class="w-full py-4 px-5 sm:px-6 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-teal-ink transition-colors duration-state-change flex items-center justify-center sm:justify-between gap-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-soft-mint">
              <span data-design-text-token="label-lg" class="whitespace-nowrap">Mark Done &amp; Call Next →</span>
              <span data-design-text-token="mono-sm" class="hidden sm:inline-block font-mono text-mono-sm px-2.5 py-0.5 rounded-sm bg-obsidian/35 text-obsidian-text">SPACE</span>
            </button>

            <button type="button" id="skip-btn" class="w-full py-2.5 px-4 rounded-full text-dark-on-surface-variant hover:text-obsidian-text hover:bg-dark-surface-variant transition-colors duration-state-change font-label text-label-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-dark-outline">
              <span data-design-text-token="label-lg">Mark No-Show / Skip</span>
            </button>
          </div>
        </section>

        <!-- Right (35% -> 4 cols): Up Next Queue List (Pure White Card #FFFFFF with 1px border) -->
        <section aria-label="Up Next Queue" class="lg:col-span-4 rounded-xl bg-crisp-white border border-hairline p-6 flex flex-col gap-5">
          <div class="flex items-center justify-between pb-4 border-b border-hairline">
            <h2 id="up-next-title" data-design-text-token="title-md" class="font-title text-title-md text-light-on-surface">
              Up Next (03 Remaining)
            </h2>
          </div>

          <ul id="up-next-list" class="divide-y divide-hairline">
            <!-- Row A-005 -->
            <li class="queue-row group py-4 first:pt-0 flex items-center justify-between gap-3" data-code="A-005" data-name="Siti Aminah" data-note="Routine cardiac screening • Room 302">
              <div class="flex flex-col gap-1">
                <div class="flex items-center gap-2">
                  <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface tabular-nums">A-005</span>
                  <span class="w-2 h-2 rounded-full bg-soft-mint" title="Checked-in" aria-hidden="true"></span>
                  <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-primary">Checked-in</span>
                </div>
                <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface">Siti Aminah</span>
              </div>
              <button type="button" class="call-row-btn opacity-75 group-hover:opacity-100 px-3.5 py-1.5 rounded-full border border-hairline bg-editorial-cream hover:bg-light-primary hover:text-light-on-primary hover:border-light-primary font-label text-label-sm text-light-on-surface transition-colors duration-state-change">
                <span data-design-text-token="label-sm">Call</span>
              </button>
            </li>

            <!-- Row A-006 -->
            <li class="queue-row group py-4 flex items-center justify-between gap-3" data-code="A-006" data-name="Hendra Kusuma" data-note="Post-op follow-up • Room 302">
              <div class="flex flex-col gap-1">
                <div class="flex items-center gap-2">
                  <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface tabular-nums">A-006</span>
                  <span class="w-2 h-2 rounded-full bg-soft-mint" title="Checked-in" aria-hidden="true"></span>
                  <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-primary">Checked-in</span>
                </div>
                <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface">Hendra Kusuma</span>
              </div>
              <button type="button" class="call-row-btn opacity-75 group-hover:opacity-100 px-3.5 py-1.5 rounded-full border border-hairline bg-editorial-cream hover:bg-light-primary hover:text-light-on-primary hover:border-light-primary font-label text-label-sm text-light-on-surface transition-colors duration-state-change">
                <span data-design-text-token="label-sm">Call</span>
              </button>
            </li>

            <!-- Row A-007 -->
            <li class="queue-row group py-4 last:pb-0 flex items-center justify-between gap-3" data-code="A-007" data-name="Rina Permata" data-note="Initial consultation • Room 302">
              <div class="flex flex-col gap-1">
                <div class="flex items-center gap-2">
                  <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface tabular-nums">A-007</span>
                  <span class="w-2 h-2 rounded-full bg-light-outline" title="Booked" aria-hidden="true"></span>
                  <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">Booked</span>
                </div>
                <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface">Rina Permata</span>
              </div>
              <button type="button" class="call-row-btn opacity-75 group-hover:opacity-100 px-3.5 py-1.5 rounded-full border border-hairline bg-editorial-cream hover:bg-light-primary hover:text-light-on-primary hover:border-light-primary font-label text-label-sm text-light-on-surface transition-colors duration-state-change">
                <span data-design-text-token="label-sm">Call</span>
              </button>
            </li>
          </ul>

          <div id="queue-empty-msg" class="hidden py-8 text-center">
            <p data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant">All scheduled patients have been seen.</p>
          </div>
        </section>
      </div>
    </main>
  </div>

  
@endsection

@push('scripts')
    <script src="{{ asset('js/doctor.js') }}"></script>
@endpush
