<?php if (!empty($loggedIn)): ?>
  <div class="header-auth-actions">
    <?php if (!empty($isAdmin)): ?>
      <a class="auth-header-btn admin-dash" href="homedb.php">Dashboard</a>
    <?php endif; ?>
    <?php require __DIR__ . '/profile_menu.php'; ?>
    <form class="logout-form" method="post" action="logout.php">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf'] ?? '') ?>">
      <button class="logout-btn" type="submit">Logout</button>
    </form>
  </div>
<?php else: ?>
  <div class="header-auth-actions">
    <button type="button" class="auth-header-btn ghost" data-auth-open="login">Log In</button>
    <button type="button" class="auth-header-btn primary" data-auth-open="register">Create Account</button>
  </div>
<?php endif; ?>
