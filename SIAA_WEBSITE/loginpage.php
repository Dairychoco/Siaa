<?php
session_start();
require_once "db.php";
require_once "auth.php";

// Send each role to its own page: admin -> homedb.php, everyone else -> siaahome.php
function redirectByRole(?string $role): void {
    header("Location: " . ($role === 'admin' ? "homedb.php" : "r88_home.php"));
    exit;
}

// Already logged in -> straight to the right page (role is re-read from the database)
if (!empty($_SESSION['user_id'])) {
    redirectByRole(refreshRole($pdo) ?? 'user');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: landingpage.php");
    exit;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$error = "";
$mode  = "login";   // "login" or "register"
$email = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode     = ($_POST['mode'] ?? 'login') === 'register' ? 'register' : 'login';
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $error = "Invalid request. Please try again.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif ($mode === 'register') {
        if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)
            || !preg_match('/[0-9]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
            $error = "Password must be 8+ characters with uppercase, lowercase, a number and a special character.";
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "An account with that email already exists.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO users (email, password_hash) VALUES (?, ?)");
                $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
                $newId = (int)$pdo->lastInsertId();
                session_regenerate_id(true);
                $_SESSION['user_id'] = $newId;
                $_SESSION['email']   = $email;
                // Role comes from the database (new accounts get the table's default, normally 'user')
                $role = refreshRole($pdo) ?? 'user';
                redirectByRole($role);
            }
        }
    } else { // login
        $stmt = $pdo->prepare("SELECT id, password_hash, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            if (!empty($_POST['remember'])) {
                setcookie(session_name(), session_id(), time() + 60*60*24*30, "/", "", false, true);
            }
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['email']   = $email;
            $_SESSION['role']    = $user['role'] ?? 'user';
            redirectByRole($_SESSION['role']);
        }
        $error = "Incorrect email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>R88 Trading - Authentication</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="loginStyle.css">
</head>
<body>

    <!-- Modal Overlay (Directly visible) -->
    <div class="modal-overlay active" id="loginModal">
        <div class="modal-container">
            <!-- Close Button -->
            <a href="landingpage.php" class="modal-close" id="closeModalBtn" aria-label="Close and return to landing page">&times;</a>

            <!-- Header -->
            <div class="modal-header">
                <div class="modal-brand">R88 Trading</div>
                <h2 class="modal-title" id="modalTitle">Sign In</h2>
                <p class="modal-subtitle" id="modalSubtitle"> </p>
            </div>

            <!-- Tab Switcher (Sign In / Register) -->
            <div class="auth-tabs">
                <button type="button" class="tab-btn active" id="tabSignIn">Sign In</button>
                <button type="button" class="tab-btn" id="tabRegister">Create Account</button>
            </div>

            <!-- Authentication Form -->
            <form id="authForm" method="post" action="loginpage.php">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                <input type="hidden" name="mode" id="modeInput" value="<?= htmlspecialchars($mode) ?>">
                <?php if ($error): ?>
                <div class="auth-error" role="alert" style="background:#fde8e8;color:#b42318;padding:10px 12px;border-radius:8px;margin-bottom:14px;font-size:14px;"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-input" placeholder="name@company.com" value="<?= htmlspecialchars($email) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" id="passwordInput" class="form-input" placeholder="••••••••" required>

                    <!-- Password Strength Indicator UI (Only visible on Register tab) -->
                    <div id="registerOnlyFields" class="hidden-fields">
                        <div class="password-strength-container">
                            <div class="strength-bar-track">
                                <div id="strengthBarFill" class="strength-bar-fill"></div>
                            </div>
                            <span id="strengthText" class="strength-text">Password strength: Weak</span>
                        </div>

                        <!-- Password Requirement Checklist -->
                        <ul class="password-requirements" id="passwordRequirements">
                            <li id="reqLength" class="req-item">At least 8 characters</li>
                            <li id="reqUpper" class="req-item">At least one uppercase letter (A-Z)</li>
                            <li id="reqLower" class="req-item">At least one lowercase letter (a-z)</li>
                            <li id="reqNumber" class="req-item">At least one number (0-9)</li>
                            <li id="reqSpecial" class="req-item">At least one special character (!@#$%^&*)</li>
                        </ul>
                    </div>
                </div>

                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember" value="1"> Remember me
                    </label>
                    <a href="#" class="forgot-password" id="forgotPasswordText">Forgot password?</a>
                </div>

                <button type="submit" id="submitBtn" class="submit-btn">Sign In</button>
            </form>
        </div>
    </div>

    <script src="loginPage.js"></script>
    <script>
    (function () {
        var mode = document.getElementById('modeInput');
        var si = document.getElementById('tabSignIn');
        var rg = document.getElementById('tabRegister');
        si.addEventListener('click', function () { mode.value = 'login'; });
        rg.addEventListener('click', function () { mode.value = 'register'; });
        <?php if ($mode === 'register' && $error): ?>rg.click();<?php endif; ?>
    })();
    </script>
</body>
</html>