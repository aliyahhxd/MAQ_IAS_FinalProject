<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/layout.php';

Auth::requireRole('admin');
$user = Auth::currentUser();
$db = getDB();

// Stats
$totalUsers = $db->query("SELECT COUNT(*) as c FROM users WHERE role_id = 2")->fetch_assoc()['c'];
$totalAdmins = $db->query("SELECT COUNT(*) as c FROM users WHERE role_id = 1")->fetch_assoc()['c'];
$totalLogins = $db->query("SELECT COUNT(*) as c FROM audit_logs WHERE action = 'LOGIN_SUCCESS'")->fetch_assoc()['c'];
$failedLogins = $db->query("SELECT COUNT(*) as c FROM audit_logs WHERE action = 'LOGIN_FAILED'")->fetch_assoc()['c'];
$totalLogs = $db->query("SELECT COUNT(*) as c FROM audit_logs")->fetch_assoc()['c'];
$newUsersToday = $db->query("SELECT COUNT(*) as c FROM users WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['c'];

// Recent logs
$recentLogs = $db->query("SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);

// Recent users
$recentUsers = $db->query("SELECT u.id, u.full_name, u.email, u.is_active, u.created_at, r.name as role_name 
                          FROM users u JOIN roles r ON u.role_id = r.id 
                          ORDER BY u.created_at DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);

renderHead('Gym Manager Dashboard');
renderNavbar($user);
renderMainLayoutStart();
renderMainContentStart();
?>

<style>
  .admin-page-shell { min-height: calc(100vh - 140px); display: flex; align-items: center; justify-content: center; width: 100%; }
  .admin-wrap { width: 100%; max-width: 1320px; margin: 0 auto; }
  .admin-header { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1.25rem; }
  .admin-subtitle { color: rgb(var(--pink-800)); opacity: .9; }
  .metrics-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 1rem;
    margin-bottom: 1.25rem;
  }
  .metric-card {
    background: #fff;
    border: 1px solid rgb(var(--pink-200));
    border-radius: 14px;
    box-shadow: var(--shadow);
    padding: 1rem;
    min-height: 120px;
    display: flex;
    flex-direction: column;
    justify-content: center;
  }
  .metric-label {
    font-size: .72rem;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: rgb(var(--pink-700));
    margin-bottom: .35rem;
    font-weight: 700;
  }
  .metric-value { font-size: 1.55rem; font-weight: 800; color: rgb(var(--pink-900)); }
  .content-grid {
    display: grid;
    grid-template-columns: minmax(0, 2fr) minmax(320px, 1fr);
    gap: 1rem;
  }
  .panel {
    background: #fff;
    border: 1px solid rgb(var(--pink-200));
    border-radius: 14px;
    box-shadow: var(--shadow);
    overflow: hidden;
  }
  .panel-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 1.25rem;
    border-bottom: 1px solid rgb(var(--pink-200));
  }
  .panel-link { color: rgb(var(--pink-700)); font-size: .85rem; font-weight: 700; text-decoration: none; }
  .activity-table-wrap { overflow-x: auto; }
  .activity-table { width: 100%; border-collapse: collapse; }
  .activity-table th, .activity-table td { padding: .8rem 1rem; text-align: left; border-bottom: 1px solid rgb(var(--pink-100)); }
  .activity-table th { font-size: .74rem; text-transform: uppercase; letter-spacing: .05em; color: rgb(var(--pink-800)); }
  .activity-table td { color: rgb(var(--pink-900)); font-size: .9rem; }
  .td-muted { color: rgb(var(--pink-700)); opacity: .9; }
  .users-list { padding: .75rem 1rem 1rem; display: grid; gap: .6rem; }
  .user-row { display: flex; align-items: center; gap: .65rem; border: 1px solid rgb(var(--pink-200)); border-radius: 10px; padding: .55rem .65rem; }
  .avatar-mini { width: 34px; height: 34px; border-radius: 50%; display: grid; place-items: center; font-size: .82rem; font-weight: 700; color: #fff; background: linear-gradient(135deg, rgb(var(--pink-500)), rgb(var(--pink-600))); }
  .user-name { font-size: .88rem; color: rgb(var(--pink-900)); font-weight: 700; line-height: 1.2; }
  .user-email { font-size: .78rem; color: rgb(var(--pink-700)); line-height: 1.2; }
  .badge-pill { padding: .2rem .5rem; border-radius: 999px; font-size: .68rem; font-weight: 700; text-transform: uppercase; }
  .badge-ok { background: #dcfce7; color: #166534; }
  .badge-bad { background: #fee2e2; color: #991b1b; }
  @media (max-width: 1250px) { .metrics-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
  @media (max-width: 980px) { .content-grid { grid-template-columns: 1fr; } }
  @media (max-width: 740px) { .metrics-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 520px) { .metrics-grid { grid-template-columns: 1fr; } .admin-header { flex-direction: column; align-items: flex-start; } }
</style>

<div class="admin-page-shell">
<div class="admin-wrap">
  <div class="admin-header">
    <div>
      <h1 style="margin:0;">Gym Manager Dashboard</h1>
      <p class="admin-subtitle">Membership operations and gym activity overview</p>
    </div>
    <div class="flex gap-3">
      <a href="/maq/pages/admin/users.php" class="btn btn-secondary">Member Directory</a>
      <a href="/maq/pages/admin/audit-logs.php" class="btn btn-primary">📋 Gym Access & Activity Logs</a>
    </div>
  </div>

  <div class="metrics-grid">
    <div class="metric-card"><div class="metric-label">Total Members</div><div class="metric-value"><?= $totalUsers ?></div></div>
    <div class="metric-card"><div class="metric-label">Managers</div><div class="metric-value"><?= $totalAdmins ?></div></div>
    <div class="metric-card"><div class="metric-label">Member Check-ins</div><div class="metric-value"><?= $totalLogins ?></div></div>
    <div class="metric-card"><div class="metric-label">Failed Sign-ins</div><div class="metric-value"><?= $failedLogins ?></div></div>
    <div class="metric-card"><div class="metric-label">Security Logs</div><div class="metric-value"><?= $totalLogs ?></div></div>
    <div class="metric-card"><div class="metric-label">New Members Today</div><div class="metric-value"><?= $newUsersToday ?></div></div>
  </div>

  <div class="content-grid">
    <section class="panel">
      <div class="panel-head">
        <h3 style="margin:0;">Recent Security & Entry Activity</h3>
        <a href="/maq/pages/admin/audit-logs.php" class="panel-link">View All Logs</a>
      </div>
      <div class="activity-table-wrap">
        <table class="activity-table">
          <thead>
            <tr>
              <th>User</th>
              <th>Action</th>
              <th>Status</th>
              <th>IP Address</th>
              <th style="text-align:right;">Time</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (array_slice($recentLogs, 0, 8) as $log): ?>
            <tr>
              <td class="td-muted"><?= htmlspecialchars($log['user_email'] ?? 'Guest') ?></td>
              <td><?= htmlspecialchars(str_replace('_', ' ', $log['action'])) ?></td>
              <td>
                <span class="badge-pill <?= $log['status'] === 'SUCCESS' ? 'badge-ok' : 'badge-bad' ?>">
                  <?= htmlspecialchars($log['status']) ?>
                </span>
              </td>
              <td class="td-muted"><?= htmlspecialchars($log['ip_address'] ?? '—') ?></td>
              <td style="text-align:right;" class="td-muted"><?= date('M d H:i', strtotime($log['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <aside class="panel">
      <div class="panel-head">
        <h3 style="margin:0;">Recent Members</h3>
        <a href="/maq/pages/admin/users.php" class="panel-link">View Directory</a>
      </div>
      <div class="users-list">
        <?php foreach (array_slice($recentUsers, 0, 6) as $u):
          $init = strtoupper(substr($u['full_name'], 0, 1));
        ?>
        <div class="user-row">
          <div class="avatar-mini"><?= $init ?></div>
          <div style="min-width:0; flex:1;">
            <div class="user-name"><?= htmlspecialchars($u['full_name']) ?></div>
            <div class="user-email"><?= htmlspecialchars($u['email']) ?></div>
          </div>
          <span class="badge-pill <?= $u['role_name'] === 'admin' ? 'badge-bad' : 'badge-ok' ?>"><?= htmlspecialchars($u['role_name']) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </aside>
  </div>
</div>
</div>

<?php
renderMainContentEnd();
renderLayoutEnd();
?>