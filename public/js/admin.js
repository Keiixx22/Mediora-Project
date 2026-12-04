    (function () {
      // Light / Dark Theme Switcher
      const lightBtn = document.getElementById('theme-light-btn');
      const darkBtn = document.getElementById('theme-dark-btn');
      function setTheme(dark) {
        document.body.classList.toggle('theme-dark', dark);
        lightBtn.setAttribute('aria-pressed', String(!dark));
        darkBtn.setAttribute('aria-pressed', String(dark));
        if (dark) {
          darkBtn.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full adm-cta font-label text-label-sm transition-colors duration-state-change';
          lightBtn.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full adm-muted font-label text-label-sm transition-colors duration-state-change';
        } else {
          lightBtn.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full adm-cta font-label text-label-sm transition-colors duration-state-change';
          darkBtn.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full adm-muted font-label text-label-sm transition-colors duration-state-change';
        }
      }
      lightBtn?.addEventListener('click', () => setTheme(false));
      darkBtn?.addEventListener('click', () => setTheme(true));

      // Clinic Wireframe Heatmap
      const tipEl = document.getElementById('light-hm-tooltip');
      document.querySelectorAll('.light-hm-spot').forEach(function (spot) {
        spot.addEventListener('click', function () {
          if (tipEl) tipEl.textContent = spot.dataset.tip;
        });
      });

      // Selectable Top Departments
      document.querySelectorAll('.light-dept-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          document.querySelectorAll('.light-dept-btn').forEach(function (b) {
            const sel = b === btn;
            b.setAttribute('aria-pressed', String(sel));
            b.classList.toggle('border-light-primary', sel);
            b.classList.toggle('adm-border', !sel);
          });
        });
      });

      // Table Filtering
      const searchInput = document.getElementById('report-search-input');
      const docSelect = document.getElementById('rep-doctor-select');
      const tabs = document.querySelectorAll('.rep-tab');
      const tbody = document.getElementById('rep-billing-tbody');
      let activeStatus = 'All';

      function filterRows() {
        const q = (searchInput.value || '').trim().toLowerCase();
        const doc = docSelect.value;
        tbody.querySelectorAll('.rep-row').forEach(function (row) {
          const okS = activeStatus === 'All' || row.dataset.status === activeStatus;
          const okD = doc === 'All' || row.dataset.doctor === doc;
          const okQ = !q || row.textContent.toLowerCase().includes(q);
          row.classList.toggle('hidden', !(okS && okD && okQ));
        });
      }

      tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
          activeStatus = tab.dataset.status;
          tabs.forEach(function (t) {
            const sel = t === tab;
            t.setAttribute('aria-pressed', String(sel));
            t.className = sel
              ? 'rep-tab px-3 py-1 rounded-full adm-cta font-label text-label-sm'
              : 'rep-tab px-3 py-1 rounded-full adm-panel border adm-border adm-muted font-label text-label-sm';
          });
          filterRows();
        });
      });
      searchInput?.addEventListener('input', filterRows);
      docSelect?.addEventListener('change', filterRows);

      // Modal Helpers
      const modal = document.getElementById('rep-modal');
      const modalTitle = document.getElementById('rep-modal-title');
      const modalBody = document.getElementById('rep-modal-body');
      function openModal(title, html) {
        modalTitle.textContent = title;
        modalBody.innerHTML = html;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
      }
      document.getElementById('close-rep-modal')?.addEventListener('click', function () {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
      });
      document.getElementById('open-walkin-report-btn')?.addEventListener('click', function () {
        openModal('Register Walk-in', '<div>TICKET: W-008</div><div>STATUS: READY TO ASSIGN</div>');
      });
      document.getElementById('light-export-csv')?.addEventListener('click', function () {
        openModal('Weekly Report CSV', '<div>week,patients,completion,wait,revenue</div><div>W49,342,89%,32m,51.3M</div>');
      });
      document.getElementById('light-share-btn')?.addEventListener('click', function () {
        openModal('Share Report', '<div>URL: mediora.hospital/ops/week-49</div>');
      });

      tbody.addEventListener('click', function (e) {
        const cashBtn = e.target.closest('.rep-cash-btn');
        if (cashBtn) {
          const row = cashBtn.closest('.rep-row');
          row.dataset.status = 'Paid';
          row.querySelector('td:nth-child(5)').innerHTML = '<span class="inline-flex items-center gap-2 font-label text-label-sm adm-emerald"><span class="w-1.5 h-1.5 rounded-full adm-bg-emerald"></span>Paid</span>';
          cashBtn.remove();
          filterRows();
        }
        const pdfBtn = e.target.closest('.rep-pdf-btn');
        if (pdfBtn) {
          const row = pdfBtn.closest('.rep-row');
          const cells = row.querySelectorAll('td');
          openModal('Invoice Preview', `<div>TICKET: ${cells[0].textContent}</div><div>PATIENT: ${cells[1].textContent}</div><div>DOCTOR: ${cells[2].textContent}</div><div>FEE: ${cells[3].textContent}</div>`);
        }
      });
    })();
  
