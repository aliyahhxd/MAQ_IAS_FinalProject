<?php
// pages/signup.php — Gym Membership Registration Page
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

session_start();
if (Auth::isLoggedIn()) {
    $redirect = (($_SESSION['role_name'] ?? '') === 'admin')
        ? '/maq/pages/admin/dashboard.php'
        : '/maq/pages/dashboard.php';
    header('Location: ' . $redirect);
    exit;
}

$error = '';
$success = '';

$securityQuestions = [
    "What was your first pet's name?",
    "What is your mother's maiden name?",
    "What city were you born in?",
    "What was your elementary school name?",
    "What is your favorite childhood movie?"
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'full_name' => trim($_POST['full_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'contact_number' => trim($_POST['contact_number'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'birthdate' => $_POST['birthdate'] ?? '',
        'security_question' => $_POST['security_question'] ?? '',
        'security_answer' => trim($_POST['security_answer'] ?? '')
    ];

    $result = Auth::register($data);
    if ($result['success']) {
        $success = 'Account created successfully! You can now sign in.';
    } else {
        $error = $result['message'];
    }
}

renderHead('Gym Membership Registration');
renderNavbar();
?>

<style>
  html, body { height: 100%; }
  .signup-shell {
    height: calc(100vh - 80px);
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
  }
  .signup-card-shell {
    width: 100%;
    max-width: 980px;
  }
  .signup-card-shell .card {
    max-height: 100%;
    overflow: hidden;
    display: flex;
    flex-direction: column;
  }
  .signup-card-shell .card-body {
    padding: 1.1rem !important;
  }
  .signup-card-shell .card-body.p-8,
  .signup-card-shell .card-body.md\:p-12 {
    padding: 1.05rem !important;
  }
  .signup-card-shell .logo {
    width: 64px !important;
    height: 64px !important;
    margin-bottom: .65rem !important;
    border-radius: 18px !important;
  }
  .signup-card-shell h1 {
    font-size: 1.6rem !important;
    margin-bottom: .4rem !important;
  }
  .signup-card-shell .text-lg { margin-bottom: .7rem !important; }
  .signup-card-shell .form-group { margin-bottom: .65rem !important; }
  .signup-card-shell .form-label { margin-bottom: .35rem !important; font-size: .74rem !important; }
  .signup-card-shell .form-control {
    padding: .66rem .78rem !important;
    border-radius: 11px !important;
    font-size: .88rem !important;
  }
  .signup-card-shell .form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: .75rem;
  }
  .signup-card-shell .span-2 { grid-column: 1 / -1; }
  @media (max-width: 760px) {
    .signup-card-shell .form-grid { grid-template-columns: 1fr; }
  }
  .signup-card-shell .submit-row { margin-top: .1rem; }
  .signup-card-shell .signup-bottom {
    padding: .8rem 1.1rem !important;
  }
</style>

<div class="signup-shell">
  <div class="signup-card-shell">
        <?php if ($error): ?>
        <div class="card p-6 bg-red-50 border-2 border-red-200" data-auto-dismiss style="margin-bottom: .7rem;">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-red-600 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div class="text-red-800"><?= htmlspecialchars($error) ?></div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="card p-6 bg-green-50 border-2 border-green-200 text-center" data-auto-dismiss style="margin-bottom: .7rem;">
            <div class="text-2xl mb-3">🎉 <?= htmlspecialchars($success) ?></div>
            <a href="/maq/index.php" class="btn btn-primary">Member Clock-in Now</a>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body text-center">
                <div class="logo mx-auto w-20 h-20">MAQ</div>
                <h1>Membership Enrollment</h1>
                <p class="text-pink-600 text-lg" style="margin-bottom:.15rem;">Start your Fitness Journey with MAQ Gym</p>
                <p class="text-pink-600 text-sm" style="margin-bottom:.55rem;">Complete your membership enrollment details below.</p>
                
                <form method="POST" class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" class="form-control" 
                               placeholder="John Doe" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control" 
                               placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="contact_number">Phone</label>
                        <input type="tel" id="contact_number" name="contact_number" class="form-control" 
                               placeholder="09XXXXXXXXX" value="<?= htmlspecialchars($_POST['contact_number'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="birthdate">Birthdate</label>
                        <input type="date" id="birthdate" name="birthdate" class="form-control" 
                               value="<?= htmlspecialchars($_POST['birthdate'] ?? '') ?>" max="<?= date('Y-m-d', strtotime('-13 years')) ?>" required>
                    </div>
                    
                    <div class="form-group span-2">
                        <label class="form-label" for="address">Address</label>
                        <textarea id="address" name="address" class="form-control" rows="3" 
                                  placeholder="123 Main St, City, Province"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="password">Password</label>
                        <div class="relative">
                            <input type="password" id="password" name="password" class="form-control pr-12" 
                                   placeholder="At least 8 characters" required>
                            <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-pink-500 hover:text-pink-600 p-1" id="toggle-pwd">👁</button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="confirm_password">Confirm Password</label>
                        <div class="relative">
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control pr-12" 
                                   placeholder="Repeat password" required>
                            <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-pink-500 hover:text-pink-600 p-1" id="toggle-cpwd">👁</button>
                        </div>
                    </div>
                    
                    <div class="form-group span-2" style="display:grid; grid-template-columns: 1fr 1fr; gap: .75rem;">
                        <div class="form-group">
                            <label class="form-label" for="security_question">Security Question</label>
                            <select id="security_question" name="security_question" class="form-control" required>
                                <option value="">Choose one...</option>
                                <?php foreach ($securityQuestions as $q): ?>
                                <option value="<?= htmlspecialchars($q) ?>" <?= (($_POST['security_question'] ?? '') === $q) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($q) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="security_answer">Security Answer</label>
                            <input type="text" id="security_answer" name="security_answer" class="form-control" 
                                   placeholder="Answer (case insensitive)" value="<?= htmlspecialchars($_POST['security_answer'] ?? '') ?>" required>
                        </div>
                    </div>
                    
                    <div class="span-2 submit-row">
                        <button type="submit" class="btn btn-primary w-full" style="padding:.9rem 1rem; font-size:.95rem; font-weight:700;">Register Membership</button>
                    </div>
                </form>
            </div>
            
            <div class="card-body signup-bottom pt-0 border-t border-pink-200 text-center p-8">
                <p class="text-pink-700 text-sm">
                    Already a member? 
                    <a href="/maq/index.php" class="font-semibold text-pink-600 hover:text-pink-700 border-b border-pink-600">Member Clock-in</a>
                </p>
            </div>
        </div>
  </div>
</div>

<script src="/maq/assets/js/main.js"></script>
<script>
togglePassword('password', 'toggle-pwd');
togglePassword('confirm_password', 'toggle-cpwd');

// Password match check
document.getElementById('confirm_password').addEventListener('input', function() {
    const pwd = document.getElementById('password').value;
    const confirm = this.value;
    if (confirm && confirm !== pwd) {
        this.style.borderColor = '#ef4444';
        this.style.boxShadow = '0 0 0 3px rgba(239,68,68,0.2)';
    } else {
        this.style.borderColor = 'rgb(250, 232, 245)';
        this.style.boxShadow = 'none';
    }
});
</script>

<?php renderLayoutEnd(); ?>