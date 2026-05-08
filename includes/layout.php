<?php
// ============================================================
// includes/layout.php — MAQ Gym Management Layout System
// ============================================================

function renderHead(string $title = 'MAQ Gym'): void {
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="MAQ Gym Management System">
    <title>{$title} | MAQ Gym</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- MAQ Favicon -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='15' fill='%23db8dca'/><text x='50' y='65' font-size='55' font-weight='800' fill='white' font-family='Inter,sans-serif' text-anchor='middle' letter-spacing='-2'>M</text><text x='75' y='75' font-size='35' font-weight='800' fill='white' font-family='Inter,sans-serif' text-anchor='middle'>Q</text></svg>">
    
    <!-- Core Styles -->
    <link rel="stylesheet" href="/maq/assets/css/style.css">
</head>
<body class="antialiased">
HTML;
}

function renderNavbar(?array $user = null): void {
    $role = $user['role_name'] ?? '';
    $name = $user['full_name'] ?? '';
        $roleLabel = ($role === 'admin') ? 'Gym Manager' : 'Gym Member';

    if ($user) {
        $dashboardLink = ($role === 'admin')
            ? '/maq/pages/admin/dashboard.php'
            : '/maq/pages/dashboard.php';

        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $isProfilePage = (strpos($uri, '/maq/pages/profile.php') !== false)
            || (strpos($uri, '/maq/pages/view-profile.php') !== false);

        $navLinks = '';
        if ($isProfilePage) {
            $navLinks .= '<a href="' . $dashboardLink . '" class="btn btn-secondary">← Back to Dashboard</a>';
        }
        $navLinks .= '<a href="/maq/pages/profile.php" class="btn btn-secondary">My Membership Info</a>';
        $navLinks .= '<a href="/maq/logout.php" class="btn btn-secondary" data-logout-trigger="1">Member Clock-out</a>';
    } else {
        $navLinks = '<a href="/maq/index.php" class="btn btn-secondary">Member Clock-in</a>';
        $navLinks .= '<a href="/maq/pages/signup.php" class="btn btn-primary">Join Gym</a>';
    }

    echo <<<HTML
    <nav class="navbar">
        <div class="container flex items-center justify-between h-20">
            <a href="/maq/index.php" class="navbar-brand">
                <div class="logo">🏋️</div>
            </a>
            <div class="flex items-center gap-4">
                $navLinks
            </div>
        </div>
    </nav>
HTML;
}

function renderMainLayoutStart(): void {
    echo '<div class="flex min-h-screen"><div class="flex-1">';
}

function renderSidebar(?array $user = null, string $currentPage = ''): void {
    $role = $user['role_name'] ?? '';
    $isAdmin = ($role === 'admin');
    
    $dashboardClass = ($currentPage === 'dashboard') ? 'active' : '';
    $adminDashboardClass = ($currentPage === 'admin-dashboard') ? 'active' : '';
    $profileClass = ($currentPage === 'profile') ? 'active' : '';
    
    echo <<<HTML
    <aside class="sidebar hidden lg:block">
        <div class="p-8 pb-6">
            <h3 class="text-lg font-bold mb-6 text-pink-900">Navigation</h3>
            <nav class="sidebar-nav">
HTML;

    if ($isAdmin) {
        echo <<<HTML
                <a href="/maq/pages/admin/dashboard.php" class="sidebar-nav-link $adminDashboardClass">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Manager Dashboard
                </a>
                <a href="/maq/pages/profile.php" class="sidebar-nav-link $profileClass">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                    Membership Info
                </a>
HTML;
    } else {
        echo <<<HTML
                <a href="/maq/pages/dashboard.php" class="sidebar-nav-link $dashboardClass">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                    </svg>
                    Member Dashboard
                </a>
                <a href="/maq/pages/profile.php" class="sidebar-nav-link $profileClass">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                    Membership Info
                </a>
HTML;
    }

    if ($isAdmin) {
        echo <<<HTML
                <div class="mt-8 pt-6 border-t border-pink-200">
                    <h4 class="text-sm font-semibold text-pink-800 mb-4 uppercase tracking-wider">Gym Manager Panel</h4>
                    <a href="/maq/pages/admin/users.php" class="sidebar-nav-link">Member Directory</a>
                    <a href="/maq/pages/admin/audit-logs.php" class="sidebar-nav-link">📋 Gym Access & Activity Logs</a>
                </div>
HTML;
    }

    echo '</nav></div></aside>';
}

function renderMainContentStart(): void {
    echo '<main class="flex-1 lg:ml-0 p-8 lg:p-12">';
}

function renderMainContentEnd(): void {
    echo '</main>';
}

function renderLayoutEnd(): void {
    echo <<<HTML
    </div></div>
    <div id="logout-confirm-modal" style="position:fixed; inset:0; background:rgba(0,0,0,.45); display:none; align-items:center; justify-content:center; padding:1rem; z-index:9999;">
      <div style="width:100%; max-width:440px; background:#fff; border:1px solid rgb(var(--pink-200)); border-radius:16px; padding:1.2rem; box-shadow:0 30px 60px rgba(0,0,0,.2);">
        <h3 style="margin:0 0 .5rem 0; color:rgb(var(--pink-900));">Confirm Clock-out</h3>
        <p style="margin:0; color:rgb(var(--pink-800));">Are you sure you want to clock out?</p>
        <div style="display:flex; gap:.6rem; justify-content:flex-end; margin-top:1rem;">
          <button type="button" id="logout-cancel-btn" class="btn btn-secondary">Cancel</button>
          <button type="button" id="logout-confirm-btn" class="btn btn-primary">Clock-out</button>
        </div>
      </div>
    </div>
    <div id="toast-container"></div>
    <script src="/maq/assets/js/main.js"></script>
    <script>
      (function () {
        const modal = document.getElementById('logout-confirm-modal');
        const cancelBtn = document.getElementById('logout-cancel-btn');
        const confirmBtn = document.getElementById('logout-confirm-btn');
        if (!modal || !cancelBtn || !confirmBtn) return;

        let logoutHref = '/maq/logout.php';
        const openModal = (href) => {
          logoutHref = href || '/maq/logout.php';
          modal.style.display = 'flex';
        };
        const closeModal = () => {
          modal.style.display = 'none';
        };

        document.querySelectorAll('a[href="/maq/logout.php"], a[data-logout-trigger="1"]').forEach((link) => {
          link.addEventListener('click', (e) => {
            e.preventDefault();
            openModal(link.getAttribute('href'));
          });
        });

        cancelBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
          if (e.target === modal) closeModal();
        });
        confirmBtn.addEventListener('click', () => {
          window.location.href = logoutHref;
        });
      })();
    </script>
</body>
</html>
HTML;
}

function renderFooter(): void {
    renderLayoutEnd();
}
?>