@extends('layouts.app')

@section('title', 'MEDIORA — Admin Operations Dashboard')
@section('body_attributes')class="min-h-[1024px] adm-canvas font-body antialiased" data-stitch-vh="min-h-[1024px]===min-h-screen"@endsection

@push('head')
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500&amp;family=Inter:wght@400;500&amp;family=JetBrains+Mono:wght@400;500&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('content')
  <div class="min-h-[1024px] flex flex-col lg:flex-row" data-stitch-vh="min-h-[1024px]===min-h-screen">

    <!-- Slim Left Navigation Rail (#FFFFFF with 1px #E2DCD7 right border) -->
    <aside aria-label="Admin Navigation" class="w-full lg:w-60 shrink-0 adm-card border-b lg:border-b-0 lg:border-r adm-border px-5 py-6 flex flex-col justify-between gap-8 lg:min-h-[1024px]" data-stitch-vh="lg:min-h-[1024px]===lg:min-h-screen">
      <div class="flex flex-col gap-7">
        <div class="flex items-center justify-between lg:justify-start gap-2.5 px-2">
          <a href="{{ route('landing') }}" class="font-title text-title-md tracking-tight adm-ink">
            <span data-design-text-token="title-md">MEDIORA</span>
          </a>
          <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted">ADMIN</span>
        </div>

        <nav class="flex flex-row lg:flex-col gap-1 overflow-x-auto">
          <a href="#overview" aria-current="page" class="inline-flex items-center gap-3 px-3 py-2 rounded-sm adm-panel border adm-border adm-ink font-label text-label-sm whitespace-nowrap">
            <span class="material-symbols-outlined text-title-md adm-teal" aria-hidden="true">dashboard</span>
            <span data-design-text-token="label-sm">Overview</span>
          </a>
          <a href="#walkin-control" class="inline-flex items-center gap-3 px-3 py-2 rounded-sm adm-muted hover:opacity-80 font-label text-label-sm whitespace-nowrap">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">person_add</span>
            <span data-design-text-token="label-sm">Walk-in Desk</span>
          </a>
          <a href="#doctor-capacity" class="inline-flex items-center gap-3 px-3 py-2 rounded-sm adm-muted hover:opacity-80 font-label text-label-sm whitespace-nowrap">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">stethoscope</span>
            <span data-design-text-token="label-sm">Doctors &amp; Shifts</span>
          </a>
          <a href="#top-departments" class="inline-flex items-center gap-3 px-3 py-2 rounded-sm adm-muted hover:opacity-80 font-label text-label-sm whitespace-nowrap">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">domain</span>
            <span data-design-text-token="label-sm">Departments</span>
          </a>
          <a href="{{ route('doctor') }}" class="inline-flex items-center gap-3 px-3 py-2 rounded-sm adm-muted hover:opacity-80 font-label text-label-sm whitespace-nowrap">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">clinical_notes</span>
            <span data-design-text-token="label-sm">Live Queues</span>
          </a>
          <a href="#appointments-billing" class="inline-flex items-center gap-3 px-3 py-2 rounded-sm adm-muted hover:opacity-80 font-label text-label-sm whitespace-nowrap">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">receipt_long</span>
            <span data-design-text-token="label-sm">Billing &amp; Invoices</span>
          </a>
          <a href="#appointments-billing" class="inline-flex items-center gap-3 px-3 py-2 rounded-sm adm-muted hover:opacity-80 font-label text-label-sm whitespace-nowrap">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">history</span>
            <span data-design-text-token="label-sm">Audit Logs</span>
          </a>
        </nav>
      </div>

      <div class="hidden lg:flex flex-col gap-1 px-2 pt-4 border-t adm-border">
        <span data-design-text-token="label-sm" class="font-label text-label-sm adm-ink">Operations Node 02</span>
        <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted">mediora.hospital</span>
      </div>
    </aside>

    <!-- Main Workspace -->
    <main id="overview" class="flex-1 px-5 md:px-8 py-6 md:py-8 flex flex-col gap-6 max-w-7xl">

      <!-- Top Header Bar -->
      <header class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <div class="flex flex-col gap-1">
          <h1 data-design-text-token="headline-lg" class="font-display text-headline-lg-mobile md:text-headline-lg adm-ink">Hospital Overview</h1>
          <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted tabular-nums">Fri, 04 Dec 2026 · WIB</span>
        </div>

        <div class="flex flex-wrap items-center gap-3">
          <!-- Minimalist Search Input -->
          <div class="relative flex items-center w-full sm:w-56 rounded-full adm-card border adm-border px-3.5 py-1.5">
            <span class="material-symbols-outlined text-title-md adm-muted mr-2" aria-hidden="true">search</span>
            <input id="report-search-input" type="search" aria-label="Search queue, patient, or doctor" placeholder="Search ticket, patient..." class="w-full bg-transparent border-0 p-0 text-body-md adm-ink focus:ring-0">
          </div>

          <!-- Interactive Light / Dark Theme Switcher -->
          <div class="inline-flex items-center p-0.5 rounded-full adm-card border adm-border" role="group" aria-label="Theme switcher">
            <button type="button" id="theme-light-btn" aria-pressed="true" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full adm-cta font-label text-label-sm transition-colors duration-state-change">
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">light_mode</span>
              <span data-design-text-token="label-sm">Light</span>
            </button>
            <button type="button" id="theme-dark-btn" aria-pressed="false" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full adm-muted font-label text-label-sm transition-colors duration-state-change">
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">dark_mode</span>
              <span data-design-text-token="label-sm">Dark</span>
            </button>
          </div>

          <!-- High-Contrast Primary CTA -->
          <button type="button" id="open-walkin-report-btn" data-component-id="button-primary" data-component-type="button" data-component-variant="primary" class="inline-flex items-center justify-center px-4 py-2 rounded-full adm-cta font-label text-label-sm hover:opacity-90 transition-opacity duration-state-change whitespace-nowrap">
            <span data-design-text-token="label-sm">+ Register Walk-in</span>
          </button>
        </div>
      </header>

      <!-- Main Analytical Grid (2-Column Asymmetric Layout) -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        <!-- Left Column (Primary — Weekly Hospital Report Card) -->
        <section aria-label="Weekly Hospital Report" class="lg:col-span-8 rounded-lg adm-card border adm-border p-6 flex flex-col gap-6">

          <!-- Card Header -->
          <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b adm-border">
            <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted">Last 7 days · 28 Nov–04 Dec · mediora.hospital</span>
            <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted tabular-nums">WEEK 49</span>
          </div>

          <!-- Big Comparison Rows with 2px Vertical Indicator Bars -->
          <div class="flex flex-col gap-3">
            <div class="flex items-center justify-between gap-4">
              <div class="flex items-center gap-3">
                <span class="w-0.5 h-6 adm-bg-teal rounded-full" aria-hidden="true"></span>
                <span data-design-text-token="body-md" class="font-body text-body-md adm-muted">This week</span>
              </div>
              <span data-design-text-token="headline-md" class="font-body text-headline-md adm-ink tabular-nums">342 patients</span>
            </div>
            <div class="flex items-center justify-between gap-4">
              <div class="flex items-center gap-3">
                <span class="w-0.5 h-6 adm-bg-coral rounded-full" aria-hidden="true"></span>
                <span data-design-text-token="body-md" class="font-body text-body-md adm-muted">Last week</span>
              </div>
              <span data-design-text-token="headline-md" class="font-body text-headline-md adm-muted tabular-nums">298 patients</span>
            </div>
          </div>

          <!-- Event Strip (colored 6px dots + text, NO pills) -->
          <div class="flex flex-wrap items-center gap-5 py-3 border-y adm-border">
            <div class="inline-flex items-center gap-2">
              <span class="w-1.5 h-1.5 rounded-full adm-bg-emerald" aria-hidden="true"></span>
              <span data-design-text-token="label-sm" class="font-label text-label-sm adm-ink">Cardiology peak · Thu</span>
            </div>
            <div class="inline-flex items-center gap-2">
              <span class="w-1.5 h-1.5 rounded-full adm-bg-amber" aria-hidden="true"></span>
              <span data-design-text-token="label-sm" class="font-label text-label-sm adm-ink">Dr. Sarah on leave · Tue</span>
            </div>
            <div class="inline-flex items-center gap-2">
              <span class="w-1.5 h-1.5 rounded-full adm-bg-coral" aria-hidden="true"></span>
              <span data-design-text-token="label-sm" class="font-label text-label-sm adm-ink">WA alert retry · Fri</span>
            </div>
          </div>

          <!-- 4 Comparison Tiles -->
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="rounded-md adm-card border adm-border p-3.5 flex flex-col gap-2.5">
              <span data-design-text-token="label-sm" class="font-label text-label-sm adm-muted">Completion</span>
              <div class="flex items-baseline justify-between gap-1 tabular-nums">
                <span data-design-text-token="title-md" class="font-title text-title-md adm-ink">89%</span>
                <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted">84%</span>
              </div>
              <div class="w-full h-1 rounded-full overflow-hidden flex gap-0.5">
                <div class="h-full adm-bg-teal" style="width: 52%;"></div>
                <div class="h-full adm-bg-coral" style="width: 48%;"></div>
              </div>
            </div>

            <div class="rounded-md adm-card border adm-border p-3.5 flex flex-col gap-2.5">
              <span data-design-text-token="label-sm" class="font-label text-label-sm adm-muted">Avg. Wait</span>
              <div class="flex items-baseline justify-between gap-1 tabular-nums">
                <span data-design-text-token="title-md" class="font-title text-title-md adm-ink">32m</span>
                <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted">44m</span>
              </div>
              <div class="w-full h-1 rounded-full overflow-hidden flex gap-0.5">
                <div class="h-full adm-bg-teal" style="width: 42%;"></div>
                <div class="h-full adm-bg-coral" style="width: 58%;"></div>
              </div>
            </div>

            <div class="rounded-md adm-card border adm-border p-3.5 flex flex-col gap-2.5">
              <span data-design-text-token="label-sm" class="font-label text-label-sm adm-muted">No-Show</span>
              <div class="flex items-baseline justify-between gap-1 tabular-nums">
                <span data-design-text-token="title-md" class="font-title text-title-md adm-ink">4.2%</span>
                <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted">6.8%</span>
              </div>
              <div class="w-full h-1 rounded-full overflow-hidden flex gap-0.5">
                <div class="h-full adm-bg-teal" style="width: 38%;"></div>
                <div class="h-full adm-bg-coral" style="width: 62%;"></div>
              </div>
            </div>

            <div class="rounded-md adm-card border adm-border p-3.5 flex flex-col gap-2.5">
              <span data-design-text-token="label-sm" class="font-label text-label-sm adm-muted">Revenue</span>
              <div class="flex items-baseline justify-between gap-1 tabular-nums">
                <span data-design-text-token="title-md" class="font-title text-title-md adm-ink">51.3M</span>
                <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted">44.7M</span>
              </div>
              <div class="w-full h-1 rounded-full overflow-hidden flex gap-0.5">
                <div class="h-full adm-bg-teal" style="width: 54%;"></div>
                <div class="h-full adm-bg-coral" style="width: 46%;"></div>
              </div>
            </div>
          </div>

          <!-- Interactive Visualization Pair (#F8F6F4 inner boxes with 1px #E2DCD7 border) -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Left: 5-Axis Radar Chart -->
            <div class="rounded-md adm-panel border adm-border p-4 flex flex-col gap-3">
              <div class="flex items-center justify-between">
                <span data-design-text-token="label-sm" class="font-label text-label-sm adm-ink">Performance Radar</span>
                <div class="flex items-center gap-3">
                  <span class="inline-flex items-center gap-1.5 font-mono text-mono-sm adm-muted"><span class="w-2 h-2 rounded-full adm-bg-teal"></span>This</span>
                  <span class="inline-flex items-center gap-1.5 font-mono text-mono-sm adm-muted"><span class="w-2 h-2 rounded-full adm-bg-coral"></span>Last</span>
                </div>
              </div>
              <svg viewBox="0 0 260 210" class="w-full h-44" role="img" aria-label="5-axis radar chart comparing This Week vs Last Week">
                <polygon points="130,30 197,79 171,158 89,158 63,79" fill="none" stroke="var(--adm-border)" stroke-width="1"></polygon>
                <polygon points="130,54 174,86 157,138 103,138 86,86" fill="none" stroke="var(--adm-border)" stroke-width="1"></polygon>
                <polygon points="130,78 152,94 144,119 116,119 108,94" fill="none" stroke="var(--adm-border)" stroke-width="1"></polygon>
                <line x1="130" y1="102" x2="130" y2="30" stroke="var(--adm-border)" stroke-width="1"></line>
                <line x1="130" y1="102" x2="197" y2="79" stroke="var(--adm-border)" stroke-width="1"></line>
                <line x1="130" y1="102" x2="171" y2="158" stroke="var(--adm-border)" stroke-width="1"></line>
                <line x1="130" y1="102" x2="89" y2="158" stroke="var(--adm-border)" stroke-width="1"></line>
                <line x1="130" y1="102" x2="63" y2="79" stroke="var(--adm-border)" stroke-width="1"></line>
                <polygon points="130,48 178,86 159,141 99,144 82,84" fill="#E2543F" fill-opacity="0.12" stroke="#E2543F" stroke-width="1.5"></polygon>
                <polygon points="130,36 189,82 167,151 94,150 74,82" fill="#0D9488" fill-opacity="0.16" stroke="#0D9488" stroke-width="1.8"></polygon>
                <text x="130" y="18" text-anchor="middle" fill="var(--adm-muted)" font-family="Inter, sans-serif" font-size="10">Online Book</text>
                <text x="206" y="82" text-anchor="start" fill="var(--adm-muted)" font-family="Inter, sans-serif" font-size="10">Walk-in</text>
                <text x="176" y="175" text-anchor="middle" fill="var(--adm-muted)" font-family="Inter, sans-serif" font-size="10">Completed</text>
                <text x="84" y="175" text-anchor="middle" fill="var(--adm-muted)" font-family="Inter, sans-serif" font-size="10">On-Time</text>
                <text x="54" y="82" text-anchor="end" fill="var(--adm-muted)" font-family="Inter, sans-serif" font-size="10">Paid</text>
              </svg>
            </div>

            <!-- Right: Interactive Clinic Queue Heatmap over Clean Clinic Wireframe -->
            <div class="relative rounded-md adm-panel border adm-border p-4 flex flex-col justify-between gap-3">
              <div class="flex items-center justify-between gap-2">
                <span data-design-text-token="label-sm" class="font-label text-label-sm adm-ink whitespace-nowrap">Clinic Queue Heatmap</span>
                <span id="light-hm-tooltip" data-design-text-token="mono-sm" class="font-mono text-mono-sm px-2 py-0.5 rounded-sm bg-obsidian text-obsidian-text tabular-nums">Lobby Check-in · 18 pts</span>
              </div>

              <div class="relative w-full h-40 rounded-sm border adm-border adm-card overflow-hidden p-3 flex flex-col justify-between">
                <!-- Clean Clinic Architectural Wireframe Grid -->
                <div class="grid grid-cols-3 gap-2 h-full">
                  <button type="button" data-tip="Lobby Check-in · 18 pts" class="light-hm-spot rounded-sm border adm-border flex flex-col items-center justify-center gap-1 hover:border-medical-teal transition-colors">
                    <span class="w-6 h-6 rounded-full bg-medical-teal/25 flex items-center justify-center"><span class="w-2.5 h-2.5 rounded-full bg-medical-teal"></span></span>
                    <span class="font-mono text-mono-sm adm-muted">LOBBY</span>
                  </button>
                  <button type="button" data-tip="Cardio Wing · 14 pts" class="light-hm-spot rounded-sm border adm-border flex flex-col items-center justify-center gap-1 hover:border-medical-teal transition-colors">
                    <span class="w-5 h-5 rounded-full bg-medical-teal/20 flex items-center justify-center"><span class="w-2 h-2 rounded-full bg-medical-teal"></span></span>
                    <span class="font-mono text-mono-sm adm-muted">CARDIO</span>
                  </button>
                  <button type="button" data-tip="Pharmacy · 11 pts" class="light-hm-spot rounded-sm border adm-border flex flex-col items-center justify-center gap-1 hover:border-medical-teal transition-colors">
                    <span class="w-4 h-4 rounded-full bg-crimson/20 flex items-center justify-center"><span class="w-2 h-2 rounded-full bg-crimson"></span></span>
                    <span class="font-mono text-mono-sm adm-muted">PHARM</span>
                  </button>
                </div>
              </div>

              <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted">Click any wing to inspect live density</span>
            </div>
          </div>

          <!-- Selectable Top Departments Cards -->
          <div id="top-departments" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <button type="button" aria-pressed="true" class="light-dept-btn text-left rounded-md adm-panel border border-light-primary p-4 flex flex-col gap-3 transition-colors duration-state-change">
              <div class="w-full h-1 rounded-full adm-bg-emerald"></div>
              <div class="flex items-center justify-between">
                <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-ink">/cardiology</span>
                <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-emerald tabular-nums">9.2</span>
              </div>
              <div class="grid grid-cols-2 gap-y-1 text-mono-sm font-mono tabular-nums">
                <span class="adm-muted">Patients</span><span class="text-right adm-ink">118</span>
                <span class="adm-muted">Avg. Wait</span><span class="text-right adm-ink">28m</span>
                <span class="adm-muted">No-Show</span><span class="text-right adm-ink">3.1%</span>
                <span class="adm-muted">Revenue</span><span class="text-right adm-ink">24.8M</span>
              </div>
            </button>

            <button type="button" aria-pressed="false" class="light-dept-btn text-left rounded-md adm-panel border adm-border p-4 flex flex-col gap-3 transition-colors duration-state-change">
              <div class="w-full h-1 rounded-full adm-bg-teal"></div>
              <div class="flex items-center justify-between">
                <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-ink">/pediatrics</span>
                <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-teal tabular-nums">8.6</span>
              </div>
              <div class="grid grid-cols-2 gap-y-1 text-mono-sm font-mono tabular-nums">
                <span class="adm-muted">Patients</span><span class="text-right adm-ink">96</span>
                <span class="adm-muted">Avg. Wait</span><span class="text-right adm-ink">34m</span>
                <span class="adm-muted">No-Show</span><span class="text-right adm-ink">4.5%</span>
                <span class="adm-muted">Revenue</span><span class="text-right adm-ink">15.2M</span>
              </div>
            </button>

            <button type="button" aria-pressed="false" class="light-dept-btn text-left rounded-md adm-panel border adm-border p-4 flex flex-col gap-3 transition-colors duration-state-change">
              <div class="w-full h-1 rounded-full adm-bg-amber"></div>
              <div class="flex items-center justify-between">
                <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-ink">/dermatology</span>
                <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-amber tabular-nums">7.9</span>
              </div>
              <div class="grid grid-cols-2 gap-y-1 text-mono-sm font-mono tabular-nums">
                <span class="adm-muted">Patients</span><span class="text-right adm-ink">74</span>
                <span class="adm-muted">Avg. Wait</span><span class="text-right adm-ink">39m</span>
                <span class="adm-muted">No-Show</span><span class="text-right adm-ink">5.4%</span>
                <span class="adm-muted">Revenue</span><span class="text-right adm-ink">11.3M</span>
              </div>
            </button>
          </div>

          <!-- Card Footer -->
          <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t adm-border">
            <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted">Data: first-party · live · WIB</span>
            <div class="flex items-center gap-2.5">
              <button type="button" id="light-export-csv" class="px-3.5 py-1.5 rounded-sm border adm-border adm-ink font-label text-label-sm hover:opacity-80">
                <span data-design-text-token="label-sm">Export CSV</span>
              </button>
              <button type="button" id="light-share-btn" class="px-3.5 py-1.5 rounded-sm adm-cta font-label text-label-sm hover:opacity-90">
                <span data-design-text-token="label-sm">Share</span>
              </button>
            </div>
          </div>
        </section>

        <!-- Right Column (Live Operations) -->
        <div class="lg:col-span-4 flex flex-col gap-5">
          <section id="doctor-capacity" aria-label="Live Doctor Capacity" class="rounded-lg adm-card border adm-border p-5 flex flex-col gap-4">
            <div class="flex items-center justify-between pb-3 border-b adm-border">
              <h2 data-design-text-token="title-md" class="font-title text-title-md adm-ink">Live Doctor Capacity</h2>
              <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted">SHIFT 1</span>
            </div>

            <ul class="divide-y adm-border">
              <li class="py-3 first:pt-0 flex flex-col gap-2">
                <div class="flex items-center justify-between gap-2">
                  <div>
                    <p data-design-text-token="body-md" class="font-body text-body-md adm-ink">Dr. Nadia Kusuma</p>
                    <p data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted">09:00–14:00 · Cardio</p>
                  </div>
                  <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-coral tabular-nums">7/7 FULL</span>
                </div>
                <div class="w-full h-1 adm-panel rounded-full overflow-hidden"><div class="h-full adm-bg-coral" style="width: 100%;"></div></div>
              </li>

              <li class="py-3 flex flex-col gap-2">
                <div class="flex items-center justify-between gap-2">
                  <div>
                    <p data-design-text-token="body-md" class="font-body text-body-md adm-ink">Dr. Hendrik Wijaya</p>
                    <p data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted">08:30–13:00 · Ped</p>
                  </div>
                  <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-teal tabular-nums">4/7</span>
                </div>
                <div class="w-full h-1 adm-panel rounded-full overflow-hidden"><div class="h-full adm-bg-teal" style="width: 57%;"></div></div>
              </li>

              <li class="py-3 flex flex-col gap-2">
                <div class="flex items-center justify-between gap-2">
                  <div>
                    <p data-design-text-token="body-md" class="font-body text-body-md adm-ink">Dr. Clarissa Tan</p>
                    <p data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted">10:00–16:00 · Derm</p>
                  </div>
                  <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-teal tabular-nums">5/8</span>
                </div>
                <div class="w-full h-1 adm-panel rounded-full overflow-hidden"><div class="h-full adm-bg-teal" style="width: 62%;"></div></div>
              </li>

              <li class="py-3 last:pb-0 flex flex-col gap-2">
                <div class="flex items-center justify-between gap-2">
                  <div>
                    <p data-design-text-token="body-md" class="font-body text-body-md adm-ink">Dr. Arya Pratama</p>
                    <p data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-muted">08:00–17:00 · Gen</p>
                  </div>
                  <span data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-teal tabular-nums">6/10</span>
                </div>
                <div class="w-full h-1 adm-panel rounded-full overflow-hidden"><div class="h-full adm-bg-teal" style="width: 60%;"></div></div>
              </li>
            </ul>
          </section>

          <section id="walkin-control" aria-label="Quick Walk-in and Queue Control" class="rounded-lg adm-card border adm-border p-5 flex flex-col gap-4">
            <div class="flex items-center justify-between pb-3 border-b adm-border">
              <h2 data-design-text-token="title-md" class="font-title text-title-md adm-ink">Quick Walk-in &amp; Queue</h2>
              <span class="w-2 h-2 rounded-full adm-bg-emerald" aria-hidden="true"></span>
            </div>

            <div class="flex flex-col gap-3">
              <div class="rounded-md adm-panel border adm-border p-3.5 flex items-center justify-between gap-3">
                <div>
                  <p data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-teal tabular-nums">NOW A-004</p>
                  <p data-design-text-token="label-sm" class="font-label text-label-sm adm-ink">Cardiology • 3 waiting</p>
                </div>
                <button type="button" class="px-2.5 py-1 rounded-sm border adm-border adm-muted hover:opacity-80 font-label text-label-sm">Override</button>
              </div>

              <div class="rounded-md adm-panel border adm-border p-3.5 flex items-center justify-between gap-3">
                <div>
                  <p data-design-text-token="mono-sm" class="font-mono text-mono-sm adm-emerald tabular-nums">NOW B-002</p>
                  <p data-design-text-token="label-sm" class="font-label text-label-sm adm-ink">Pediatrics • 2 waiting</p>
                </div>
                <button type="button" class="px-2.5 py-1 rounded-sm border adm-border adm-muted hover:opacity-80 font-label text-label-sm">Add Walk-in</button>
              </div>
            </div>
          </section>
        </div>
      </div>

      <!-- Bottom Full-Width Panel: Appointments & Billing Table -->
      <section id="appointments-billing" aria-label="Appointments and Billing Table" class="rounded-lg adm-card border adm-border overflow-hidden">
        <div class="p-5 border-b adm-border flex flex-col md:flex-row md:items-center justify-between gap-4">
          <h2 data-design-text-token="title-md" class="font-title text-title-md adm-ink">Appointments &amp; Billing</h2>

          <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-1.5" role="group" aria-label="Filter by billing status">
              <button type="button" data-status="All" aria-pressed="true" class="rep-tab px-3 py-1 rounded-full adm-cta font-label text-label-sm">All</button>
              <button type="button" data-status="Paid" aria-pressed="false" class="rep-tab px-3 py-1 rounded-full adm-panel border adm-border adm-muted font-label text-label-sm">Paid</button>
              <button type="button" data-status="Pending" aria-pressed="false" class="rep-tab px-3 py-1 rounded-full adm-panel border adm-border adm-muted font-label text-label-sm">Pending</button>
              <button type="button" data-status="Refunded" aria-pressed="false" class="rep-tab px-3 py-1 rounded-full adm-panel border adm-border adm-muted font-label text-label-sm">Refunded</button>
            </div>

            <select id="rep-doctor-select" aria-label="Filter by doctor" class="rounded-full adm-border adm-panel text-label-sm adm-ink py-1 pl-3 pr-7 focus:ring-0">
              <option value="All">All Doctors</option>
              <option value="Dr. Nadia Kusuma">Dr. Nadia Kusuma</option>
              <option value="Dr. Hendrik Wijaya">Dr. Hendrik Wijaya</option>
              <option value="Dr. Arya Pratama">Dr. Arya Pratama</option>
            </select>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b adm-border adm-muted">
                <th class="py-3 px-5 font-mono text-mono-sm font-medium">QUEUE ID</th>
                <th class="py-3 px-5 font-label text-label-sm font-medium">Patient</th>
                <th class="py-3 px-5 font-label text-label-sm font-medium">Doctor</th>
                <th class="py-3 px-5 font-label text-label-sm font-medium">Fee (IDR)</th>
                <th class="py-3 px-5 font-label text-label-sm font-medium">Status</th>
                <th class="py-3 px-5 font-label text-label-sm font-medium text-right">Actions</th>
              </tr>
            </thead>
            <tbody id="rep-billing-tbody" class="divide-y adm-border">
              <tr class="rep-row" data-status="Pending" data-doctor="Dr. Nadia Kusuma">
                <td class="py-3.5 px-5 font-mono text-mono-sm adm-ink tabular-nums">A-007</td>
                <td class="py-3.5 px-5 font-body text-body-md adm-ink">Rina Permata</td>
                <td class="py-3.5 px-5 font-body text-body-md adm-muted">Dr. Nadia Kusuma</td>
                <td class="py-3.5 px-5 font-mono text-mono-sm adm-ink tabular-nums">Rp 250.000</td>
                <td class="py-3.5 px-5"><span class="inline-flex items-center gap-2 font-label text-label-sm adm-amber"><span class="w-1.5 h-1.5 rounded-full adm-bg-amber"></span>Pending</span></td>
                <td class="py-3.5 px-5 text-right space-x-1">
                  <button type="button" class="rep-cash-btn inline-flex items-center justify-center w-8 h-8 rounded-sm adm-teal" title="Record Cash Payment" aria-label="Record Cash Payment for A-007"><span class="material-symbols-outlined text-title-md" aria-hidden="true">payments</span></button>
                  <button type="button" class="rep-pdf-btn inline-flex items-center justify-center w-8 h-8 rounded-sm adm-muted" title="PDF Invoice" aria-label="View PDF Invoice for A-007"><span class="material-symbols-outlined text-title-md" aria-hidden="true">picture_as_pdf</span></button>
                </td>
              </tr>

              <tr class="rep-row" data-status="Paid" data-doctor="Dr. Nadia Kusuma">
                <td class="py-3.5 px-5 font-mono text-mono-sm adm-ink tabular-nums">A-004</td>
                <td class="py-3.5 px-5 font-body text-body-md adm-ink">Budi Santoso</td>
                <td class="py-3.5 px-5 font-body text-body-md adm-muted">Dr. Nadia Kusuma</td>
                <td class="py-3.5 px-5 font-mono text-mono-sm adm-ink tabular-nums">Rp 250.000</td>
                <td class="py-3.5 px-5"><span class="inline-flex items-center gap-2 font-label text-label-sm adm-emerald"><span class="w-1.5 h-1.5 rounded-full adm-bg-emerald"></span>Paid</span></td>
                <td class="py-3.5 px-5 text-right">
                  <button type="button" class="rep-pdf-btn inline-flex items-center justify-center w-8 h-8 rounded-sm adm-muted" title="PDF Invoice" aria-label="View PDF Invoice for A-004"><span class="material-symbols-outlined text-title-md" aria-hidden="true">picture_as_pdf</span></button>
                </td>
              </tr>

              <tr class="rep-row" data-status="Paid" data-doctor="Dr. Hendrik Wijaya">
                <td class="py-3.5 px-5 font-mono text-mono-sm adm-ink tabular-nums">B-003</td>
                <td class="py-3.5 px-5 font-body text-body-md adm-ink">Dimas Pratama</td>
                <td class="py-3.5 px-5 font-body text-body-md adm-muted">Dr. Hendrik Wijaya</td>
                <td class="py-3.5 px-5 font-mono text-mono-sm adm-ink tabular-nums">Rp 185.000</td>
                <td class="py-3.5 px-5"><span class="inline-flex items-center gap-2 font-label text-label-sm adm-emerald"><span class="w-1.5 h-1.5 rounded-full adm-bg-emerald"></span>Paid</span></td>
                <td class="py-3.5 px-5 text-right">
                  <button type="button" class="rep-pdf-btn inline-flex items-center justify-center w-8 h-8 rounded-sm adm-muted" title="PDF Invoice" aria-label="View PDF Invoice for B-003"><span class="material-symbols-outlined text-title-md" aria-hidden="true">picture_as_pdf</span></button>
                </td>
              </tr>

              <tr class="rep-row" data-status="Refunded" data-doctor="Dr. Arya Pratama">
                <td class="py-3.5 px-5 font-mono text-mono-sm adm-ink tabular-nums">C-002</td>
                <td class="py-3.5 px-5 font-body text-body-md adm-ink">Lestari Putri</td>
                <td class="py-3.5 px-5 font-body text-body-md adm-muted">Dr. Arya Pratama</td>
                <td class="py-3.5 px-5 font-mono text-mono-sm adm-ink tabular-nums">Rp 150.000</td>
                <td class="py-3.5 px-5"><span class="inline-flex items-center gap-2 font-label text-label-sm adm-coral"><span class="w-1.5 h-1.5 rounded-full adm-bg-coral"></span>Refunded</span></td>
                <td class="py-3.5 px-5 text-right">
                  <button type="button" class="rep-pdf-btn inline-flex items-center justify-center w-8 h-8 rounded-sm adm-muted" title="PDF Invoice" aria-label="View PDF Invoice for C-002"><span class="material-symbols-outlined text-title-md" aria-hidden="true">picture_as_pdf</span></button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>

  <!-- Preview Modal -->
  <div id="rep-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-obsidian/60 p-4" role="dialog" aria-modal="true" aria-labelledby="rep-modal-title">
    <div class="w-full max-w-md rounded-lg adm-card border adm-border p-6 flex flex-col gap-4">
      <div class="flex items-center justify-between">
        <h3 id="rep-modal-title" data-design-text-token="title-md" class="font-title text-title-md adm-ink">Operations</h3>
        <button type="button" id="close-rep-modal" aria-label="Close modal" class="inline-flex items-center justify-center w-8 h-8 rounded-sm adm-panel border adm-border adm-ink">
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">close</span>
        </button>
      </div>
      <div id="rep-modal-body" class="rounded-sm adm-panel border adm-border p-4 font-mono text-mono-sm adm-ink flex flex-col gap-2"></div>
    </div>
  </div>

  
@endsection

@push('scripts')
    <script src="{{ asset('js/admin.js') }}"></script>
@endpush
