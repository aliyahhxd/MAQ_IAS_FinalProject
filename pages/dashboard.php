<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

Auth::requireRole('user');
$user = Auth::currentUser();
$db = getDB();

$totalUsers = (int)$db->query("SELECT COUNT(*) as c FROM users WHERE role_id = 2")->fetch_assoc()['c'];
$memberSince = !empty($user['created_at']) ? date('M d, Y', strtotime($user['created_at'])) : 'N/A';

renderHead('Member Dashboard');
renderNavbar($user);
renderMainLayoutStart();
renderMainContentStart();
?>

<style>
  .user-dashboard {
    width: 100%;
    max-width: 1100px;
    margin: 0 auto;
  }
  .user-page-shell {
    min-height: calc(100vh - 140px);
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
  }
  .dashboard-header {
    margin-bottom: 1.5rem;
  }
  .dashboard-subtitle {
    color: rgb(var(--pink-700));
    opacity: 0.85;
  }
  .stats-grid-clean {
    display: grid;
    grid-template-columns: repeat(4, minmax(180px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
    align-items: stretch;
  }
  .stat-card-clean {
    background: white;
    border: 1px solid rgb(var(--pink-200));
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 1.25rem;
    min-height: 160px;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: center;
  }
  .stat-label-clean {
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: rgb(var(--pink-600));
    font-weight: 700;
    margin-bottom: 0.5rem;
  }
  .stat-value-clean {
    font-size: 1.35rem;
    font-weight: 800;
    color: rgb(var(--pink-800));
    word-break: break-word;
  }
  .actions-card {
    background: white;
    border: 1px solid rgb(var(--pink-200));
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 1.5rem;
  }
  .actions-row {
    display: flex;
    gap: 0.75rem;
    flex-wrap: nowrap;
    margin-top: 1rem;
  }
  @media (max-width: 1200px) {
    .stats-grid-clean {
      grid-template-columns: repeat(2, minmax(180px, 1fr));
    }
    .actions-row {
      flex-wrap: wrap;
    }
  }
  @media (max-width: 640px) {
    .stats-grid-clean {
      grid-template-columns: 1fr;
    }
  }
</style>

<div class="user-page-shell">
<div class="user-dashboard">
  <div class="dashboard-header">
    <h1>Member Dashboard</h1>
    <p class="dashboard-subtitle">Welcome back, <?= htmlspecialchars($user['full_name']) ?>.</p>
  </div>

  <div class="stats-grid-clean">
    <div class="stat-card-clean">
      <div class="stat-label-clean">Full Name</div>
      <div class="stat-value-clean"><?= htmlspecialchars($user['full_name']) ?></div>
    </div>
    <div class="stat-card-clean">
      <div class="stat-label-clean">Member ID</div>
      <div class="stat-value-clean"><?= htmlspecialchars((string)$user['id']) ?></div>
    </div>
    <div class="stat-card-clean">
      <div class="stat-label-clean">Role</div>
      <div class="stat-value-clean">Gym Member</div>
    </div>
    <div class="stat-card-clean">
      <div class="stat-label-clean">Member Since</div>
      <div class="stat-value-clean"><?= htmlspecialchars($memberSince) ?></div>
    </div>
  </div>

  <div class="actions-card">
    <h3>Membership Actions</h3>
    <p class="dashboard-subtitle">Manage your membership info and account sessions.</p>
    <div class="actions-row">
      <a href="/maq/pages/profile.php" class="btn btn-primary">My Membership Info</a>
      <a href="/maq/logout.php" class="btn btn-secondary">Member Clock-out</a>
      <span class="btn btn-secondary" style="cursor:default;">Total Users: <?= $totalUsers ?></span>
    </div>
  </div>
</div>
</div>

<?php
renderMainContentEnd();
renderLayoutEnd();
?>