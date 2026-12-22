/**
 * ============================================================
 * EduCore SMS - Main Frontend JavaScript
 * ============================================================
 * Handles responsive sidebar drawer, delete confirmation modal,
 * auto-dismissing flash alerts, attendance quick actions,
 * live grade calculation preview, and form validation.
 */

document.addEventListener('DOMContentLoaded', () => {
  /* 1. Responsive Sidebar Toggle */
  const sidebar = document.getElementById('appSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const toggleBtn = document.getElementById('sidebarToggle');

  function closeSidebar() {
    if (sidebar) sidebar.classList.remove('open');
    if (backdrop) backdrop.classList.remove('show');
  }

  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', () => {
      sidebar.classList.toggle('open');
      if (backdrop) backdrop.classList.toggle('show');
    });
  }
  if (backdrop) {
    backdrop.addEventListener('click', closeSidebar);
  }

  /* 2. Global Delete Confirmation Modal (POST + CSRF safe) */
  const deleteModalEl = document.getElementById('globalDeleteModal');
  if (deleteModalEl && typeof bootstrap !== 'undefined') {
    const deleteModal = new bootstrap.Modal(deleteModalEl);
    const deleteForm = document.getElementById('globalDeleteForm');
    const deleteIdInput = document.getElementById('globalDeleteId');
    const deleteMessage = document.getElementById('globalDeleteMessage');
    const deleteTitle = document.getElementById('globalDeleteTitle');

    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-delete-url]');
      if (!btn) return;
      e.preventDefault();
      if (deleteForm) deleteForm.action = btn.getAttribute('data-delete-url');
      if (deleteIdInput) deleteIdInput.value = btn.getAttribute('data-delete-id') || '';
      if (deleteTitle) deleteTitle.textContent = btn.getAttribute('data-delete-title') || 'Confirm Deletion';
      if (deleteMessage) {
        deleteMessage.textContent =
          btn.getAttribute('data-delete-message') ||
          'Are you sure you want to permanently delete this record? This action cannot be undone.';
      }
      deleteModal.show();
    });
  }

  /* 3. Auto-dismiss flash alerts after 5 seconds */
  document.querySelectorAll('.alert-auto-dismiss').forEach((alertEl) => {
    setTimeout(() => {
      if (typeof bootstrap !== 'undefined') {
        const inst = bootstrap.Alert.getOrCreateInstance(alertEl);
        inst.close();
      } else {
        alertEl.remove();
      }
    }, 5500);
  });

  /* 4. Live Image Preview on Photo Upload */
  document.querySelectorAll('[data-preview-target]').forEach((input) => {
    input.addEventListener('change', (e) => {
      const file = e.target.files && e.target.files[0];
      const target = document.querySelector(input.getAttribute('data-preview-target'));
      if (file && target) {
        if (file.size > 2 * 1024 * 1024) {
          alert('Please select an image smaller than 2 MB.');
          input.value = '';
          return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => { target.src = ev.target.result; };
        reader.readAsDataURL(file);
      }
    });
  });

  /* 5. Bulk Attendance Quick Actions ("Mark All Present/Absent") */
  document.querySelectorAll('[data-mark-all]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const status = btn.getAttribute('data-mark-all');
      document.querySelectorAll(`input[type="radio"][value="${status}"]`).forEach((radio) => {
        radio.checked = true;
      });
    });
  });

  /* 6. Live Grade & Percentage Preview on Marks Entry */
  function computeGrade(pct) {
    if (pct >= 90) return { grade: 'A+', cls: 'badge-soft-success' };
    if (pct >= 80) return { grade: 'A',  cls: 'badge-soft-success' };
    if (pct >= 70) return { grade: 'B+', cls: 'badge-soft-primary' };
    if (pct >= 60) return { grade: 'B',  cls: 'badge-soft-primary' };
    if (pct >= 50) return { grade: 'C',  cls: 'badge-soft-warning' };
    if (pct >= 40) return { grade: 'D',  cls: 'badge-soft-warning' };
    return { grade: 'F', cls: 'badge-soft-danger' };
  }

  document.querySelectorAll('.mark-input').forEach((input) => {
    const updateRow = () => {
      const row = input.closest('tr');
      if (!row) return;
      const maxMarks = parseFloat(input.getAttribute('data-max') || '100');
      const val = parseFloat(input.value);
      const pctEl = row.querySelector('.live-pct');
      const gradeEl = row.querySelector('.live-grade');
      if (!pctEl || !gradeEl) return;

      if (input.value.trim() === '' || Number.isNaN(val)) {
        pctEl.textContent = '—';
        gradeEl.textContent = '—';
        gradeEl.className = 'badge badge-soft badge-soft-secondary live-grade';
        return;
      }

      const clamped = Math.max(0, Math.min(maxMarks, val));
      const pct = maxMarks > 0 ? (clamped / maxMarks) * 100 : 0;
      const g = computeGrade(pct);
      pctEl.textContent = pct.toFixed(1) + '%';
      gradeEl.textContent = g.grade;
      gradeEl.className = 'badge badge-soft ' + g.cls + ' live-grade';
    };

    input.addEventListener('input', updateRow);
    updateRow();
  });

  /* 7. Bootstrap Client-Side Form Validation */
  document.querySelectorAll('.needs-validation').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add('was-validated');
    });
  });

  /* 8. Demo Credential Quick Fill on Login Page */
  document.querySelectorAll('[data-demo-email]').forEach((chip) => {
    chip.addEventListener('click', () => {
      const emailInput = document.getElementById('loginEmail');
      const passInput = document.getElementById('loginPassword');
      if (emailInput) emailInput.value = chip.getAttribute('data-demo-email');
      if (passInput) passInput.value = chip.getAttribute('data-demo-pass');
    });
  });

  /* 9. Password Visibility Toggle */
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = document.querySelector(btn.getAttribute('data-toggle-password'));
      const icon = btn.querySelector('i');
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      if (icon) {
        icon.classList.toggle('bi-eye', !show);
        icon.classList.toggle('bi-eye-slash', show);
      }
    });
  });
});
