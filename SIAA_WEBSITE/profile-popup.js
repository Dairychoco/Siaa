// R88 Trading — profile-popup.js (In-page Profile Popup Modal + AJAX Change Password)
(function () {
  const modal = document.getElementById('profileModal');
  if (!modal) return;

  // Move modal to document.body so it is never trapped inside a sticky/flex header
  if (modal.parentElement !== document.body) {
    document.body.appendChild(modal);
  }

  const closeBtn = document.getElementById('closeProfileModal');
  const tabs = modal.querySelectorAll('[data-pm-tab]');
  const panels = modal.querySelectorAll('[data-pm-panel]');
  const pwForm = document.getElementById('pmPasswordForm');
  const pwFeedback = document.getElementById('pmPwFeedback');
  const pwSubmit = document.getElementById('pmPwSubmit');
  let lastTrigger = null;

  function openProfile(trigger) {
    lastTrigger = trigger || document.activeElement;
    modal.hidden = false;
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => modal.classList.add('active'));
  }

  function closeProfile() {
    modal.classList.remove('active');
    document.body.style.overflow = '';
    setTimeout(() => {
      if (!modal.classList.contains('active')) {
        modal.hidden = true;
        modal.style.display = 'none';
      }
    }, 220);
    if (lastTrigger && typeof lastTrigger.focus === 'function') {
      lastTrigger.focus();
    }
  }

  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-profile-open]');
    if (!trigger) return;
    e.preventDefault();
    openProfile(trigger);
  });

  if (closeBtn) closeBtn.addEventListener('click', closeProfile);

  modal.addEventListener('click', (e) => {
    if (e.target === modal) closeProfile();
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !modal.hidden) closeProfile();
  });

  tabs.forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.pmTab;
      tabs.forEach((t) => {
        const act = t === btn;
        t.classList.toggle('active', act);
        t.setAttribute('aria-selected', String(act));
      });
      panels.forEach((p) => {
        p.hidden = p.dataset.pmPanel !== target;
      });
    });
  });

  if (pwForm && pwFeedback && pwSubmit) {
    pwForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      pwFeedback.hidden = true;
      pwSubmit.disabled = true;
      pwSubmit.textContent = 'Updating...';

      try {
        const res = await fetch('r88_profile.php', {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body: new FormData(pwForm),
        });
        const data = await res.json();
        pwFeedback.className = 'pm-alert ' + (data.ok ? 'ok' : 'err');
        pwFeedback.textContent = data.msg || (data.ok ? 'Password updated.' : 'Unable to update password.');
        pwFeedback.hidden = false;
        if (data.ok) pwForm.reset();
      } catch (err) {
        pwFeedback.className = 'pm-alert err';
        pwFeedback.textContent = 'Connection error. Please try again.';
        pwFeedback.hidden = false;
      }

      pwSubmit.disabled = false;
      pwSubmit.textContent = 'Update Password';
    });
  }
})();
