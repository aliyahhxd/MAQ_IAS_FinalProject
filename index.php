<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';

if (in_array(($_GET['error'] ?? ''), ['unauthorized', 'account_disabled'], true)) {
    // Break potential redirect loops caused by stale role/session state.
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    session_start();
}

if (($_GET['error'] ?? '') === 'account_disabled') {
    http_response_code(403);
    $error = 'Account disabled. Please contact the administrator.';
}

if (Auth::isLoggedIn()) {
    $sessionUser = Auth::currentUser();
    if ($sessionUser) {
        $redirect = (($sessionUser['role_name'] ?? '') === 'admin')
            ? '/maq/pages/admin/dashboard.php'
            : '/maq/pages/dashboard.php';
        header('Location: ' . $redirect);
        exit;
    }
    // Stale/corrupt session: reset and continue to login page.
    $_SESSION = [];
    session_destroy();
}

$error = $error ?? '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = Auth::login(
        $_POST['email'] ?? '',
        $_POST['password'] ?? '',
        $_POST['role'] ?? ''
    );
    if ($result['success']) {
        $role = $result['user']['role_name'] ?? '';
        $redirect = ($role === 'admin')
            ? '/maq/pages/admin/dashboard.php'
            : '/maq/pages/dashboard.php';
        header('Location: ' . $redirect);
        exit;
    } else {
        if (($result['http_status'] ?? 200) === 403) {
            http_response_code(403);
        }
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MAQ Gym Management</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='15' fill='%23db8dca'/><text x='50' y='65' font-size='55' font-weight='800' fill='white' font-family='Inter,sans-serif' text-anchor='middle' letter-spacing='-2'>M</text><text x='75' y='75' font-size='35' font-weight='800' fill='white' font-family='Inter,sans-serif' text-anchor='middle'>Q</text></svg>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --pink-50: 255, 248, 253;
            --pink-100: 253, 242, 250;
            --pink-200: 250, 232, 245;
            --pink-400: 236, 186, 228;
            --pink-500: 219, 141, 202;
            --pink-600: 192, 115, 175;
            --pink-700: 158, 87, 141;
            --pink-800: 132, 68, 120;
            --pink-900: 111, 54, 100;
            --white: 255, 255, 255;
        }
        html, body {
            height: 100%;
            overflow: hidden;
        }
        body {
            font-family: 'Inter', -apple-system, sans-serif;
            background:
                radial-gradient(1200px 500px at 12% 10%, rgba(236,186,228,.45), transparent 70%),
                radial-gradient(900px 450px at 88% 92%, rgba(219,141,202,.35), transparent 72%),
                linear-gradient(135deg, rgb(var(--pink-50)) 0%, rgb(var(--pink-100)) 100%);
            color: rgb(var(--pink-900));
        }
        .login-shell {
            height: 100vh;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            padding: 1.1rem;
        }
        .login-container {
            width: 100%;
            max-width: 430px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 22px;
            box-shadow: 0 24px 60px rgba(132, 68, 120, 0.18);
            overflow: hidden;
            border: 1px solid rgba(219, 141, 202, 0.7);
            backdrop-filter: blur(10px);
        }
        .login-header {
            background: linear-gradient(145deg, rgb(var(--pink-500)), rgb(var(--pink-700)));
            color: white;
            padding: 1.6rem 1.5rem 1.1rem;
            text-align: center;
        }
        .logo {
            width: 72px;
            height: 72px;
            background: linear-gradient(135deg, rgba(255,255,255,0.26), rgba(255,255,255,0.1));
            border: 1px solid rgba(255,255,255,0.55);
            border-radius: 18px;
            margin: 0 auto .85rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: .05em;
            backdrop-filter: blur(8px);
        }
        .login-title {
            font-size: 1.6rem;
            font-weight: 800;
            margin-bottom: 0.2rem;
            letter-spacing: -0.02em;
        }
        .login-subtitle {
            font-size: 0.9rem;
            opacity: 0.9;
            font-weight: 500;
        }
        .login-body { padding: 1.3rem 1.3rem 1rem; }
        .form-group { margin-bottom: .95rem; }
        .form-label {
            display: block;
            font-size: .74rem;
            font-weight: 600;
            color: rgb(var(--pink-800));
            margin-bottom: 0.45rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .form-control {
            width: 100%;
            padding: .78rem .92rem;
            border: 2px solid rgb(var(--pink-200));
            border-radius: 11px;
            background: rgb(var(--white));
            color: rgb(var(--pink-900));
            font-size: .92rem;
            font-family: inherit;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            outline: none;
            border-color: rgb(var(--pink-500));
            box-shadow: 0 0 0 4px rgb(var(--pink-500) / 0.15);
        }
        .form-control::placeholder { color: rgb(var(--pink-400)); }
        .password-group { position: relative; }
        .toggle-password {
            position: absolute;
            right: .78rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            font-size: 1rem;
            color: rgb(var(--pink-500));
            cursor: pointer;
            padding: 0.25rem;
            border-radius: 6px;
            transition: all 0.2s ease;
        }
        .toggle-password:hover { background: rgb(var(--pink-50)); color: rgb(var(--pink-600)); }
        .btn-signin {
            width: 100%;
            padding: .88rem;
            background: linear-gradient(135deg, rgb(var(--pink-500)), rgb(var(--pink-600)));
            color: white;
            border: none;
            border-radius: 11px;
            font-size: .93rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 10px 25px rgb(var(--pink-500) / 0.4);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-family: inherit;
        }
        .btn-signin:hover:not(:disabled) {
            box-shadow: 0 15px 35px rgb(var(--pink-500) / 0.5);
            background: linear-gradient(135deg, rgb(var(--pink-600)), rgb(var(--pink-700)));
        }
        .btn-signin:disabled { opacity: 0.7; cursor: not-allowed; }
        .error {
            background: rgb(254, 242, 242);
            border: 1px solid rgb(254, 202, 202);
            color: rgb(220, 38, 38);
            padding: .75rem;
            border-radius: 10px;
            margin-bottom: .85rem;
            font-size: .82rem;
            display: flex;
            align-items: center;
            gap: .5rem;
        }
        .demo-info {
            background: rgb(var(--pink-50));
            border: 1px solid rgb(var(--pink-200));
            border-radius: 10px;
            padding: .7rem;
            margin-top: .85rem;
            text-align: center;
        }
        .demo-label {
            font-size: .72rem;
            color: rgb(var(--pink-700));
            font-weight: 600;
            margin-bottom: 0.3rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .demo-credentials {
            background: rgb(var(--white));
            padding: 0.45rem 0.6rem;
            border-radius: 8px;
            font-family: 'SF Mono', Monaco, monospace;
            font-size: .78rem;
            color: rgb(var(--pink-700));
            font-weight: 600;
            border: 1px solid rgb(var(--pink-200));
            margin: 0.18rem 0;
        }
        .signup-link {
            text-align: center;
            margin-top: .8rem;
            padding-top: .75rem;
            border-top: 1px solid rgb(var(--pink-200));
        }
        .signup-link a { color: rgb(var(--pink-600)); font-weight: 600; text-decoration: none; }
        .signup-link a:hover { text-decoration: underline; }
        @media (max-height: 760px) {
            .login-shell { padding: .55rem; }
            .login-header { padding: 1.2rem .95rem .85rem; }
            .logo { width: 62px; height: 62px; margin-bottom: .6rem; font-size: 1.7rem; }
            .login-title { font-size: 1.35rem; }
            .login-subtitle { font-size: .8rem; }
            .login-body { padding: .95rem .95rem .7rem; }
            .form-group { margin-bottom: .68rem; }
            .form-control { padding: .66rem .78rem; font-size: .86rem; }
            .btn-signin { padding: .74rem; font-size: .86rem; }
            .demo-info { padding: .55rem; margin-top: .6rem; }
            .signup-link { margin-top: .6rem; padding-top: .5rem; }
        }
    </style>
</head>
<body>
    <div class="login-shell">
    <div class="login-container">
        <div class="login-header">
            <div class="logo">GYM</div>
            <h1 class="login-title">Welcome Back</h1>
            <p class="login-subtitle">Sign in to MAQ Gym Management</p>
        </div>
        
        <div class="login-body">
            <?php if ($error): ?>
            <div class="error">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="15" y1="9" x2="9" y2="15"></line>
                    <line x1="9" y1="9" x2="15" y2="15"></line>
                </svg>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" id="loginForm">
                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-control" 
                        placeholder="your@email.com"
                        value="mica@maq.com"
                        required
                        autocomplete="email"
                    >
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <div class="password-group">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-control" 
                            placeholder="Enter your password"
                            value="admin"
                            required
                            autocomplete="current-password"
                        >
                        <button type="button" class="toggle-password" id="togglePassword">👁</button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="role">Select Access Role</label>
                    <select id="role" name="role" class="form-control" required>
                        <option value="">Choose role</option>
                        <option value="admin" <?= (($_POST['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Gym Manager</option>
                        <option value="user" <?= (($_POST['role'] ?? '') === 'user') ? 'selected' : '' ?>>Gym Member</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-signin" id="signInBtn">
                    Member Clock-in
                </button>
            </form>
            
            <div class="demo-info">
                <div class="demo-label">Demo Manager Account</div>
                <div class="demo-credentials">mica@maq.com</div>
                <div class="demo-credentials">admin</div>
            </div>
            
            <div class="signup-link">
                <p style="font-size: 0.9rem; color: rgb(var(--pink-700));">
                    Don't have an account? 
                    <a href="pages/signup.php">Register Membership</a>
                </p>
            </div>
        </div>
    </div>
    </div>

    <script>
        // Show/hide password toggle
        const togglePasswordBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        
        togglePasswordBtn.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.textContent = type === 'password' ? '👁' : '🙈';
        });
        
        // Form submission with loading state
        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = document.getElementById('signInBtn');
            btn.disabled = true;
            btn.textContent = 'Signing In...';
        });
    </script>
</body>
</html>