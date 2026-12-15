<?php
// Shared Sign In / Create Account popup modal for guest visitors
$modalLoggedIn = !empty($loggedIn);
if (!$modalLoggedIn):
    $modalOpenOnLoad = !empty($openModalOnLoad);
    $modalMode       = ($authMode ?? 'login') === 'register' ? 'register' : 'login';
    $modalEmail      = (string)($authEmail ?? '');
    $modalError      = (string)($authError ?? '');
    $modalNext       = (string)($authNext ?? '');
    $modalCsrf       = (string)($_SESSION['csrf'] ?? '');
    $esc = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<div class="auth-modal-overlay<?= $modalOpenOnLoad ? ' active' : '' ?>" id="authModal" role="dialog" aria-modal="true" aria-labelledby="authModalTitle"<?= $modalOpenOnLoad ? '' : ' hidden' ?>>
  <div class="auth-modal-card">
    <button type="button" class="auth-modal-close" id="closeAuthModal" aria-label="Close popup">&times;</button>

    <div class="auth-modal-header">
      <span class="auth-modal-brand"><span class="eyebrow-line"></span> R88 TRADING</span>
      <h2 class="auth-modal-title" id="authModalTitle"><?= $modalMode === 'register' ? 'Create Account' : 'Sign In' ?></h2>
    </div>

    <div class="auth-tabs" role="tablist" aria-label="Authentication mode">
      <button type="button" class="auth-tab<?= $modalMode === 'login' ? ' active' : '' ?>" id="tabSignIn" role="tab" aria-selected="<?= $modalMode === 'login' ? 'true' : 'false' ?>">Sign In</button>
      <button type="button" class="auth-tab<?= $modalMode === 'register' ? ' active' : '' ?>" id="tabRegister" role="tab" aria-selected="<?= $modalMode === 'register' ? 'true' : 'false' ?>">Create Account</button>
    </div>

    <form id="authForm" method="post" action="landingpage.php" novalidate>
      <input type="hidden" name="auth_action" value="1">
      <input type="hidden" name="csrf" value="<?= $esc($modalCsrf) ?>">
      <input type="hidden" name="mode" id="modeInput" value="<?= $esc($modalMode) ?>">
      <input type="hidden" name="next" id="authNextInput" value="<?= $esc($modalNext) ?>">

      <div class="auth-alert" id="authError" role="alert"<?= $modalError === '' ? ' hidden' : '' ?>><?= $esc($modalError) ?></div>
      <div class="auth-info" id="authInfo" role="status" hidden></div>

      <div class="auth-field" id="usernameFieldWrap"<?= $modalMode === 'register' ? '' : ' hidden' ?>>
        <label class="auth-label" for="usernameInput">Username</label>
        <input type="text" name="username" id="usernameInput" class="auth-input" placeholder="e.g. juandelacruz" minlength="3" maxlength="30" autocomplete="username">
      </div>

      <div class="auth-field">
        <label class="auth-label" for="emailInput">Email Address</label>
        <input type="email" name="email" id="emailInput" class="auth-input" placeholder="name@company.com" value="<?= $esc($modalEmail) ?>" autocomplete="email" required>
      </div>

      <div class="auth-field">
        <label class="auth-label" for="passwordInput">Password</label>
        <div class="password-wrap">
          <input type="password" name="password" id="passwordInput" class="auth-input" placeholder="Enter your password" autocomplete="<?= $modalMode === 'register' ? 'new-password' : 'current-password' ?>" required>
          <button type="button" class="toggle-password" id="togglePasswordBtn" aria-label="Show password" aria-pressed="false">Show</button>
        </div>

        <div id="registerOnlyFields" class="register-fields<?= $modalMode === 'register' ? ' show' : '' ?>">
          <div class="password-strength-container">
            <div class="strength-bar-track">
              <div id="strengthBarFill" class="strength-bar-fill"></div>
            </div>
            <span id="strengthText" class="strength-text">Password strength: None</span>
          </div>

          <ul class="password-requirements" id="passwordRequirements">
            <li id="reqLength" class="req-item">At least 8 characters</li>
            <li id="reqUpper" class="req-item">At least one uppercase letter (A-Z)</li>
            <li id="reqLower" class="req-item">At least one lowercase letter (a-z)</li>
            <li id="reqNumber" class="req-item">At least one number (0-9)</li>
            <li id="reqSpecial" class="req-item">At least one special character (!@#$%^&amp;*)</li>
          </ul>
        </div>
      </div>

      <div class="auth-options" id="loginOnlyOptions"<?= $modalMode === 'register' ? ' hidden' : '' ?>>
        <label class="remember-me">
          <input type="checkbox" name="remember" value="1"> Remember me
        </label>
        <button type="button" class="forgot-password" id="forgotPasswordBtn">Forgot password?</button>
      </div>

      <button type="submit" id="authSubmitBtn" class="auth-submit-btn"><?= $modalMode === 'register' ? 'Create Account' : 'Sign In' ?></button>

      <p class="auth-switch-note" id="authSwitchNote">
        <?php if ($modalMode === 'register'): ?>
          Already have an account? <button type="button" class="auth-switch-link" data-switch-mode="login">Sign in</button>
        <?php else: ?>
          New to R88 Trading? <button type="button" class="auth-switch-link" data-switch-mode="register">Create an account</button>
        <?php endif; ?>
      </p>
    </form>
  </div>
</div>
<script src="auth_modal.js?v=<?= filemtime(__DIR__ . '/auth_modal.js') ?>"></script>
<?php endif; ?>
