<?php
// ============================================================
// pages/403.php — Unauthorized Access Error Page
// ============================================================
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';

// Log unauthorized access attempt
$userId = $_SESSION['user_id'] ?? null;
$userEmail = $_SESSION['user_email'] ?? 'Unknown';

AuditLog::write(
    'UNAUTHORIZED_ACCESS',
    'WARNING',
    'Attempted unauthorized page access: ' . htmlspecialchars($_SERVER['REQUEST_URI'] ?? ''),
    $userId,
    $userEmail
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Access Denied | MAQ Gym</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='15' fill='%23db8dca'/><text x='50' y='65' font-size='55' font-weight='800' fill='white' font-family='Inter,sans-serif' text-anchor='middle' letter-spacing='-2'>M</text><text x='75' y='75' font-size='35' font-weight='800' fill='white' font-family='Inter,sans-serif' text-anchor='middle'>Q</text></svg>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --pink-50: 255, 248, 253;
            --pink-100: 253, 242, 250;
            --pink-200: 250, 232, 245;
            --pink-300: 245, 217, 239;
            --pink-400: 236, 186, 228;
            --pink-500: 219, 141, 202;
            --pink-600: 192, 115, 175;
            --pink-700: 158, 87, 141;
            --pink-800: 132, 68, 120;
            --pink-900: 111, 54, 100;
            --white: 255, 255, 255;
            --radius: 20px;
            --shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.1);
        }

        body {
            font-family: 'Inter', -apple-system, sans-serif;
            background: linear-gradient(135deg, rgb(var(--pink-50)) 0%, rgb(var(--pink-100)) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            color: rgb(var(--pink-900));
        }

        .error-container {
            text-align: center;
            background: rgb(var(--white));
            border-radius: var(--radius);
            padding: 3rem 2rem;
            box-shadow: var(--shadow);
            border: 1px solid rgb(var(--pink-200));
            max-width: 600px;
            width: 100%;
        }

        .error-code {
            font-size: 5rem;
            font-weight: 800;
            color: rgb(var(--pink-500));
            margin-bottom: 1rem;
            letter-spacing: -0.025em;
        }

        .error-title {
            font-size: 2rem;
            font-weight: 700;
            color: rgb(var(--pink-700));
            margin-bottom: 0.5rem;
        }

        .error-message {
            font-size: 1.1rem;
            color: rgb(var(--pink-700));
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .button-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 0.875rem 1.75rem;
            border: 2px solid rgb(var(--pink-500));
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            font-family: inherit;
            font-size: 1rem;
            display: inline-block;
            cursor: pointer;
        }

        .btn-primary {
            background: rgb(var(--pink-500));
            color: white;
        }

        .btn-primary:hover {
            background: rgb(var(--pink-600));
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgb(var(--pink-500) / 0.4);
        }

        .btn-secondary {
            background: transparent;
            color: rgb(var(--pink-700));
        }

        .btn-secondary:hover {
            background: rgb(var(--pink-50));
        }

        @media (max-width: 768px) {
            .error-container {
                padding: 2rem 1.5rem;
            }

            .error-code {
                font-size: 3.5rem;
            }

            .error-title {
                font-size: 1.5rem;
            }

            .error-message {
                font-size: 1rem;
            }

            .btn {
                padding: 0.75rem 1.5rem;
                font-size: 0.95rem;
            }
        }

        @media (max-width: 480px) {
            .error-container {
                padding: 1.5rem 1rem;
            }

            .error-code {
                font-size: 2.5rem;
                margin-bottom: 0.75rem;
            }

            .error-title {
                font-size: 1.25rem;
            }

            .button-group {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-code">403</div>
        <h1 class="error-title">Access Denied</h1>
        <p class="error-message">Access Denied: Trainer or Manager credentials required.</p>
        
        <div class="button-group">
            <a href="dashboard.php" class="btn btn-primary">🏠 Back to Dashboard</a>
            <a href="../logout.php" class="btn btn-secondary">🚪 Member Clock-out</a>
        </div>
    </div>
</body>
</html>

