@extends('layouts.app')

@section('title', 'Verify your email — MEDIORA')
@section('body_attributes')class="min-h-screen bg-editorial-cream text-light-on-surface font-body antialiased selection:bg-teal-tint selection:text-teal-ink"@endsection

@push('head')
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500&amp;family=Inter:wght@400;500;600&amp;family=JetBrains+Mono:wght@400;500&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
    <style>.material-symbols-outlined{display:inline-block;width:1em;height:1em;line-height:1;overflow:hidden;white-space:nowrap;vertical-align:middle}</style>
@endpush

@section('content')
<div class="min-h-screen flex flex-col">
  <header class="px-6 md:px-12 py-6">
    <a href="{{ route('landing') }}" class="font-display text-title-md tracking-tight text-light-on-surface">MEDIORA</a>
  </header>

  <main class="flex-1 flex items-center justify-center px-4 pb-16">
    <div class="w-full max-w-md rounded-xl bg-crisp-white border border-light-outline-variant p-6 md:p-8 shadow-xl flex flex-col gap-5">

      <div class="flex flex-col gap-3">
        <span class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-teal-tint text-light-primary">
          <span class="material-symbols-outlined text-headline-md" aria-hidden="true">mark_email_read</span>
        </span>
        <p class="font-mono text-mono-sm tracking-widest uppercase text-light-primary">Step 2 of 2</p>
        <h1 class="font-display text-headline-lg-mobile md:text-headline-lg text-light-on-surface !mb-0">Check your email</h1>
        <p class="font-body text-body-md text-light-on-surface-variant">
          We sent a {{ $length }}-digit code to <strong class="text-light-on-surface">{{ $email }}</strong>.
          @if ($purpose === 'register') Enter it to finish creating your account. @else Enter it to sign in. @endif
          It expires in {{ $minutes }} minutes.
        </p>
      </div>

      @if (session('ok'))
        <p role="status" class="rounded-lg border border-light-outline-variant bg-teal-tint px-4 py-3 font-body text-body-sm text-teal-ink">{{ session('ok') }}</p>
      @endif

      <form method="POST" action="{{ route('otp.verify') }}" id="otp-form" class="flex flex-col gap-4">
        @csrf
        <div class="flex flex-col gap-1.5">
          <label for="otp-code" class="font-label text-label-sm text-light-on-surface">Verification code</label>
          <input id="otp-code" name="code" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="{{ $length }}"
                 autocomplete="one-time-code" autofocus required placeholder="{{ str_repeat('•', $length) }}"
                 class="w-full text-center font-mono text-mono-lg tracking-[0.5em] pl-[0.5em] py-3 rounded-DEFAULT border-light-outline-variant bg-snow-white text-teal-ink placeholder:text-light-outline-variant focus:border-light-primary focus:ring-light-primary">
          @error('code')<p role="alert" class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="w-full py-2.5 px-4 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-teal-ink transition-colors duration-state-change">
          {{ $purpose === 'register' ? 'Verify & create account' : 'Verify & sign in' }}
        </button>
      </form>

      <div class="flex items-center justify-between gap-3 border-t border-hairline pt-4 font-body text-body-sm">
        <form method="POST" action="{{ route('otp.resend') }}">
          @csrf
          <button type="submit" id="resend-btn" data-seconds="{{ $cooldown }}" class="text-light-primary font-medium hover:underline disabled:text-light-outline disabled:no-underline disabled:cursor-not-allowed">Resend code</button>
        </form>
        <form method="POST" action="{{ route('otp.cancel') }}">
          @csrf
          <button type="submit" class="text-light-on-surface-variant hover:underline">{{ $purpose === 'register' ? 'Change details' : 'Use a different account' }}</button>
        </form>
      </div>
      <p class="font-body text-body-sm text-light-outline -mt-2">Can't find it? Check your spam folder.</p>
      @include('pages.partials.contact-info', ['variant' => 'compact'])
    </div>
  </main>
</div>
@endsection

@push('scripts')
<script>
  (function () {
    var input = document.getElementById('otp-code');
    var form = document.getElementById('otp-form');
    var btn = document.getElementById('resend-btn');
    var len = {{ (int) $length }};

    // Digits only; submit by itself once the last digit is in (also works with autofill from the email app).
    // Only ever submits once, so a second Enter/click cannot trigger a 419 after the session is renewed.
    var sent = false;
    function submitOnce() {
      if (sent) return false;
      sent = true;
      form.querySelector('button[type=submit]').disabled = true;
      return true;
    }
    form.addEventListener('submit', function (e) { if (!submitOnce()) e.preventDefault(); });
    input.addEventListener('input', function () {
      input.value = input.value.replace(/\D/g, '').slice(0, len);
      if (input.value.length === len && submitOnce()) form.submit();
    });

    // Coming back with the Back button shows a stale page with an old token: reload it.
    window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });

    // Resend countdown.
    var left = parseInt(btn.dataset.seconds, 10) || 0;
    function tick() {
      if (left > 0) {
        btn.disabled = true;
        btn.textContent = 'Resend code in ' + left + 's';
        left--;
        setTimeout(tick, 1000);
      } else {
        btn.disabled = false;
        btn.textContent = 'Resend code';
      }
    }
    tick();
  })();
</script>
@endpush
