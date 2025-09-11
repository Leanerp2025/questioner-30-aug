<?php
require_once '../lib/bootstrap.php';

// Check if the user is already logged in
if (is_logged_in()) {
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Basic validation
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        // Check if the user exists
        $user = get_user_by_email($username);

        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            login($user['id']);
            header('Location: index.php');
            exit();
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .w-100 { width: 100%; }
    </style>
    <script>
        function togglePassword(id, btn){
            var input = document.getElementById(id);
            if (!input) return;
            var eye = `
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 5c-7 0-11 7-11 7s4 7 11 7 11-7 11-7-4-7-11-7Zm0 12a5 5 0 1 1 0-10 5 5 0 0 1 0 10Z" fill="currentColor"/></svg>
            `;
            var eyeOff = `
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Zm10-5a5 5 0 0 1 5 5 5 5 0 0 1-5 5 5 5 0 0 1-5-5 5 5 0 0 1 5-5Z" fill="currentColor"/><path d="M4 4l16 16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            `;
            var isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
            btn.innerHTML = isHidden ? eyeOff : eye;
        }
    </script>
    </head>
<body>
    <div class="auth-container">
        <div class="auth-logo">
            <img src="logo/lean on us without BG.png" alt="Lean On Us Logo">
            <img src="logo/leanerp without BG.png" alt="LeanERP Logo">
        </div>

        <div class="card auth-card">
            <h1 class="auth-title">Welcome back</h1>
            <p class="auth-subtitle">Sign in to continue to the assessment</p>

            <?php if ($error): ?>
                <div class="auth-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form action="login.php" method="post">
                <div class="form-group">
                    <label class="form-label" for="username">Email</label>
                    <input class="form-control w-100" type="email" name="username" id="username" required autofocus>
                </div>

                <div class="form-group password-field">
                    <div class="label-row">
                        <label class="form-label" for="password">Password</label>
                        <button type="button" class="password-toggle label-toggle" aria-label="Show password" onclick="togglePassword('password', this)">
                            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 5c-7 0-11 7-11 7s4 7 11 7 11-7 11-7-4-7-11-7Zm0 12a5 5 0 1 1 0-10 5 5 0 0 1 0 10Z" fill="currentColor"/></svg>
                        </button>
                    </div>
                    <input class="form-control w-100" type="password" name="password" id="password" required>
                </div>

                <div class="auth-actions">
                    <button type="submit" class="btn btn-primary w-100">Login</button>
                </div>
            </form>

            <div class="auth-switch">
                Don't have an account? <a href="register.php">Create one</a>
            </div>
        </div>
    </div>
</body>
</html>
