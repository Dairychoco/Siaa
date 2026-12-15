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
    const settingsForm = document.getElementById('pmSettingsForm');
    const settingsFeedback = document.getElementById('pmSettingsFeedback');
    const settingsSubmit = document.getElementById('pmSettingsSubmit');
    const sendCodeBtn = document.getElementById('pmSendCodeBtn');
    const resendHintEl = document.getElementById('pmResendHint');
    const verifyCodeWrap = document.getElementById('pmVerifyCodeWrap');
    const verifyCodeInput = document.getElementById('pmVerifyCode');
    const editEmailEl = document.getElementById('pmEditEmail');
    const emailVerifiedTag = document.getElementById('pmEmailVerifiedTag');
    const profileHeadingEl = document.getElementById('profileModalEmail');
    let resendInterval = null;

    function startResendCountdown(seconds) {
      if (!sendCodeBtn) return;
      clearInterval(resendInterval);
      let left = Math.max(1, Number(seconds || 130));
      sendCodeBtn.disabled = true;
      sendCodeBtn.textContent = 'Resend (' + left + 's)';
      if (resendHintEl) {
        resendHintEl.textContent = 'You can resend code after ' + left + ' seconds.';
        resendHintEl.hidden = false;
      }
      resendInterval = setInterval(() => {
        left--;
        if (left <= 0) {
          clearInterval(resendInterval);
          sendCodeBtn.disabled = false;
          sendCodeBtn.textContent = 'Resend Code';
          if (resendHintEl) resendHintEl.hidden = true;
        } else {
          sendCodeBtn.textContent = 'Resend (' + left + 's)';
          if (resendHintEl) {
            resendHintEl.textContent = 'You can resend code after ' + left + ' seconds.';
          }
        }
      }, 1000);
    }

    if (sendCodeBtn && settingsForm && settingsFeedback) {
      sendCodeBtn.addEventListener('click', async () => {
        settingsFeedback.hidden = true;
        sendCodeBtn.disabled = true;
        sendCodeBtn.textContent = 'Sending...';
        try {
          const fd = new FormData();
          const csrfInput = settingsForm.querySelector('input[name="csrf"]');
          const editUserEl = document.getElementById('pmEditUsername');
          fd.append('csrf', csrfInput ? csrfInput.value : '');
          fd.append('action', 'send_verify_code');
          fd.append('username', editUserEl ? editUserEl.value.trim() : '');
          fd.append('email', editEmailEl ? editEmailEl.value.trim() : '');
          const res = await fetch('r88_profile.php', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd,
          });
          const data = await res.json();
          settingsFeedback.className = 'pm-alert ' + (data.ok ? 'ok' : 'err');
          settingsFeedback.textContent = data.msg || (data.ok ? 'Email verification code sent.' : 'Unable to send code.');
          settingsFeedback.hidden = false;

          if (data.ok) {
            if (verifyCodeWrap) verifyCodeWrap.hidden = false;
            if (verifyCodeInput) verifyCodeInput.focus();
            startResendCountdown(data.retryAfter || 130);
          } else if (data.retryAfter) {
            if (verifyCodeWrap) verifyCodeWrap.hidden = false;
            startResendCountdown(data.retryAfter);
          } else {
            sendCodeBtn.disabled = false;
            sendCodeBtn.textContent = 'Send Email Code';
          }
        } catch (err) {
          settingsFeedback.className = 'pm-alert err';
          settingsFeedback.textContent = 'Connection error. Please try again.';
          settingsFeedback.hidden = false;
          sendCodeBtn.disabled = false;
          sendCodeBtn.textContent = 'Send Email Code';
        }
      });
    }

    if (settingsForm && settingsFeedback && settingsSubmit) {
      settingsForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        settingsFeedback.hidden = true;
        settingsSubmit.disabled = true;
        settingsSubmit.textContent = 'Saving...';
        try {
          const res = await fetch('r88_profile.php', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(settingsForm),
          });
          const data = await res.json();
          settingsFeedback.className = 'pm-alert ' + (data.ok ? 'ok' : 'err');
          settingsFeedback.textContent = data.msg || (data.ok ? 'Account settings saved.' : 'Unable to save changes.');
          settingsFeedback.hidden = false;
          if (data.ok) {
            if (profileHeadingEl && data.username) profileHeadingEl.textContent = data.username;
            if (emailVerifiedTag) {
              emailVerifiedTag.classList.add('is-verified');
              emailVerifiedTag.innerHTML = 'Email Verified &#10003;';
            }
            if (verifyCodeInput) verifyCodeInput.value = '';
            if (verifyCodeWrap) verifyCodeWrap.hidden = true;
            ['pmCurPw', 'pmNewPw', 'pmConPw'].forEach((id) => {
              const el = document.getElementById(id);
              if (el) el.value = '';
            });
          }
        } catch (err) {
          settingsFeedback.className = 'pm-alert err';
          settingsFeedback.textContent = 'Connection error. Please try again.';
          settingsFeedback.hidden = false;
        }
        settingsSubmit.disabled = false;
        settingsSubmit.textContent = 'Save Account Changes';
      });
    }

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
    const bellPop = document.getElementById('bellMessengerPop');

    const STATUS_STEPS = ['Order Received', 'Processing', 'To Receive', 'Completed'];
    let lastTrigger = null;
    let currentOrderFilter = 'All';
    let currentNotifTab = 'orders';
    let latestAccountData = null;
    let knownOrderStatuses = null;
    let bellPopTimer = null;

    function hideBellPopup() {
      if (!bellPop) return;
      bellPop.classList.remove('show');
      setTimeout(() => {
        if (!bellPop.classList.contains('show')) bellPop.hidden = true;
      }, 220);
    }

    function showBellPopup(opts) {
      if (!bellPop) return;
      const title = esc(opts.title || 'Order Update');
      const msgHtml = opts.msgHtml || esc(opts.msg || '');
      const actionLabel = esc(opts.actionLabel || 'Track Order');
      bellPop.innerHTML =
        '<div class="bmp-row">' +
          '<div class="bmp-ic" aria-hidden="true">' +
            '<svg viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg>' +
          '</div>' +
          '<div class="bmp-content">' +
            '<div class="bmp-top">' +
              '<span class="bmp-title">' + title + '</span>' +
              '<button type="button" class="bmp-close" data-bmp-close="1" aria-label="Dismiss notification">&times;</button>' +
            '</div>' +
            '<p class="bmp-msg">' + msgHtml + '</p>' +
            '<div class="bmp-actions">' +
              '<span class="bmp-time">Just now</span>' +
              '<button type="button" class="bmp-btn" data-bmp-track="1">' + actionLabel + '</button>' +
            '</div>' +
          '</div>' +
        '</div>';

      bellPop.hidden = false;
      requestAnimationFrame(() => bellPop.classList.add('show'));
      clearTimeout(bellPopTimer);
      bellPopTimer = setTimeout(hideBellPopup, opts.duration || 10000);
    }

    window.r88ShowBellPopup = showBellPopup;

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

    function buildStarHtml(count) {
      let s = '';
      for (let i = 1; i <= 5; i++) {
        s += '<span class="rate-star-static' + (i <= count ? ' filled' : '') + '">&#9733;</span>';
      }
      return s;
    }

    function buildRatingSection(ord) {
      const st = normalizeStatus(ord.status);
      if (st !== 'Completed') return '';
      const r = Number(ord.rating || 0);
      const rev = String(ord.review || '').trim();
      if (r > 0) {
        return (
          '<div class="rate-box is-rated" data-rate-order="' + ord.id + '">' +
            '<div class="rate-saved-head">' +
              '<span class="rate-saved-stars">' + buildStarHtml(r) + ' <strong>' + r + '/5</strong></span>' +
              '<button type="button" class="pm-link-btn" data-rate-edit="' + ord.id + '">Edit</button>' +
            '</div>' +
            (rev ? '<p class="rate-saved-review">&ldquo;' + esc(rev) + '&rdquo;</p>' : '') +
          '</div>'
        );
      }
      return buildRateFormHtml(ord.id, 0, '');
    }

    function buildRateFormHtml(orderId, initialRating, initialReview) {
      let stars = '';
      for (let i = 1; i <= 5; i++) {
        stars +=
          '<button type="button" class="rate-star' + (i <= initialRating ? ' active' : '') + '" ' +
          'data-rate-pick="' + i + '" aria-label="Rate ' + i + ' star' + (i > 1 ? 's' : '') + '">&#9733;</button>';
      }
      return (
        '<div class="rate-box" data-rate-order="' + orderId + '" data-rate-val="' + initialRating + '">' +
          '<div class="rate-prompt">Rate this completed order</div>' +
          '<div class="rate-stars">' + stars + '</div>' +
          '<div class="rate-form-row">' +
            '<input type="text" class="rate-input" maxlength="400" placeholder="Add a short review (optional)..." value="' + esc(initialReview) + '">' +
            '<button type="button" class="rate-submit" data-rate-submit="' + orderId + '">Submit</button>' +
          '</div>' +
          '<div class="rate-msg" hidden></div>' +
        '</div>'
      );
    }

    function buildOrderCardHtml(ord, includeRating) {
      const st = normalizeStatus(ord.status);
      const stepIdx = Math.max(0, STATUS_STEPS.indexOf(st));
      const isDone = st === 'Completed';
      let bars = '';
      for (let i = 0; i < 4; i++) {
        bars += '<span class="track-step' + (i <= stepIdx ? ' done' : '') + '"></span>';
      }
      const tUrl = ord.trackUrl ? esc(ord.trackUrl) : '';
      return (
        '<article class="track-card' + (ord.unread ? ' is-unread' : '') + (tUrl ? ' is-clickable' : '') + '" data-status="' + esc(st) + '"' + (tUrl ? ' data-track-url="' + tUrl + '"' : '') + '>' +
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
            (tUrl ? '<a href="' + tUrl + '" class="track-open-link">Track Status &rsaquo;</a>' : '<span>' + esc(ord.dateLabel) + '</span>') +
          '</div>' +
          (includeRating ? buildRatingSection(ord) : '') +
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
            inqs.slice(0, 5).map((iq) => {
              const st = iq.status || 'Received';
              const isAcc = st === 'Accommodated';
              return '<li>' +
                '<span class="pm-badge neutral">' + esc(iq.ref) + '</span>' +
                '<span class="pm-item-text">' + esc(iq.topic) + '</span>' +
                '<span class="track-status' + (isAcc ? ' done' : '') + '" style="font-size:9px;padding:2px 6px;">' + esc(st) + '</span>' +
                '<span class="pm-item-date" data-live-ts="' + (iq.ts || 0) + '">' + esc(fmtTs(iq.ts) || iq.shortDate || '') + '</span>' +
              '</li>';
            }).join('') +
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
          // Do not overwrite while the user is actively typing a review
          const activeEl = document.activeElement;
          const typingReview = activeEl && ordersListEl.contains(activeEl) && activeEl.classList.contains('rate-input');
          if (!typingReview) {
            ordersListEl.innerHTML = filtered.map((o) => buildOrderCardHtml(o, true)).join('');
          }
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

      let html = '';
      if (currentNotifTab === 'orders') {
        html +=
          '<div class="pm-section-head">' +
            '<h3>Order Notifications</h3>' +
            '<button type="button" class="pm-link-btn" data-jump-profile-orders="1">Open My Orders &rsaquo;</button>' +
          '</div>';
        if (orders.length === 0) {
          html += '<p class="pm-empty">No order notifications yet. Place an order to receive status updates here.</p>';
        } else {
          orders.slice(0, 10).forEach((ord) => {
            html += buildOrderCardHtml(ord);
          });
        }
      } else {
        html +=
          '<div class="pm-section-head">' +
            '<h3>Notifications</h3>' +
            '<a href="r88_contact.php">Contact Us ↗</a>' +
          '</div>';
        if (inqs.length === 0) {
          html += '<p class="pm-empty">No general notifications or inquiry updates right now.</p>';
        } else {
          inqs.slice(0, 10).forEach((iq) => {
            const st = iq.status || 'Received';
            const isAcc = st === 'Accommodated';
            html +=
              '<article class="track-card' + (iq.unread ? ' is-unread' : '') + '">' +
                '<div class="track-head">' +
                  '<span class="pm-badge neutral">' + esc(iq.ref) + ' &middot; ' + esc(iq.channel) + '</span>' +
                  '<span class="track-status' + (isAcc ? ' done' : '') + '">' + esc(st) + '</span>' +
                '</div>' +
                '<p class="track-summary"><strong>' + esc(iq.topic) + '</strong><br><span style="color:#687178;font-size:12px;">' + esc(iq.preview) + '</span></p>' +
                '<div class="track-foot">' +
                  '<span data-live-ts="' + (iq.ts || 0) + '">' + esc(fmtTs(iq.ts)) + '</span>' +
                  '<span>' + esc(iq.dateLabel) + '</span>' +
                '</div>' +
              '</article>';
          });
        }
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
          // Detect live status changes made by admin and pop up a Messenger-style alert beside the bell
          const incomingOrders = data.orders || [];
          if (knownOrderStatuses !== null) {
            for (let i = 0; i < incomingOrders.length; i++) {
              const o = incomingOrders[i];
              const prev = knownOrderStatuses[o.orderID];
              const next = normalizeStatus(o.status);
              if (prev && prev !== next) {
                showBellPopup({
                  title: 'Order Status Updated',
                  msgHtml: 'Order <strong>' + esc(o.orderID) + '</strong> is now <strong>' + esc(next) + '</strong>.',
                  actionLabel: 'View Order',
                  duration: 9000,
                });
                break;
              }
            }
          }
          knownOrderStatuses = {};
          incomingOrders.forEach((o) => {
            knownOrderStatuses[o.orderID] = normalizeStatus(o.status);
          });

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

      const notifTabBtn = e.target.closest('[data-notif-tab]');
      if (notifTabBtn && notifModal) {
        e.preventDefault();
        currentNotifTab = notifTabBtn.getAttribute('data-notif-tab') || 'orders';
        notifModal.querySelectorAll('[data-notif-tab]').forEach((b) => {
          const act = b === notifTabBtn;
          b.classList.toggle('active', act);
          b.setAttribute('aria-selected', String(act));
        });
        if (latestAccountData) renderNotifs(latestAccountData);
        return;
      }

      const jumpTrig = e.target.closest('[data-jump-profile-orders]');
      if (jumpTrig) {
        e.preventDefault();
        closeNotifModal();
        setTimeout(() => openProfile(null, 'orders', 'All'), 160);
        return;
      }

      if (e.target.closest('[data-bmp-close]')) {
        e.preventDefault();
        hideBellPopup();
        return;
      }

      if (e.target.closest('[data-pm-open-settings]')) {
        e.preventDefault();
        switchTab('settings');
        return;
      }

      if (e.target.closest('[data-pm-back-overview]')) {
        e.preventDefault();
        switchTab('overview');
        return;
      }

      const starBtn = e.target.closest('[data-rate-pick]');
      if (starBtn) {
        e.preventDefault();
        const box = starBtn.closest('.rate-box');
        const val = Number(starBtn.getAttribute('data-rate-pick') || 0);
        if (box && val >= 1 && val <= 5) {
          box.setAttribute('data-rate-val', String(val));
          box.querySelectorAll('[data-rate-pick]').forEach((b) => {
            b.classList.toggle('active', Number(b.getAttribute('data-rate-pick')) <= val);
          });
        }
        return;
      }

      const editRateBtn = e.target.closest('[data-rate-edit]');
      if (editRateBtn) {
        e.preventDefault();
        const oid = Number(editRateBtn.getAttribute('data-rate-edit') || 0);
        const ord = (latestAccountData && latestAccountData.orders || []).find((o) => Number(o.id) === oid);
        const box = editRateBtn.closest('.rate-box');
        if (box && ord) {
          box.outerHTML = buildRateFormHtml(oid, Number(ord.rating || 0), String(ord.review || ''));
        }
        return;
      }

      const submitRateBtn = e.target.closest('[data-rate-submit]');
      if (submitRateBtn) {
        e.preventDefault();
        const box = submitRateBtn.closest('.rate-box');
        const oid = Number(submitRateBtn.getAttribute('data-rate-submit') || 0);
        const val = Number(box ? box.getAttribute('data-rate-val') : 0);
        const inp = box ? box.querySelector('.rate-input') : null;
        const msgEl = box ? box.querySelector('.rate-msg') : null;
        if (!val || val < 1 || val > 5) {
          if (msgEl) {
            msgEl.textContent = 'Please tap 1 to 5 stars first.';
            msgEl.className = 'rate-msg err';
            msgEl.hidden = false;
          }
          return;
        }
        submitRateBtn.disabled = true;
        submitRateBtn.textContent = 'Saving...';
        const fd = new FormData();
        const csrfField = modal ? modal.querySelector('input[name="csrf"]') : null;
        if (csrfField) fd.append('csrf', csrfField.value);
        fd.append('action', 'submit_rating');
        fd.append('order_id', String(oid));
        fd.append('rating', String(val));
        fd.append('review', inp ? inp.value.trim() : '');
        fetch('r88_notifications_api.php', { method: 'POST', body: fd })
          .then((r) => r.json())
          .then((res) => {
            if (res && res.ok) {
              fetchLiveAccountData();
            } else if (msgEl) {
              msgEl.textContent = (res && res.msg) || 'Unable to save rating.';
              msgEl.className = 'rate-msg err';
              msgEl.hidden = false;
              submitRateBtn.disabled = false;
              submitRateBtn.textContent = 'Submit';
            }
          })
          .catch(() => {
            if (msgEl) {
              msgEl.textContent = 'Connection error. Please try again.';
              msgEl.className = 'rate-msg err';
              msgEl.hidden = false;
            }
            submitRateBtn.disabled = false;
            submitRateBtn.textContent = 'Submit';
          });
        return;
      }

      const helpTrig = e.target.closest('[data-pm-open-help]');
      if (helpTrig) {
        e.preventDefault();
        const mode = helpTrig.getAttribute('data-pm-open-help') || 'faq';
        closeProfile();
        setTimeout(() => {
          const trigger = document.querySelector('[data-info-open="' + mode + '"]');
          if (trigger) trigger.click();
        }, 180);
        return;
      }

      if (e.target.closest('[data-bmp-track]')) {
        e.preventDefault();
        hideBellPopup();
        openProfile(null, 'orders', 'All');
        return;
      }

      // Clicking any order card in My Orders or Notifications opens its live Order Tracker page
      const trackCard = e.target.closest('.track-card[data-track-url]');
      if (trackCard && !e.target.closest('.rate-box') && !e.target.closest('button') && !e.target.closest('a')) {
        const url = trackCard.getAttribute('data-track-url');
        if (url) window.location.href = url;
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

    if (markReadBtn) {
      markReadBtn.addEventListener('click', async () => {
        await markNotifsSeen();
        fetchLiveAccountData();
      });
    }

    fetchLiveAccountData();
    setInterval(fetchLiveAccountData, 6000);

    // Show Messenger-style confirmation bubble right under the notification bell after placing an order
    if (window.R88_NEW_ORDER_NO) {
      const ordNo = String(window.R88_NEW_ORDER_NO);
      setTimeout(() => {
        showBellPopup({
          title: 'Order Received!',
          msgHtml: 'Your order number is <strong>' + esc(ordNo) + '</strong>. Our team will contact you to confirm delivery.',
          actionLabel: 'Track Order',
          duration: 12000,
        });
      }, 260);
      if (window.history && window.history.replaceState) {
        try {
          const u = new URL(window.location.href);
          u.searchParams.delete('ordered');
          window.history.replaceState({}, '', u.pathname + u.search + u.hash);
        } catch (e) {}
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initR88AccountPopups);
  } else {
    initR88AccountPopups();
  }
})();
