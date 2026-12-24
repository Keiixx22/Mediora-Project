@if (! $errors->register->any() && ! $errors->login->any() && ! request()->has('login'))
  <div id="mediora-preloader" hidden aria-hidden="true">
    <div class="preloader-inner">
      <div class="preloader-brand">
        <span class="preloader-word">Mediora</span>
      </div>
      <svg class="preloader-pulse" viewBox="0 0 240 32" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M2 17h42l9-8 11 8h26l12 9 14-23 16 25 12-11h26c9 0 11-8 20-8s11 8 22 8h28"/>
      </svg>
      <div class="preloader-track"><span class="preloader-fill"></span></div>
      <p class="preloader-label">Preparing your visit</p>
    </div>
  </div>
  <script>
    (function () {
      var intro = document.getElementById('mediora-preloader');
      if (!intro) return;
      try {
        var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!reduced && !sessionStorage.getItem('mediora.splashSeen') && !location.hash) {
          sessionStorage.setItem('mediora.splashSeen', '1');
          intro.hidden = false;
          // Safety net if the GSAP bundle never boots: CSS fades it out, then drop the node.
          setTimeout(function () { if (intro.isConnected) intro.remove(); }, 4800);
          return;
        }
      } catch (e) {}
      intro.remove();
    })();
  </script>
@endif
