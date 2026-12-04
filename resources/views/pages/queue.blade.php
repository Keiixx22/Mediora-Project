@extends('layouts.app')

@section('title', 'MEDIORA — My Queue Live Tracker')
@section('html_class', 'scroll-smooth')
@section('body_attributes')class="min-h-[1024px] bg-editorial-cream text-light-on-surface font-body antialiased selection:bg-teal-tint selection:text-teal-ink" data-stitch-vh="min-h-[1024px]===min-h-screen"@endsection

@push('head')
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500&amp;family=Inter:wght@400;500;600&amp;family=JetBrains+Mono:wght@400;500&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/queue.css') }}">
@endpush

@section('content')
  <!-- Minimalist Top Navigation -->
  <header class="sticky top-0 z-40 bg-editorial-cream/85 backdrop-blur-md border-b border-hairline">
    <div class="max-w-7xl mx-auto px-6 md:px-10 h-16 flex items-center justify-between gap-4">
      <a href="{{ route('landing') }}" class="font-headline text-title-md tracking-tight text-light-on-surface whitespace-nowrap">
        <span data-design-text-token="title-md">MEDIORA</span>
      </a>

      <nav aria-label="Primary Navigation" class="flex items-center gap-4 sm:gap-7">
        <a href="{{ route('landing') }}#directory" class="py-1 font-label text-label-sm text-light-on-surface-variant hover:text-light-primary transition-colors duration-state-change whitespace-nowrap">
          <span data-design-text-token="label-sm">Find Doctors</span>
        </a>
        <a href="#live-ticket" aria-current="page" class="py-1 font-label text-label-sm text-light-on-surface border-b-2 border-light-primary whitespace-nowrap">
          <span data-design-text-token="label-sm">My Queue</span>
        </a>
        <a href="#appointment-history" class="py-1 font-label text-label-sm text-light-on-surface-variant hover:text-light-primary transition-colors duration-state-change whitespace-nowrap">
          <span data-design-text-token="label-sm">History</span>
        </a>
      </nav>

      <div class="flex items-center gap-3">
        <button type="button" id="notif-bell-btn" data-component-id="button-icon" data-component-type="button" data-component-variant="icon" aria-label="Queue notifications active" class="relative inline-flex items-center justify-center w-9 h-9 rounded-full bg-crisp-white border border-hairline text-light-on-surface hover:bg-teal-tint transition-colors duration-state-change">
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">notifications</span>
          <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-soft-mint" aria-hidden="true"></span>
        </button>

        <div class="hidden sm:inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-crisp-white border border-hairline">
          <span class="w-6 h-6 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm flex items-center justify-center">RP</span>
          <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface whitespace-nowrap">Rina Permata</span>
        </div>
      </div>
    </div>
  </header>

  <main class="max-w-7xl mx-auto px-6 md:px-10 py-10 md:py-12 flex flex-col gap-10">

    <!-- Editorial Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-hairline">
      <h1 data-design-text-token="display-lg" class="font-display text-display-lg-mobile md:text-display-lg text-light-on-surface">
        Live Queue
      </h1>
      <div class="flex items-center gap-3">
        <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">STATUS • WIB</span>
        <span id="live-clock-wib" data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-primary tabular-nums">14:22:08</span>
      </div>
    </div>

    <!-- Main 12-Column Editorial Workspace -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

      <!-- Left 8 Columns: Centerpiece Obsidian Live Ticket + Smart Alert & Action Row -->
      <div class="lg:col-span-8 flex flex-col gap-6">

        <!-- Centerpiece Obsidian Live Ticket Card (#161212) -->
        <section id="live-ticket" aria-label="Active Queue Ticket" class="rounded-xl bg-obsidian text-obsidian-text border border-dark-outline-variant p-6 md:p-8 flex flex-col gap-8">

          <!-- Top Strip -->
          <div class="flex flex-wrap items-center justify-between gap-4 pb-5 border-b border-dark-outline-variant">
            <div class="inline-flex items-center gap-2.5">
              <span class="w-2.5 h-2.5 rounded-full bg-soft-mint animate-mint-pulse" aria-hidden="true"></span>
              <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-soft-mint tracking-wider">LIVE UPDATES • POLLING 15S</span>
            </div>
            <span data-design-text-token="body-md" class="font-body text-body-md text-obsidian-text">Dr. Sarah Wijaya — Cardiology</span>
          </div>

          <!-- Giant Editorial Split Display: YOUR NUMBER vs NOW SERVING -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 py-2 items-center">
            <div class="flex flex-col gap-2">
              <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-dark-on-surface-variant uppercase tracking-widest">YOUR NUMBER</span>
              <span id="my-ticket-num" data-design-text-token="mono-xl" class="font-mono text-mono-xl-mobile md:text-mono-xl text-obsidian-text tabular-nums">A-007</span>
            </div>
            <div class="flex flex-col gap-2 sm:border-l sm:border-dark-outline-variant sm:pl-8">
              <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-dark-on-surface-variant uppercase tracking-widest">NOW SERVING</span>
              <span id="now-serving-num" data-design-text-token="mono-xl" class="font-mono text-mono-xl-mobile md:text-mono-xl text-dark-on-surface-variant tabular-nums">A-004</span>
            </div>
          </div>

          <!-- Minimalist Linear Progress Track with Milestone Nodes -->
          <div class="flex flex-col gap-3">
            <div class="relative w-full h-2 rounded-full bg-dark-surface-variant overflow-hidden">
              <div id="queue-progress-fill" class="h-full rounded-full bg-soft-mint queue-glow transition-all duration-surface-enter" style="width: 65%;"></div>
            </div>
            <div class="flex items-center justify-between text-dark-on-surface-variant">
              <div class="inline-flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-soft-mint" aria-hidden="true"></span>
                <span data-design-text-token="label-sm" class="font-label text-label-sm text-obsidian-text">Checked-in</span>
              </div>
              <div class="inline-flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-soft-mint" aria-hidden="true"></span>
                <span data-design-text-token="label-sm" class="font-label text-label-sm text-obsidian-text">5-Ahead Alert</span>
              </div>
              <div class="inline-flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-dark-outline" aria-hidden="true"></span>
                <span data-design-text-token="label-sm" class="font-label text-label-sm">Your Turn</span>
              </div>
            </div>
          </div>

          <!-- Bottom 3-Column Hairline Grid Inside Card -->
          <div class="grid grid-cols-1 sm:grid-cols-3 pt-6 border-t border-dark-outline-variant divide-y sm:divide-y-0 sm:divide-x divide-dark-outline-variant">
            <div class="pb-4 sm:pb-0 sm:pr-6 flex flex-col gap-1">
              <span data-design-text-token="label-sm" class="font-label text-label-sm text-dark-on-surface-variant">Queue Position</span>
              <span id="stat-patients-ahead" data-design-text-token="title-md" class="font-title text-title-md text-obsidian-text tabular-nums">03 Patients Ahead</span>
            </div>
            <div class="py-4 sm:py-0 sm:px-6 flex flex-col gap-1">
              <span data-design-text-token="label-sm" class="font-label text-label-sm text-dark-on-surface-variant">Estimated Wait</span>
              <span id="stat-est-wait" data-design-text-token="title-md" class="font-title text-title-md text-obsidian-text tabular-nums">~35 Mins Est. Wait</span>
            </div>
            <div class="pt-4 sm:pt-0 sm:pl-6 flex flex-col gap-1">
              <span data-design-text-token="label-sm" class="font-label text-label-sm text-dark-on-surface-variant">Check-in</span>
              <span id="stat-checkin-status" data-design-text-token="title-md" class="font-title text-title-md text-soft-mint">Status: Checked-in</span>
            </div>
          </div>
        </section>

        <!-- Smart Alert & Action Row -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">

          <!-- Left Card: Active WhatsApp & Email Alert Strip -->
          <article class="h-full rounded-xl bg-crisp-white border border-hairline p-6 flex flex-col justify-between gap-5">
            <div class="flex flex-col gap-1.5">
              <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-soft-mint" aria-hidden="true"></span>
                <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-primary uppercase tracking-wider">Smart Notifications</span>
              </div>
              <p data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface">
                Auto-alert active at 5 patients ahead &amp; when you&#39;re next
              </p>
            </div>

            <div class="flex flex-col gap-3 pt-4 border-t border-hairline">
              <!-- WhatsApp Toggle -->
              <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-2.5">
                  <span class="material-symbols-outlined text-title-md text-medical-teal" aria-hidden="true">chat</span>
                  <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface">WhatsApp (+62 812•••890)</span>
                </div>
                <button type="button" role="switch" aria-checked="true" aria-label="Toggle WhatsApp alerts" class="alert-toggle relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full bg-light-primary transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary">
                  <span class="toggle-knob pointer-events-none inline-block h-5 w-5 translate-x-5 translate-y-0.5 rounded-full bg-crisp-white shadow-sm transition-transform duration-state-change"></span>
                </button>
              </div>

              <!-- Email Toggle -->
              <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-2.5">
                  <span class="material-symbols-outlined text-title-md text-medical-teal" aria-hidden="true">mail</span>
                  <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface">Email (rina@@mediora.id)</span>
                </div>
                <button type="button" role="switch" aria-checked="true" aria-label="Toggle Email alerts" class="alert-toggle relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full bg-light-primary transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary">
                  <span class="toggle-knob pointer-events-none inline-block h-5 w-5 translate-x-5 translate-y-0.5 rounded-full bg-crisp-white shadow-sm transition-transform duration-state-change"></span>
                </button>
              </div>
            </div>
          </article>

          <!-- Right Card: Clean Action Buttons -->
          <article class="h-full rounded-xl bg-crisp-white border border-hairline p-6 flex flex-col justify-between gap-5">
            <div class="flex flex-col gap-1.5">
              <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Booking Actions</span>
              <p data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant">
                Keep your digital receipt handy for pharmacy or insurance verification.
              </p>
            </div>

            <div class="flex flex-col gap-3 pt-4 border-t border-hairline">
              <button type="button" id="open-receipt-btn" data-component-id="button-secondary" data-component-type="button" data-component-variant="secondary" class="w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full bg-crisp-white border border-hairline text-light-on-surface font-label text-label-lg hover:border-light-primary hover:text-light-primary transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary">
                <span class="material-symbols-outlined text-title-md" aria-hidden="true">receipt_long</span>
                <span data-design-text-token="label-lg">Download PDF Receipt</span>
              </button>

              <div class="flex flex-col items-center gap-1.5 pt-1">
                <button type="button" id="open-cancel-btn" data-component-id="button-destructive" data-component-type="button" data-component-variant="destructive" class="px-4 py-1.5 rounded-full font-label text-label-lg text-crimson hover:bg-crimson/5 transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-crimson">
                  <span data-design-text-token="label-lg">Cancel Booking</span>
                </button>
                <span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant text-center">
                  Free cancellation up to 2h before shift
                </span>
              </div>
            </div>
          </article>
        </div>
      </div>

      <!-- Right 4 Columns: Editorial Appointment History -->
      <aside id="appointment-history" aria-label="Appointment History" class="lg:col-span-4 rounded-xl bg-crisp-white border border-hairline p-6 flex flex-col gap-5">
        <div class="flex items-center justify-between pb-4 border-b border-hairline">
          <h2 data-design-text-token="title-md" class="font-title text-title-md text-light-on-surface">Appointment History</h2>
          <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">04 VISITS</span>
        </div>

        <ul class="divide-y divide-hairline">
          <!-- Visit 1: Booked -->
          <li class="py-4 first:pt-0 flex items-start justify-between gap-3">
            <div class="flex flex-col gap-1">
              <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">04 DEC 2026</span>
              <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface">Dr. Sarah Wijaya</span>
              <span data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant">Cardiology • A-007</span>
            </div>
            <span data-design-text-token="label-sm" class="shrink-0 px-3 py-1 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm">Booked</span>
          </li>

          <!-- Visit 2: Completed -->
          <li class="py-4 flex items-start justify-between gap-3">
            <div class="flex flex-col gap-1">
              <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">22 NOV 2026</span>
              <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface">Dr. Clarissa Tan, Sp.KK</span>
              <span data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant">Dermatology • B-012</span>
            </div>
            <span data-design-text-token="label-sm" class="shrink-0 px-3 py-1 rounded-full bg-warm-sand border border-hairline text-light-on-surface font-label text-label-sm">Completed</span>
          </li>

          <!-- Visit 3: Cancelled -->
          <li class="py-4 flex items-start justify-between gap-3">
            <div class="flex flex-col gap-1">
              <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">10 OCT 2026</span>
              <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface">Dr. Arya Pratama</span>
              <span data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant">General • C-003</span>
            </div>
            <span data-design-text-token="label-sm" class="shrink-0 px-3 py-1 rounded-full bg-crimson/10 text-crimson font-label text-label-sm">Cancelled</span>
          </li>

          <!-- Visit 4: No-show -->
          <li class="py-4 last:pb-0 flex items-start justify-between gap-3">
            <div class="flex flex-col gap-1">
              <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">18 SEP 2026</span>
              <span data-design-text-token="label-lg" class="font-label text-label-lg text-light-on-surface">Dr. Hendrik Wijaya, Sp.A</span>
              <span data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant">Pediatrics • D-009</span>
            </div>
            <span data-design-text-token="label-sm" class="shrink-0 px-3 py-1 rounded-full bg-warm-sand border border-hairline text-light-on-surface-variant font-label text-label-sm">No-show</span>
          </li>
        </ul>
      </aside>
    </div>
  </main>

  <!-- Digital Receipt Preview Modal -->
  <div id="receipt-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-obsidian/60 backdrop-blur-sm p-4" role="dialog" aria-modal="true" aria-labelledby="receipt-modal-title">
    <div class="w-full max-w-md rounded-xl bg-crisp-white border border-hairline p-6 md:p-8 shadow-xl flex flex-col gap-5">
      <div class="flex items-start justify-between gap-4">
        <div>
          <span data-design-text-token="mono-sm" class="font-mono text-mono-sm text-medical-teal uppercase">MEDIORA RECEIPT</span>
          <h3 id="receipt-modal-title" data-design-text-token="headline-md" class="font-body text-headline-md text-light-on-surface mt-1">Ticket A-007</h3>
        </div>
        <button type="button" id="close-receipt-modal" aria-label="Close receipt preview" class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-editorial-cream border border-hairline text-light-on-surface hover:bg-teal-tint">
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">close</span>
        </button>
      </div>
      <div class="rounded-lg bg-editorial-cream border border-hairline p-4 flex flex-col gap-2.5 text-body-md">
        <div class="flex justify-between"><span class="text-light-on-surface-variant">Patient</span><span class="font-medium text-light-on-surface">Rina Permata</span></div>
        <div class="flex justify-between"><span class="text-light-on-surface-variant">Specialist</span><span class="font-medium text-light-on-surface">Dr. Sarah Wijaya</span></div>
        <div class="flex justify-between"><span class="text-light-on-surface-variant">Department</span><span class="font-medium text-light-on-surface">Cardiology</span></div>
        <div class="flex justify-between"><span class="text-light-on-surface-variant">Consultation Fee</span><span class="font-mono tabular-nums font-medium text-light-on-surface">Rp 250.000</span></div>
        <div class="flex justify-between pt-2 border-t border-hairline"><span class="text-light-on-surface-variant">Status</span><span class="font-medium text-medical-teal">Checked-in</span></div>
      </div>
      <p data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant text-center">
        Use the canvas toolbar Export or Download control to save a copy.
      </p>
    </div>
  </div>

  <!-- Cancel Confirmation Modal -->
  <div id="cancel-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-obsidian/60 backdrop-blur-sm p-4" role="dialog" aria-modal="true" aria-labelledby="cancel-modal-title">
    <div class="w-full max-w-sm rounded-xl bg-crisp-white border border-hairline p-6 md:p-8 shadow-xl flex flex-col gap-5">
      <div class="flex items-start justify-between gap-4">
        <h3 id="cancel-modal-title" data-design-text-token="headline-md" class="font-body text-headline-md text-light-on-surface">Cancel Queue A-007?</h3>
        <button type="button" id="close-cancel-modal" aria-label="Close cancel dialog" class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-editorial-cream border border-hairline text-light-on-surface">
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">close</span>
        </button>
      </div>
      <p data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant">
        Free cancellation applies because your shift is more than 2 hours away. Your queue slot will be released immediately.
      </p>
      <div class="flex items-center justify-end gap-3 pt-2">
        <button type="button" id="keep-booking-btn" class="px-4 py-2 rounded-full border border-hairline font-label text-label-lg text-light-on-surface hover:bg-editorial-cream">
          <span data-design-text-token="label-lg">Keep Slot</span>
        </button>
        <button type="button" id="confirm-cancel-btn" class="px-4 py-2 rounded-full bg-crimson text-crisp-white font-label text-label-lg hover:opacity-90">
          <span data-design-text-token="label-lg">Confirm Cancel</span>
        </button>
      </div>
    </div>
  </div>

  
@endsection

@push('scripts')
    <script src="{{ asset('js/queue.js') }}"></script>
@endpush
