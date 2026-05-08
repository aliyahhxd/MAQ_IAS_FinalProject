<?php
// ============================================================
// pages/admin/users.php — Gym Manager: Member Directory
// ============================================================
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/audit.php';
require_once __DIR__ . '/../../includes/encryption.php';
require_once __DIR__ . '/../../includes/layout.php';

Auth::requireRole('admin');
$user = Auth::currentUser();
$db   = getDB();

// Handle toggle active/inactive via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user_id'])) {
    $tid = (int)$_POST['toggle_user_id'];
    $stmtCurr = $db->prepare("SELECT is_active, email FROM users WHERE id = ?");
    $stmtCurr->bind_param('i', $tid);
    $stmtCurr->execute();
    $curr = $stmtCurr->get_result()->fetch_assoc();
    $stmtCurr->close();

    if ($curr) {
        $newState = $curr['is_active'] ? 0 : 1;
        $stmtToggle = $db->prepare("UPDATE users SET is_active = ? WHERE id = ? AND role_id != 1");
        $stmtToggle->bind_param('ii', $newState, $tid);
        $stmtToggle->execute();
        $stmtToggle->close();

        $action = $newState ? 'enabled' : 'disabled';
        AuditLog::write('PROFILE_UPDATE', 'SUCCESS',
            "Admin {$action} user: {$curr['email']}",
            $user['id'], $user['email']);
    }
    header('Location: /maq/pages/admin/users.php?msg=updated');
    exit;
}

// Fetch all users with role
$search = Crypto::sanitize($_GET['q'] ?? '');
$sql = "SELECT u.*, r.name AS role_name, r.label AS role_label
        FROM users u
        JOIN roles r ON u.role_id = r.id";

if ($search) {
    $sql .= " WHERE u.full_name LIKE ? OR u.email LIKE ?";
}
$sql .= " ORDER BY u.created_at DESC";

$stmtUsers = $db->prepare($sql);
if ($search) {
    $like = '%' . $search . '%';
    $stmtUsers->bind_param('ss', $like, $like);
}
$stmtUsers->execute();
$users = $stmtUsers->get_result()->fetch_all(MYSQLI_ASSOC);
$stmtUsers->close();

