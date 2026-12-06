@extends('layouts.app')

@section('title', $doctor->fullName() . ' — MEDIORA')
@section('body_attributes')class="bg-snow-white text-light-on-surface font-body antialiased selection:bg-teal-tint selection:text-teal-ink"@endsection

@push('head')
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500&amp;family=Inter:wght@400;500;600;800&amp;family=JetBrains+Mono:wght@400;500&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
@endpush

@section('content')
  <main class="min-h-screen px-6 md:px-12 py-10">
    <div class="max-w-4xl mx-auto flex flex-col gap-8">
      <!-- Top Bar -->
      <div class="flex items-center justify-between">
        <a href="{{ route('landing') }}#directory" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-crisp-white border border-light-outline-variant text-light-on-surface-variant font-label text-label-sm hover:border-light-primary hover:text-light-primary transition-colors duration-state-change">
          <span class="material-symbols-outlined text-body-md" aria-hidden="true">arrow_back</span>
          <span>Kembali ke Direktori Dokter</span>
        </a>
        <span class="font-mono text-mono-sm text-light-on-surface-variant uppercase tracking-widest">MEDIORA</span>
      </div>

      <!-- Profile Card -->
      <article class="rounded-xl bg-crisp-white border border-light-outline-variant shadow-sm p-6 md:p-10 flex flex-col gap-8">
        <!-- 1. Identitas Dokter -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-6 pb-8 border-b border-light-outline-variant">
          @if ($doctor->photo)
            <img src="{{ $doctor->photo }}" alt="Foto {{ $doctor->fullName() }}" class="w-24 h-24 md:w-28 md:h-28 rounded-full object-cover border border-light-outline-variant shrink-0">
          @else
            <div class="w-24 h-24 md:w-28 md:h-28 rounded-full bg-teal-tint text-teal-ink font-display text-headline-lg flex items-center justify-center border border-light-outline-variant shrink-0" aria-hidden="true">
              {{ $doctor->initials() }}
            </div>
          @endif

          <div class="flex flex-col gap-2">
            <span class="w-fit px-3 py-1 rounded-full bg-teal-tint text-teal-ink font-label text-label-sm">
              Spesialis {{ $doctor->department->name }}
            </span>
            <h1 class="font-headline text-headline-lg-mobile md:text-headline-lg text-light-on-surface">
              {{ $doctor->fullName() }}
            </h1>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-body-md text-light-on-surface-variant">
              <span class="inline-flex items-center gap-1.5 font-mono text-mono-sm">
                <span class="material-symbols-outlined text-body-md text-light-primary" aria-hidden="true">verified_user</span>
                No. Izin Praktik (SIP): <strong class="text-light-on-surface font-medium">{{ $doctor->license_number ?: 'Terverifikasi' }}</strong>
              </span>
            </div>
          </div>
        </div>

        <!-- 2. Spesialis & Jadwal + 3. Biaya Konsultasi -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Spesialis & Jadwal -->
          <div class="p-5 rounded-xl bg-snow-white border border-light-outline-variant flex flex-col gap-3">
            <div class="flex items-center gap-2 text-light-primary">
              <span class="material-symbols-outlined text-title-md" aria-hidden="true">stethoscope</span>
              <h2 class="font-title text-title-md text-light-on-surface">Bidang Keahlian &amp; Jadwal</h2>
            </div>
            <dl class="flex flex-col gap-2 text-body-md">
              <div class="flex justify-between gap-4">
                <dt class="text-light-on-surface-variant">Spesialisasi</dt>
                <dd class="font-medium text-light-on-surface text-right">{{ $doctor->department->name }}</dd>
              </div>
              <div class="flex justify-between gap-4">
                <dt class="text-light-on-surface-variant">Hari Praktik</dt>
                <dd class="font-medium text-light-on-surface text-right">{{ $doctor->dayNames() }}</dd>
              </div>
              <div class="flex justify-between gap-4">
                <dt class="text-light-on-surface-variant">Jam Praktik</dt>
                <dd class="font-medium text-light-on-surface text-right">{{ $doctor->shift_start }} – {{ $doctor->shift_end }} WIB</dd>
              </div>
              <div class="flex justify-between gap-4">
                <dt class="text-light-on-surface-variant">Estimasi Durasi</dt>
                <dd class="font-medium text-light-on-surface text-right">{{ $doctor->minutes_per_patient }} menit / pasien</dd>
              </div>
            </dl>
          </div>

          <!-- Biaya Konsultasi -->
          <div class="p-5 rounded-xl bg-snow-white border border-light-outline-variant flex flex-col justify-between gap-4">
            <div class="flex flex-col gap-2">
              <div class="flex items-center gap-2 text-light-primary">
                <span class="material-symbols-outlined text-title-md" aria-hidden="true">payments</span>
                <h2 class="font-title text-title-md text-light-on-surface">Biaya Konsultasi</h2>
              </div>
              <p class="text-body-md text-light-on-surface-variant">
                Tarif layanan konsultasi dokter per sesi tatap muka.
              </p>
            </div>
            <div class="pt-3 border-t border-light-outline-variant flex items-baseline justify-between">
              <span class="font-label text-label-sm text-light-on-surface-variant">Nominal Tarif</span>
              <span class="font-headline text-headline-lg-mobile text-light-primary tabular-nums">
                Rp {{ number_format($doctor->fee, 0, ',', '.') }}
              </span>
            </div>
          </div>
        </div>

        <!-- CTA Booking -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-light-outline-variant">
          <div class="text-body-md text-light-on-surface-variant">
            @if ($nextDate)
              Jadwal tersedia terdekat: <strong class="text-light-on-surface">{{ $nextDate->format('l, d M Y') }}</strong>
            @else
              Belum ada jadwal tersedia dalam 60 hari ke depan.
            @endif
          </div>
          <a href="{{ route('book', $doctor) }}" class="w-full sm:w-auto text-center px-8 py-3 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-teal-ink transition-colors duration-state-change">
            Buat Janji Konsultasi
          </a>
        </div>
      </article>
    </div>
  </main>
@endsection
