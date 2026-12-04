    (function () {
      // Live WIB Clock
      const clockEl = document.getElementById('live-clock-wib');
      if (clockEl) {
        let secs = 8, mins = 22, hrs = 14;
        setInterval(function () {
          secs += 1;
          if (secs >= 60) { secs = 0; mins += 1; }
          if (mins >= 60) { mins = 0; hrs = (hrs + 1) % 24; }
          clockEl.textContent = `${String(hrs).padStart(2, '0')}:${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        }, 1000);
      }

      // Interactive Smart Alert Toggles
      document.querySelectorAll('.alert-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const isChecked = btn.getAttribute('aria-checked') === 'true';
          const next = !isChecked;
          btn.setAttribute('aria-checked', String(next));
          const knob = btn.querySelector('.toggle-knob');
          if (next) {
            btn.classList.remove('bg-hairline');
            btn.classList.add('bg-light-primary');
            knob.classList.remove('translate-x-0.5');
            knob.classList.add('translate-x-5');
          } else {
            btn.classList.remove('bg-light-primary');
            btn.classList.add('bg-hairline');
            knob.classList.remove('translate-x-5');
            knob.classList.add('translate-x-0.5');
          }
        });
      });

      // Receipt Preview Modal
      const receiptModal = document.getElementById('receipt-modal');
      const openReceiptBtn = document.getElementById('open-receipt-btn');
      const closeReceiptBtn = document.getElementById('close-receipt-modal');
      if (openReceiptBtn && receiptModal) {
        openReceiptBtn.addEventListener('click', function () {
          receiptModal.classList.remove('hidden');
          receiptModal.classList.add('flex');
        });
      }
      if (closeReceiptBtn && receiptModal) {
        closeReceiptBtn.addEventListener('click', function () {
          receiptModal.classList.add('hidden');
          receiptModal.classList.remove('flex');
        });
      }

      // Cancel Booking Modal
      const cancelModal = document.getElementById('cancel-modal');
      const openCancelBtn = document.getElementById('open-cancel-btn');
      const closeCancelBtn = document.getElementById('close-cancel-modal');
      const keepBookingBtn = document.getElementById('keep-booking-btn');
      const confirmCancelBtn = document.getElementById('confirm-cancel-btn');
      const statusEl = document.getElementById('stat-checkin-status');

      function closeCancel() {
        cancelModal.classList.add('hidden');
        cancelModal.classList.remove('flex');
      }
      if (openCancelBtn && cancelModal) {
        openCancelBtn.addEventListener('click', function () {
          cancelModal.classList.remove('hidden');
          cancelModal.classList.add('flex');
        });
      }
      if (closeCancelBtn) closeCancelBtn.addEventListener('click', closeCancel);
      if (keepBookingBtn) keepBookingBtn.addEventListener('click', closeCancel);
      if (confirmCancelBtn) {
        confirmCancelBtn.addEventListener('click', function () {
          if (statusEl) {
            statusEl.textContent = 'Status: Cancelled';
            statusEl.classList.remove('text-soft-mint');
            statusEl.classList.add('text-crimson');
          }
          closeCancel();
        });
      }
    })();
  
