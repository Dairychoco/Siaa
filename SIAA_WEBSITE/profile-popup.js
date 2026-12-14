// R88 Trading — profile-popup.js (Profile Modal + TikTok Shop-Style My Orders + Live Notifications)
(function () {
  function initR88AccountPopups() {
    const modal = document.getElementById('profileModal');
    const notifModal = document.getElementById('custNotifModal');
    if (!modal && !notifModal) return;

    // Move modals to document.body so they are never trapped inside a sticky/flex header
    if (modal && modal.parentElement !== document.body) {
      document.body.appendChild(modal);
    }
    if (notifModal && notifModal.parentElement !== document.body) {
      document.body.appendChild(notifModal);
    }

    const closeBtn = document.getElementById('closeProfileModal');
    const tabs = modal ? modal.querySelectorAll('[data-pm-tab]') : [];
    const panels = modal ? modal.querySelectorAll('[data-pm-panel]') : [];
    const pwForm = document.getElementById('pmPasswordForm');
    const pwFeedback = document.getElementById('pmPwFeedback');
    const pwSubmit = document.getElementById('pmPwSubmit');

    const ordersListEl = document.getElementById('pmOrdersList');
    const ordersAllPill = document.getElementById('pmOrdersAllPill');
    const ordersTabBadge = document.getElementById('pmOrdersTabBadge');
    const statOrdersEl = document.getElementById('pmStatOrders');
    const statUnitsEl = document.getElementById('pmStatUnits');
    const statInqsEl = document.getElementById('pmStatInqs');
    const recentInqsWrap = document.getElementById('pmRecentInqsWrap');

    const closeNotifBtn = document.getElementById('closeCustNotif');
    const notifBadge = document.getElementById('custNotifBadge');
    const notifBody = document.getElementById('custNotifBody');
    const markReadBtn = document.getElementById('markCustNotifRead');

    const STATUS_STEPS = ['Order Received', 'Processing', 'To Receive', 'Completed'];
    let lastTrigger = null;
    let currentOrderFilter = 'All';
    let latestAccountData = null;

    function esc(s) {
      return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function fmtTs(ts) {
      if (typeof window.r88FormatRelativeTime === 'function') {
        return window.r88FormatRelativeTime(ts);
      }
      return '';
    }

    function normalizeStatus(st) {
      if (st === 'Ready for Delivery' || st === 'To Receive') return 'To Receive';
      if (st === 'Processing') return 'Processing';
      if (st === 'Completed') return 'Completed';
      return 'Order Received';
    }

    async function markOrdersSeen() {
      if (ordersTabBadge) {
        ordersTabBadge.textContent = '0';
        ordersTabBadge.hidden = true;
      }
      const fd = new FormData();
      fd.append('action', 'mark_orders_seen');
      try {
        await fetch('r88_notifications_api.php', { method: 'POST', body: fd });
      } catch (e) {}
    }

    async function markNotifsSeen() {
      if (notifBadge) {
        notifBadge.textContent = '0';
        notifBadge.hidden = true;
      }
      const fd = new FormData();
      fd.append('action', 'mark_seen');
      try {
        await fetch('r88_notifications_api.php', { method: 'POST', body: fd });
      } catch (e) {}
    }

    function switchTab(target) {
      tabs.forEach((t) => {
        const act = t.dataset.pmTab === target;
        t.classList.toggle('active', act);
        t.setAttribute('aria-selected', String(act));
      });
      panels.forEach((p) => {
        p.hidden = p.dataset.pmPanel !== target;
      });
      if (target === 'orders') {
        markOrdersSeen();
      }
    }

    function buildOrderCardHtml(ord) {
      const st = normalizeStatus(ord.status);
      const stepIdx = Math.max(0, STATUS_STEPS.indexOf(st));
      const isDone = st === 'Completed';
      let bars = '';
      for (let i = 0; i < 4; i++) {
        bars += '<span class="track-step' + (i <= stepIdx ? ' done' : '') + '"></span>';
      }
      return (
        '<article class="track-card' + (ord.unread ? ' is-unread' : '') + '" data-status="' + esc(st) + '">' +
          '<div class="track-head">' +
            '<span class="pm-badge">' + esc(ord.orderID) + '</span>' +
            '<span class="track-status' + (isDone ? ' done' : '') + '">' + esc(st) + '</span>' +
          '</div>' +
          '<p class="track-summary">' + esc(ord.summary) + '</p>' +
          '<div class="track-progress" aria-label="Order progress">' + bars + '</div>' +
          '<div class="track-meta-row">' +
            '<span class="track-pay-pill">' + esc(ord.paymentMethod || 'Cash on Delivery') + '</span>' +
            '<strong class="track-total">' + esc(ord.totalLabel || 'Quote on review') + '</strong>' +
          '</div>' +
          '<div class="track-foot">' +
            '<span data-live-ts="' + (ord.ts || 0) + '">' + esc(fmtTs(ord.ts)) + '</span>' +
            '<span>' + esc(ord.dateLabel) + '</span>' +
          '</div>' +
        '</article>'
      );
    }

    function setOrderFilter(statusFilter) {
      currentOrderFilter = statusFilter || 'All';

      if (modal) {
        const barBtns = modal.querySelectorAll('#pmOrdersStatusBar [data-order-filter]');
        barBtns.forEach((b) => {
          b.classList.toggle('active', b.dataset.orderFilter === currentOrderFilter);
        });
      }
      if (ordersAllPill) {
        ordersAllPill.classList.toggle('active', currentOrderFilter === 'All');
      }

      if (latestAccountData) {
        renderProfileData(latestAccountData);
        return;
      }

      if (ordersListEl) {
        const cards = ordersListEl.querySelectorAll('.track-card');
        let shown = 0;
        cards.forEach((c) => {
          const match = currentOrderFilter === 'All' || c.dataset.status === currentOrderFilter;
          c.hidden = !match;
          if (match) shown++;
        });
        const existingEmpty = ordersListEl.querySelector('.tt-filter-empty');
        if (existingEmpty) existingEmpty.remove();
        if (cards.length > 0 && shown === 0) {
          const p = document.createElement('p');
          p.className = 'pm-empty tt-filter-empty';
          p.textContent = 'No orders in "' + currentOrderFilter + '" right now.';
          ordersListEl.appendChild(p);
        }
      }
    }

    function renderProfileData(data) {
      const orders = data.orders || [];
      const inqs = data.inquiries || [];
      const counts = data.statusCounts || {};

      if (statOrdersEl) statOrdersEl.textContent = String(orders.length);
      if (statUnitsEl) statUnitsEl.textContent = Number(data.totalUnits || 0).toLocaleString();
      if (statInqsEl) statInqsEl.textContent = String(Number(data.inquiryCount ?? inqs.length));

      // Update My Orders tab badge ONLY for unviewed order updates
      const isOrdersTabOpen = modal && !modal.hidden && modal.querySelector('[data-pm-tab="orders"].active');
      const unviewedOrders = isOrdersTabOpen ? 0 : Number(data.ordersUnread || 0);
      if (ordersTabBadge) {
        ordersTabBadge.textContent = unviewedOrders > 99 ? '99+' : String(unviewedOrders);
        ordersTabBadge.hidden = unviewedOrders <= 0;
      }

      if (modal) {
        modal.querySelectorAll('[data-tt-count]').forEach((badge) => {
          const key = badge.getAttribute('data-tt-count');
          const val = Number(counts[key] || 0);
          badge.textContent = val > 99 ? '99+' : String(val);
          badge.hidden = val <= 0;
        });
      }

      // Auto-update Recent Inquiries list in Overview
      if (recentInqsWrap) {
        if (inqs.length === 0) {
          recentInqsWrap.innerHTML = '<p class="pm-empty">No inquiries sent from this email yet.</p>';
        } else {
          recentInqsWrap.innerHTML =
            '<ul class="pm-list">' +
            inqs.slice(0, 5).map((iq) =>
              '<li>' +
                '<span class="pm-badge neutral">' + esc(iq.ref) + '</span>' +
                '<span class="pm-item-text">' + esc(iq.topic) + '</span>' +
                '<span class="pm-item-date" data-live-ts="' + (iq.ts || 0) + '">' + esc(fmtTs(iq.ts) || iq.shortDate || '') + '</span>' +
              '</li>'
            ).join('') +
            '</ul>';
        }
      }

      if (ordersListEl) {
        const filtered = currentOrderFilter === 'All'
          ? orders
          : orders.filter((o) => normalizeStatus(o.status) === currentOrderFilter);

        if (orders.length === 0) {
          ordersListEl.innerHTML = '<p class="pm-empty">You haven\'t placed any orders yet. Tap <strong>+ Place New Order</strong> to get started.</p>';
        } else if (filtered.length === 0) {
          ordersListEl.innerHTML = '<p class="pm-empty">No orders in <strong>' + esc(currentOrderFilter) + '</strong> right now.</p>';
        } else {
          ordersListEl.innerHTML = filtered.map(buildOrderCardHtml).join('');
        }
      }

      if (typeof window.r88RefreshTimestamps === 'function') {
        window.r88RefreshTimestamps();
      }
    }

    function renderNotifs(data) {
      const isNotifOpen = notifModal && !notifModal.hidden;
      if (notifBadge) {
        const u = isNotifOpen ? 0 : Number(data.unread || 0);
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
        html +=
          '<div class="pm-section-head">' +
            '<h3>Live Order Updates</h3>' +
            '<button type="button" class="pm-link-btn" data-jump-profile-orders="1">Open My Orders &rsaquo;</button>' +
          '</div>';
        orders.slice(0, 8).forEach((ord) => {
          html += buildOrderCardHtml(ord);
        });
      }

      if (inqs.length > 0) {
        html += '<div class="pm-section-head" style="margin-top:6px;"><h3>Your Inquiries</h3><a href="r88_contact.php">Contact Us ↗</a></div>';
        inqs.slice(0, 5).forEach((iq) => {
          html +=
            '<article class="track-card' + (iq.unread ? ' is-unread' : '') + '">' +
              '<div class="track-head">' +
                '<span class="pm-badge neutral">' + esc(iq.ref) + ' &middot; ' + esc(iq.channel) + '</span>' +
                '<span style="font-size:11px;color:#687178;" data-live-ts="' + (iq.ts || 0) + '">' + esc(fmtTs(iq.ts)) + '</span>' +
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

    async function fetchLiveAccountData() {
      try {
        const res = await fetch('r88_notifications_api.php?t=' + Date.now(), {
          headers: { 'Accept': 'application/json' },
          cache: 'no-store',
        });
        if (!res.ok) return;
        const data = await res.json();
        if (data && data.ok) {
          latestAccountData = data;
          renderProfileData(data);
          renderNotifs(data);
        }
      } catch (e) {}
    }

    function openProfile(trigger, initialTab, initialFilter) {
      if (!modal) return;
      lastTrigger = trigger || document.activeElement;
      if (initialTab) switchTab(initialTab);
      if (initialFilter) setOrderFilter(initialFilter);
      modal.hidden = false;
      modal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
      requestAnimationFrame(() => modal.classList.add('active'));
      fetchLiveAccountData();
    }

    function closeProfile() {
      if (!modal) return;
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

    function openNotifModal() {
      if (!notifModal) return;
      notifModal.hidden = false;
      notifModal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
      requestAnimationFrame(() => notifModal.classList.add('active'));
      markNotifsSeen();
      fetchLiveAccountData();
    }

    function closeNotifModal() {
      if (!notifModal) return;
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
      const profTrig = e.target.closest('[data-profile-open]');
      if (profTrig) {
        e.preventDefault();
        openProfile(profTrig, 'overview');
        return;
      }

      const notifTrig = e.target.closest('[data-notif-open]');
      if (notifTrig) {
        e.preventDefault();
        openNotifModal();
        return;
      }

      const openOrdersTrig = e.target.closest('[data-open-orders-filter]');
      if (openOrdersTrig) {
        e.preventDefault();
        switchTab('orders');
        setOrderFilter(openOrdersTrig.getAttribute('data-open-orders-filter') || 'All');
        return;
      }

      const filterTrig = e.target.closest('[data-order-filter]');
      if (filterTrig) {
        e.preventDefault();
        setOrderFilter(filterTrig.getAttribute('data-order-filter') || 'All');
        return;
      }

      const jumpTrig = e.target.closest('[data-jump-profile-orders]');
      if (jumpTrig) {
        e.preventDefault();
        closeNotifModal();
        setTimeout(() => openProfile(null, 'orders', 'All'), 160);
      }
    });

    if (closeBtn) closeBtn.addEventListener('click', closeProfile);
    if (modal) modal.addEventListener('click', (e) => { if (e.target === modal) closeProfile(); });

    if (closeNotifBtn) closeNotifBtn.addEventListener('click', closeNotifModal);
    if (notifModal) {
      notifModal.addEventListener('click', (e) => { if (e.target === notifModal) closeNotifModal(); });
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        if (modal && !modal.hidden) closeProfile();
        if (notifModal && !notifModal.hidden) closeNotifModal();
      }
    });

    tabs.forEach((btn) => {
      btn.addEventListener('click', () => {
        switchTab(btn.dataset.pmTab);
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

    if (markReadBtn) {
      markReadBtn.addEventListener('click', async () => {
        await markNotifsSeen();
        fetchLiveAccountData();
      });
    }

    fetchLiveAccountData();
    setInterval(fetchLiveAccountData, 6000);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initR88AccountPopups);
  } else {
    initR88AccountPopups();
  }
})();
