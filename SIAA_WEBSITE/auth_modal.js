// R88 Trading — auth_modal.js (Shared In-page Sign In & Create Account Popup)
(function () {
  const modal = document.getElementById('authModal');
  if (!modal) return;

  const closeBtn = document.getElementById('closeAuthModal');
  const form = document.getElementById('authForm');
  const modeInput = document.getElementById('modeInput');
  const nextInput = document.getElementById('authNextInput');
  const emailInput = document.getElementById('emailInput');
  const passwordInput = document.getElementById('passwordInput');
  const togglePasswordBtn = document.getElementById('togglePasswordBtn');
  const submitBtn = document.getElementById('authSubmitBtn');

  const tabSignIn = document.getElementById('tabSignIn');
  const tabRegister = document.getElementById('tabRegister');
  const modalTitle = document.getElementById('authModalTitle');
  const modalSubtitle = document.getElementById('authModalSubtitle');
  const authError = document.getElementById('authError');
  const authInfo = document.getElementById('authInfo');
  const registerOnlyFields = document.getElementById('registerOnlyFields');
  const loginOnlyOptions = document.getElementById('loginOnlyOptions');
  const forgotPasswordBtn = document.getElementById('forgotPasswordBtn');
  const authSwitchNote = document.getElementById('authSwitchNote');

  const strengthBarFill = document.getElementById('strengthBarFill');
  const strengthText = document.getElementById('strengthText');
  const reqLength = document.getElementById('reqLength');
  const reqUpper = document.getElementById('reqUpper');
  const reqLower = document.getElementById('reqLower');
  const reqNumber = document.getElementById('reqNumber');
  const reqSpecial = document.getElementById('reqSpecial');

  let currentMode = modeInput.value === 'register' ? 'register' : 'login';
  let lastTrigger = null;

  function showError(msg) {
    authError.textContent = msg;
    authError.hidden = false;
  }

  function clearMessages(keepInfo) {
    authError.textContent = '';
    authError.hidden = true;
    if (!keepInfo) {
      authInfo.textContent = '';
      authInfo.hidden = true;
    }
  }

  function setMode(mode, preserveFeedback) {
    currentMode = mode === 'register' ? 'register' : 'login';
    modeInput.value = currentMode;

    if (!preserveFeedback) {
      clearMessages(true);
    }

    const isReg = currentMode === 'register';
    tabSignIn.classList.toggle('active', !isReg);
    tabSignIn.setAttribute('aria-selected', String(!isReg));
    tabRegister.classList.toggle('active', isReg);
    tabRegister.setAttribute('aria-selected', String(isReg));

    modalTitle.textContent = isReg ? 'Create Account' : 'Sign In';
    modalSubtitle.textContent = isReg
      ? 'Create your R88 Trading account to reserve stock and place orders.'
      : 'Sign in to reserve warehouse stock and place material orders.';

    registerOnlyFields.classList.toggle('show', isReg);
    loginOnlyOptions.hidden = isReg;
    passwordInput.setAttribute('autocomplete', isReg ? 'new-password' : 'current-password');

    authSwitchNote.innerHTML = isReg
      ? 'Already have an account? <button type="button" class="auth-switch-link" data-switch-mode="login">Sign in</button>'
      : 'New to R88 Trading? <button type="button" class="auth-switch-link" data-switch-mode="register">Create an account</button>';

    submitBtn.textContent = isReg ? 'Create Account' : 'Sign In';

    if (isReg) {
      validatePassword(passwordInput.value);
    } else {
      submitBtn.disabled = false;
    }
  }

  function openModal(mode, trigger, nextPage, reasonMsg) {
    lastTrigger = trigger || document.activeElement;
    if (nextInput) {
      nextInput.value = nextPage || '';
    }
    clearMessages(false);
    if (reasonMsg) {
      authInfo.textContent = reasonMsg;
      authInfo.hidden = false;
    }
    setMode(mode || 'login', true);
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => {
      modal.classList.add('active');
    });
    setTimeout(() => {
      if (emailInput.value.trim() === '') {
        emailInput.focus();
      } else {
        passwordInput.focus();
      }
    }, 40);
  }

  function closeModal() {
    modal.classList.remove('active');
    document.body.style.overflow = '';
    setTimeout(() => {
      if (!modal.classList.contains('active')) {
        modal.hidden = true;
      }
    }, 220);
    if (lastTrigger && typeof lastTrigger.focus === 'function') {
      lastTrigger.focus();
    }
  }

  function updateReq(el, valid) {
    el.classList.toggle('valid', valid);
  }

  function validatePassword(val) {
    const hasLength = val.length >= 8;
    const hasUpper = /[A-Z]/.test(val);
    const hasLower = /[a-z]/.test(val);
    const hasNumber = /[0-9]/.test(val);
    const hasSpecial = /[^A-Za-z0-9]/.test(val);

    updateReq(reqLength, hasLength);
    updateReq(reqUpper, hasUpper);
    updateReq(reqLower, hasLower);
    updateReq(reqNumber, hasNumber);
    updateReq(reqSpecial, hasSpecial);

    const score = [hasLength, hasUpper, hasLower, hasNumber, hasSpecial].filter(Boolean).length;

    if (val.length === 0) {
      strengthBarFill.style.width = '0%';
      strengthBarFill.style.background = 'transparent';
      strengthText.textContent = 'Password strength: None';
    } else if (score <= 2) {
      strengthBarFill.style.width = '38%';
      strengthBarFill.style.background = '#d14343';
      strengthText.textContent = 'Password strength: Weak';
    } else if (score <= 4) {
      strengthBarFill.style.width = '72%';
      strengthBarFill.style.background = '#d6a34d';
      strengthText.textContent = 'Password strength: Medium';
    } else {
      strengthBarFill.style.width = '100%';
      strengthBarFill.style.background = '#2a7b4f';
      strengthText.textContent = 'Password strength: Strong';
    }

    if (currentMode === 'register') {
      submitBtn.disabled = score < 5;
    }
  }

  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-auth-open]');
    if (!trigger) return;
    e.preventDefault();
    const mode = trigger.getAttribute('data-auth-open') || 'login';
    const nextPage = trigger.getAttribute('data-auth-next') || '';
    const reason = trigger.getAttribute('data-auth-reason') || '';
    openModal(mode, trigger, nextPage, reason);
  });

  tabSignIn.addEventListener('click', () => {
    passwordInput.value = '';
    setMode('login', false);
    emailInput.focus();
  });

  tabRegister.addEventListener('click', () => {
    passwordInput.value = '';
    setMode('register', false);
    emailInput.focus();
  });

  authSwitchNote.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-switch-mode]');
    if (!btn) return;
    passwordInput.value = '';
    setMode(btn.getAttribute('data-switch-mode'), false);
    emailInput.focus();
  });

  closeBtn.addEventListener('click', closeModal);

  modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !modal.hidden) closeModal();
  });

  passwordInput.addEventListener('input', (e) => {
    if (currentMode === 'register') {
      validatePassword(e.target.value);
    }
  });

  if (togglePasswordBtn) {
    togglePasswordBtn.addEventListener('click', () => {
      const showing = passwordInput.type === 'text';
      passwordInput.type = showing ? 'password' : 'text';
      togglePasswordBtn.textContent = showing ? 'Show' : 'Hide';
      togglePasswordBtn.setAttribute('aria-pressed', String(!showing));
      togglePasswordBtn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
    });
  }

  if (forgotPasswordBtn) {
    forgotPasswordBtn.addEventListener('click', () => {
      authError.hidden = true;
      authInfo.textContent = 'Please contact your R88 Trading administrator to reset your account password.';
      authInfo.hidden = false;
    });
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearMessages(true);

    if (!emailInput.value.trim() || !emailInput.checkValidity()) {
      showError('Please enter a valid email address.');
      emailInput.focus();
      return;
    }

    if (!passwordInput.value) {
      showError('Please enter your password.');
      passwordInput.focus();
      return;
    }

    const originalLabel = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = currentMode === 'register' ? 'Creating Account...' : 'Signing In...';

    try {
      const res = await fetch('landingpage.php', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: new FormData(form),
      });
      const data = await res.json();
      if (data.ok && data.redirect) {
        window.location.href = data.redirect;
        return;
      }
      showError(data.error || 'Authentication failed. Please try again.');
    } catch (err) {
      form.submit();
      return;
    }

    submitBtn.textContent = originalLabel;
    if (currentMode === 'register') {
      validatePassword(passwordInput.value);
    } else {
      submitBtn.disabled = false;
    }
  });

  if (!modal.hidden) {
    document.body.style.overflow = 'hidden';
    setMode(currentMode, true);
    requestAnimationFrame(() => modal.classList.add('active'));
  }
})();
