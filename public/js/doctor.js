    (function () {
      // Elapsed Session Timer
      let elapsedSeconds = 8 * 60 + 42;
      const timerEl = document.getElementById('session-timer');
      setInterval(function () {
        elapsedSeconds += 1;
        const m = Math.floor(elapsedSeconds / 60);
        const s = elapsedSeconds % 60;
        if (timerEl) timerEl.textContent = `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
      }, 1000);

      // Duty Toggle
      const dutyBtn = document.getElementById('duty-toggle-btn');
      const dutyLabel = document.getElementById('duty-label');
      const dutyDot = document.getElementById('duty-dot');
      if (dutyBtn) {
        dutyBtn.addEventListener('click', function () {
          const onDuty = dutyBtn.getAttribute('aria-pressed') === 'true';
          const next = !onDuty;
          dutyBtn.setAttribute('aria-pressed', String(next));
          if (next) {
            dutyLabel.textContent = 'On Duty';
            dutyBtn.className = 'inline-flex items-center justify-center gap-2 px-4 py-2 rounded-full bg-teal-tint text-teal-ink border border-light-outline-variant font-label text-label-sm transition-colors duration-state-change hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary';
            dutyDot.className = 'w-2 h-2 rounded-full bg-soft-mint animate-mint-pulse';
          } else {
            dutyLabel.textContent = 'Unavailable';
            dutyBtn.className = 'inline-flex items-center justify-center gap-2 px-4 py-2 rounded-full bg-warm-sand text-light-on-surface-variant border border-hairline font-label text-label-sm transition-colors duration-state-change hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary';
            dutyDot.className = 'w-2 h-2 rounded-full bg-light-outline';
          }
        });
      }

      // Queue Advancement Logic
      let completedCount = 4;
      const totalCount = 7;
      const activeCodeEl = document.getElementById('active-code');
      const activePatientEl = document.getElementById('active-patient');
      const activeNotesEl = document.getElementById('active-notes');
      const capacityLabelEl = document.getElementById('capacity-label');
      const capacityBarEl = document.getElementById('capacity-bar');
      const upNextListEl = document.getElementById('up-next-list');
      const upNextTitleEl = document.getElementById('up-next-title');
      const emptyMsgEl = document.getElementById('queue-empty-msg');

      function updateCounts() {
        const remaining = upNextListEl.querySelectorAll('.queue-row').length;
        upNextTitleEl.textContent = `Up Next (${String(remaining).padStart(2, '0')} Remaining)`;
        if (remaining === 0) emptyMsgEl.classList.remove('hidden');
        capacityLabelEl.textContent = `${String(completedCount).padStart(2, '0')} / ${String(totalCount).padStart(2, '0')} COMPLETED`;
        capacityBarEl.style.width = `${Math.round((completedCount / totalCount) * 100)}%`;
      }

      function callRow(row, markCompleted) {
        if (markCompleted && completedCount < totalCount) completedCount += 1;
        if (!row) {
          activeCodeEl.textContent = 'DONE';
          activePatientEl.textContent = 'Shift Complete';
          activeNotesEl.textContent = 'No remaining patients in today’s queue.';
          updateCounts();
          return;
        }
        activeCodeEl.textContent = row.dataset.code;
        activePatientEl.textContent = row.dataset.name;
        activeNotesEl.textContent = row.dataset.note;
        elapsedSeconds = 0;
        if (timerEl) timerEl.textContent = '00:00';
        row.remove();
        updateCounts();
      }

      const markDoneBtn = document.getElementById('mark-done-btn');
      const skipBtn = document.getElementById('skip-btn');

      if (markDoneBtn) {
        markDoneBtn.addEventListener('click', function () {
          const nextRow = upNextListEl.querySelector('.queue-row');
          callRow(nextRow, true);
        });
      }
      if (skipBtn) {
        skipBtn.addEventListener('click', function () {
          const nextRow = upNextListEl.querySelector('.queue-row');
          callRow(nextRow, false);
        });
      }

      document.querySelectorAll('.call-row-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const row = btn.closest('.queue-row');
          callRow(row, true);
        });
      });

      document.addEventListener('keydown', function (e) {
        if (e.code === 'Space' && document.activeElement.tagName !== 'BUTTON') {
          e.preventDefault();
          const nextRow = upNextListEl.querySelector('.queue-row');
          callRow(nextRow, true);
        }
      });
    })();
  
