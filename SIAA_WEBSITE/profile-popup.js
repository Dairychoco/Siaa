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

  // -------------------------------------------------------
  // Real-time Customer Notifications & Order Tracking Popup
  // -------------------------------------------------------
  const notifModal = document.getElementById('custNotifModal');
  const closeNotifBtn = document.getElementById('closeCustNotif');
  const notifBadge = document.getElementById('custNotifBadge');
  const notifBody = document.getElementById('custNotifBody');
  const markReadBtn = document.getElementById('markCustNotifRead');

  if (notifModal) {
    if (notifModal.parentElement !== document.body) {
      document.body.appendChild(notifModal);
    }

    const STATUS_STEPS = ['Order Received', 'Processing', 'Ready for Delivery', 'Completed'];

    function esc(s) {
      return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function fmtTs(ts) {
      if (typeof window.r88FormatRelativeTime === 'function') {
        return window.r88FormatRelativeTime(ts);
      }
      return '';
    }

    function renderNotifs(data) {
      if (notifBadge) {
        const u = Number(data.unread || 0);
        notifBadge.textContent = u > 9 ? '9+' : String(u);
        notifBadge.hidden = u <= 0;
      }

      if (!notifBody) return;
      const orders = data.orders || [];
      const inqs = data.inquiries || [];

      if (orders.length === 0 && inqs.length === 0) {
        notifBody.innerHTML = '<p class="pm-empty">No order updates or inquiries yet. Place an order to track it live here.</p>';
        return;
      }

      let html = '';
      if (orders.length > 0) {
        html += '<div class="pm-section-head"><h3>Order Tracking</h3><a href="r88_order.php">Place Order ↗</a></div>';
        orders.forEach((ord) => {
          const stepIdx = Math.max(0, STATUS_STEPS.indexOf(ord.status));
          const isDone = ord.status === 'Completed';
          let bars = '';
          for (let i = 0; i < 4; i++) {
            bars += '<span class="track-step' + (i <= stepIdx ? ' done' : '') + '"></span>';
          }
          html +=
            '<article class="track-card' + (ord.unread ? ' is-unread' : '') + '">' +
              '<div class="track-head">' +
                '<span class="pm-badge">' + esc(ord.orderID) + '</span>' +
                '<span class="track-status' + (isDone ? ' done' : '') + '">' + esc(ord.status) + '</span>' +
              '</div>' +
              '<p class="track-summary">' + esc(ord.summary) + '</p>' +
              '<div class="track-progress" aria-label="Order progress">' + bars + '</div>' +
              '<div class="track-foot">' +
                '<span data-live-ts="' + ord.ts + '">' + esc(fmtTs(ord.ts)) + '</span>' +
                '<span>' + esc(ord.dateLabel) + '</span>' +
              '</div>' +
            '</article>';
        });
      }

      if (inqs.length > 0) {
        html += '<div class="pm-section-head" style="margin-top:6px;"><h3>Your Inquiries</h3><a href="r88_contact.php">Contact Us ↗</a></div>';
        inqs.forEach((iq) => {
          html +=
            '<article class="track-card' + (iq.unread ? ' is-unread' : '') + '">' +
              '<div class="track-head">' +
                '<span class="pm-badge neutral">' + esc(iq.ref) + ' &middot; ' + esc(iq.channel) + '</span>' +
                '<span style="font-size:11px;color:#687178;" data-live-ts="' + iq.ts + '">' + esc(fmtTs(iq.ts)) + '</span>' +
              '</div>' +
              '<p class="track-summary"><strong>' + esc(iq.topic) + '</strong><br><span style="color:#687178;font-size:12px;">' + esc(iq.preview) + '</span></p>' +
            '</article>';
        });
      }

      notifBody.innerHTML = html;
      if (typeof window.r88RefreshTimestamps === 'function') {
        window.r88RefreshTimestamps();
      }
    }

    async function fetchCustomerNotifs() {
      try {
        const res = await fetch('r88_notifications_api.php', { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        if (data && data.ok) renderNotifs(data);
      } catch (e) {}
    }

    function openNotifModal() {
      notifModal.hidden = false;
      notifModal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
      requestAnimationFrame(() => notifModal.classList.add('active'));
      fetchCustomerNotifs();
    }

    function closeNotifModal() {
      notifModal.classList.remove('active');
      document.body.style.overflow = '';
      setTimeout(() => {
        if (!notifModal.classList.contains('active')) {
          notifModal.hidden = true;
          notifModal.style.display = 'none';
        }
      }, 220);
    }

    document.addEventListener('click', (e) => {
      const trig = e.target.closest('[data-notif-open]');
      if (!trig) return;
      e.preventDefault();
      openNotifModal();
    });

    if (closeNotifBtn) closeNotifBtn.addEventListener('click', closeNotifModal);
    notifModal.addEventListener('click', (e) => { if (e.target === notifModal) closeNotifModal(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !notifModal.hidden) closeNotifModal(); });

    if (markReadBtn) {
      markReadBtn.addEventListener('click', async () => {
        const fd = new FormData();
        fd.append('action', 'mark_seen');
        fd.append('csrf', markReadBtn.getAttribute('data-csrf') || '');
        try {
          await fetch('r88_notifications_api.php', { method: 'POST', body: fd });
          fetchCustomerNotifs();
        } catch (e) {}
      });
    }

    fetchCustomerNotifs();
    setInterval(fetchCustomerNotifs, 15000);
  }
})();