renderHead('Member Directory');
?>
<?php
renderNavbar($user);
renderMainLayoutStart();
renderMainContentStart();
?>
<style>
  .users-wrap { max-width: 1320px; margin: 0 auto; }
  .admin-sticky-head {
    position: sticky;
    top: 88px;
    z-index: 30;
    background: linear-gradient(180deg, rgb(var(--pink-100)) 0%, rgba(253,242,250,.95) 70%, rgba(253,242,250,0) 100%);
    padding-bottom: .85rem;
    margin-bottom: .7rem;
  }
  .admin-head { display:flex; justify-content:space-between; align-items:center; gap:1rem; margin-bottom:.35rem; }
  .users-head { display:flex; justify-content:space-between; align-items:end; gap:1rem; margin-bottom:1rem; }
  .users-sub { color: rgb(var(--pink-800)); opacity:.9; }
  .panel { background:#fff; border:1px solid rgb(var(--pink-200)); border-radius:14px; box-shadow:var(--shadow); }
  .panel-pad { padding:1rem; }
  .search-form { display:flex; gap:.6rem; flex-wrap:wrap; align-items:center; }
  .search-input { min-width:260px; flex:1; }
  .users-table-wrap { overflow-x:auto; }
  .users-table { width:100%; border-collapse:collapse; }
  .users-table th, .users-table td { padding:.8rem .9rem; border-bottom:1px solid rgb(var(--pink-100)); text-align:left; }
  .users-table th { font-size:.74rem; text-transform:uppercase; letter-spacing:.05em; color:rgb(var(--pink-800)); }
  .users-table td { color:rgb(var(--pink-900)); font-size:.9rem; }
  .row-user { display:flex; align-items:center; gap:.55rem; }
  .avatar-mini { width:30px; height:30px; border-radius:50%; display:grid; place-items:center; color:#fff; font-size:.78rem; font-weight:700; background:linear-gradient(135deg, rgb(var(--pink-500)), rgb(var(--pink-600))); }
  .pill { padding:.2rem .55rem; border-radius:999px; font-size:.68rem; font-weight:700; text-transform:uppercase; }
  .pill-admin { background:#ede9fe; color:#5b21b6; }
  .pill-user { background:#dcfce7; color:#166534; }
  .pill-active { background:#dcfce7; color:#166534; }
  .pill-inactive { background:#fee2e2; color:#991b1b; }
  .btn-mini { padding:.35rem .6rem; font-size:.74rem; border-radius:8px; border:1px solid; background:#fff; cursor:pointer; }
  .btn-disable { color:#b91c1c; border-color:#fecaca; background:#fef2f2; }
  .btn-enable { color:#166534; border-color:#bbf7d0; background:#f0fdf4; }
</style>

<div class="users-wrap">
  <?php
    $isManageUsers = (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'users.php')
      || (strpos($_SERVER['REQUEST_URI'] ?? '', '/maq/pages/admin/users.php') !== false);
  ?>
  <?php if (!$isManageUsers): ?>
    <header class="admin-sticky-head">
      <div class="admin-head">
        <div>
          <h1 style="margin:0;">Gym Manager Dashboard</h1>
          <p class="users-sub">Member directory and account controls</p>
        </div>
        <div class="flex gap-3">
          <a href="/maq/pages/admin/dashboard.php" class="btn btn-secondary">Dashboard</a>
          <a href="/maq/pages/admin/audit-logs.php" class="btn btn-primary">📋 Gym Access & Activity Logs</a>
        </div>
      </div>
    </header>
  <?php endif; ?>

  <div class="users-head">
    <div>
      <h1 style="margin:0;">Member Directory</h1>
      <p class="users-sub"><?= count($users) ?> registered member account(s)</p>
    </div>
    <div>
      <div class="flex gap-3" style="justify-content:flex-end;">
        <a href="/maq/pages/admin/dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
        <a href="/maq/pages/admin/audit-logs.php" class="btn btn-primary">📋 Gym Access & Activity Logs</a>
      </div>
    </div>
  </div>

  <?php if (isset($_GET['msg'])): ?>
  <div class="panel panel-pad" style="border-color:#bbf7d0; background:#f0fdf4; margin-bottom:1rem; color:#166534;">
    Member account status updated.
  </div>
  <?php endif; ?>

  <div class="panel panel-pad" style="margin-bottom:1rem;">
    <form method="GET" class="search-form">
      <input type="text" name="q" class="form-control search-input" placeholder="Search member by name or email..." value="<?= htmlspecialchars($search) ?>">
      <button type="submit" class="btn btn-primary">Search</button>
      <?php if ($search): ?><a href="/maq/pages/admin/users.php" class="btn btn-secondary">Clear</a><?php endif; ?>
    </form>
  </div>

  <div class="panel">
    <div class="users-table-wrap">
      <table class="users-table">
        <thead>
          <tr>
            <th>#</th><th>Member</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $i => $u):
            $init = strtoupper(substr($u['full_name'], 0, 1));
            $isMe = ($u['id'] == $user['id']);
          ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td>
              <div class="row-user">
                <div class="avatar-mini"><?= $init ?></div>
                <strong><?= htmlspecialchars($u['full_name']) ?></strong>
                <?php if ($isMe): ?><span class="pill pill-user">You</span><?php endif; ?>
              </div>
            </td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><span class="pill <?= $u['role_name'] === 'admin' ? 'pill-admin' : 'pill-user' ?>"><?= htmlspecialchars($u['role_label']) ?></span></td>
            <td><span class="pill <?= $u['is_active'] ? 'pill-active' : 'pill-inactive' ?>"><?= $u['is_active'] ? 'Active' : 'Inactive' ?></span></td>
            <td><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
            <td style="text-align:right;">
              <?php if (!$isMe && $u['role_name'] !== 'admin'): ?>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="toggle_user_id" value="<?= $u['id'] ?>">
                <button type="submit" class="btn-mini <?= $u['is_active'] ? 'btn-disable' : 'btn-enable' ?>" onclick="return confirm('<?= $u['is_active'] ? 'Disable' : 'Enable' ?> this user?')">
                  <?= $u['is_active'] ? 'Disable' : 'Enable' ?>
                </button>
              </form>
              <?php else: ?>—<?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($users)): ?>
          <tr><td colspan="7" style="text-align:center; padding:1.5rem;">No members found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
renderMainContentEnd();
renderLayoutEnd();
?>
