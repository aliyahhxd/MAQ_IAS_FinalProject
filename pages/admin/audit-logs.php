<?php
// ============================================================
// pages/admin/audit-logs.php — Gym Manager: Security & Entry Log Viewer
// ============================================================
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/audit.php';
require_once __DIR__ . '/../../includes/layout.php';

Auth::requireRole('admin');
$user = Auth::currentUser();

// Log this admin view
AuditLog::write('ADMIN_VIEW_LOGS', 'SUCCESS',
    'Gym manager viewed security and entry logs', $user['id'], $user['email']);

// Pagination
$perPage = 25;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

// Filters
$filters = [
    'action'    => $_GET['action']    ?? '',
    'status'    => $_GET['status']    ?? '',
    'email'     => $_GET['email']     ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to'   => $_GET['date_to']   ?? '',
];
$filters = array_filter($filters); // remove empties

$logs  = AuditLog::getLogs($filters, $perPage, $offset);
$total = AuditLog::countLogs($filters);
$pages = (int)ceil($total / $perPage);

$actions = [
    'REGISTER', 'LOGIN_SUCCESS', 'LOGIN_FAILED', 'LOGOUT',
    'PROFILE_UPDATE', 'PROFILE_DELETE', 'ADMIN_VIEW_LOGS', 'AUDIT_LOGS_CLEARED', 'UNAUTHORIZED_ACCESS',
];

renderHead('Gym Access & Activity Logs');
?>
<?php
renderNavbar($user);
renderMainLayoutStart();
renderMainContentStart();
?>
<style>
  .audit-wrap { max-width: 1320px; margin: 0 auto; }
  .audit-head { display:flex; justify-content:space-between; align-items:end; gap:1rem; margin-bottom:1rem; }
  .audit-sub { color: rgb(var(--pink-800)); opacity:.9; }
  .panel { background:#fff; border:1px solid rgb(var(--pink-200)); border-radius:14px; box-shadow:var(--shadow); }
  .panel-pad { padding:1rem; }
  .filters-grid { display:grid; grid-template-columns:repeat(6, minmax(0,1fr)); gap:.6rem; align-items:end; }
  .audit-table-wrap { overflow-x:auto; }
  .audit-table { width:100%; border-collapse:collapse; }
  .audit-table th, .audit-table td { padding:.8rem .9rem; border-bottom:1px solid rgb(var(--pink-100)); text-align:left; }
  .audit-table th { font-size:.74rem; text-transform:uppercase; letter-spacing:.05em; color:rgb(var(--pink-800)); }
  .audit-table td { color:rgb(var(--pink-900)); font-size:.88rem; }
  .pill { padding:.2rem .55rem; border-radius:999px; font-size:.68rem; font-weight:700; text-transform:uppercase; }
  .ok { background:#dcfce7; color:#166534; } .bad { background:#fee2e2; color:#991b1b; } .warn { background:#ffedd5; color:#9a3412; }
  .btn-danger { background:#ef4444; color:#fff; border-color:#ef4444; }
  .btn-danger:hover { background:#dc2626; border-color:#dc2626; }
  .top-row { display:flex; justify-content:space-between; align-items:center; gap:1rem; margin-bottom:1rem; }
  .pagination { display:flex; gap:.4rem; flex-wrap:wrap; justify-content:center; margin-top:1rem; }
  .page { min-width:34px; height:34px; display:grid; place-items:center; border:1px solid rgb(var(--pink-200)); border-radius:8px; text-decoration:none; color:rgb(var(--pink-800)); font-size:.8rem; font-weight:700; background:#fff; }
  .page.active { background:rgb(var(--pink-500)); color:#fff; border-color:rgb(var(--pink-500)); }
  #clear-logs-modal { position: fixed; inset: 0; background: rgba(0,0,0,.45); display: none; align-items: center; justify-content: center; padding: 1rem; z-index: 9999; }
  .modal-card { width: 100%; max-width: 460px; background: #fff; border: 1px solid rgb(var(--pink-200)); border-radius: 14px; padding: 1.1rem; box-shadow: 0 30px 60px rgba(0,0,0,.2); }
  @media (max-width:1200px) { .filters-grid { grid-template-columns:repeat(3, minmax(0,1fr)); } }
  @media (max-width:700px) { .filters-grid { grid-template-columns:1fr; } .top-row { flex-direction:column; align-items:flex-start; } }
</style>

<div class="audit-wrap">
  <div class="audit-head">
    <div>
      <h1 style="margin:0;">Gym Access & Activity Logs</h1>
      <p class="audit-sub"><?= number_format($total) ?> total entries (read-only for gym managers)</p>
    </div>
    <div class="flex gap-3">
      <a href="/maq/pages/admin/dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
      <a href="/maq/pages/admin/users.php" class="btn btn-secondary">Back to Member Directory</a>
      <span class="pill warn">Manager Only</span>
    </div>
  </div>

  <div class="panel panel-pad" style="margin-bottom:1rem;">
    <form method="GET" class="filters-grid">
      <div><label class="text-xs">Action</label><select name="action" class="form-control"><option value="">All</option><?php foreach ($actions as $a): ?><option value="<?= $a ?>" <?= (($_GET['action'] ?? '') === $a) ? 'selected' : '' ?>><?= str_replace('_', ' ', $a) ?></option><?php endforeach; ?></select></div>
      <div><label class="text-xs">Status</label><select name="status" class="form-control"><option value="">All</option><option value="SUCCESS" <?= (($_GET['status'] ?? '') === 'SUCCESS') ? 'selected' : '' ?>>SUCCESS</option><option value="FAILED" <?= (($_GET['status'] ?? '') === 'FAILED') ? 'selected' : '' ?>>FAILED</option><option value="WARNING" <?= (($_GET['status'] ?? '') === 'WARNING') ? 'selected' : '' ?>>WARNING</option></select></div>
      <div><label class="text-xs">Email</label><input type="text" name="email" class="form-control" value="<?= htmlspecialchars($_GET['email'] ?? '') ?>" placeholder="Filter by email"></div>
      <div><label class="text-xs">From</label><input type="date" name="date_from" class="form-control" value="<?= $_GET['date_from'] ?? '' ?>"></div>
      <div><label class="text-xs">To</label><input type="date" name="date_to" class="form-control" value="<?= $_GET['date_to'] ?? '' ?>"></div>
      <div style="display:flex; gap:.5rem;"><button type="submit" class="btn btn-primary">Filter</button><a href="/maq/pages/admin/audit-logs.php" class="btn btn-secondary">Clear</a></div>
    </form>
  </div>

  <div class="top-row">
    <div class="audit-sub">Showing <?= count($logs) ?> of <?= number_format($total) ?> (Page <?= $page ?> / <?= max(1, $pages) ?>)</div>
    <div class="flex gap-3">
      <a href="/maq/api/export-logs.php?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="btn btn-secondary">Export CSV</a>
      <button type="button" class="btn btn-danger" id="btn-open-clear-logs">Clear Gym Logs</button>
    </div>
  </div>

  <div class="panel">
    <div class="audit-table-wrap">
      <table class="audit-table">
        <thead><tr><th>#</th><th>Timestamp</th><th>User</th><th>Action</th><th>Status</th><th>Description</th><th style="text-align:right;">IP</th></tr></thead>
        <tbody>
        <?php if (empty($logs)): ?>
          <tr><td colspan="7" style="text-align:center; padding:1.5rem;">No logs found.</td></tr>
        <?php else: ?>
          <?php foreach ($logs as $i => $log):
            $rowOffset = ($page - 1) * $perPage;
            $badgeClass = $log['status'] === 'SUCCESS' ? 'ok' : ($log['status'] === 'FAILED' ? 'bad' : 'warn');
            $displayAction = str_replace('_', ' ', $log['action']);
            if ($log['action'] === 'LOGIN_SUCCESS') $displayAction = 'MEMBER CLOCK IN';
            if ($log['action'] === 'LOGIN_FAILED') $displayAction = 'FAILED CLOCK IN';
            if ($log['action'] === 'REGISTER') $displayAction = 'MEMBER REGISTERED';
          ?>
          <tr>
            <td><?= $rowOffset + $i + 1 ?></td>
            <td><?= date('M d, Y H:i:s', strtotime($log['created_at'])) ?></td>
            <td><?= htmlspecialchars($log['user_email'] ?: 'Guest') ?></td>
            <td><?= htmlspecialchars($displayAction) ?></td>
            <td><span class="pill <?= $badgeClass ?>"><?= htmlspecialchars($log['status']) ?></span></td>
            <td title="<?= htmlspecialchars($log['description'] ?? '') ?>"><?= htmlspecialchars($log['description'] ?: '—') ?></td>
            <td style="text-align:right; font-family:monospace;"><?= htmlspecialchars($log['ip_address'] ?? '—') ?></td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($pages > 1): ?>
  <div class="pagination">
    <?php $base = '/maq/pages/admin/audit-logs.php?'; $qp = $_GET; for ($p = 1; $p <= $pages; $p++): $qp['page'] = $p; ?>
      <a class="page <?= $p === $page ? 'active' : '' ?>" href="<?= $base . http_build_query($qp) ?>"><?= $p ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<div id="clear-logs-modal">
  <div class="modal-card">
    <h3 style="margin:0 0 .45rem 0; color:#b91c1c;">Clear Security & Entry Logs</h3>
    <p class="audit-sub">This will delete all current security log entries. Enter your gym manager password to continue.</p>
    <div style="margin-top:.75rem;">
      <label class="text-xs">Gym Manager Password</label>
      <input type="password" id="clear-logs-password" class="form-control" placeholder="Enter your password">
    </div>
    <div id="clear-logs-alert" style="margin-top:.7rem;"></div>
    <div class="flex gap-3" style="justify-content:flex-end; margin-top:1rem;">
      <button type="button" class="btn btn-secondary" id="btn-cancel-clear-logs">Cancel</button>
      <button type="button" class="btn btn-danger" id="btn-confirm-clear-logs">Verify & Clear</button>
    </div>
  </div>
</div>

<script>
  const clearModal = document.getElementById('clear-logs-modal');
  const openClearBtn = document.getElementById('btn-open-clear-logs');
  const cancelClearBtn = document.getElementById('btn-cancel-clear-logs');
  const confirmClearBtn = document.getElementById('btn-confirm-clear-logs');
  const clearPwdInput = document.getElementById('clear-logs-password');
  const clearAlert = document.getElementById('clear-logs-alert');

  openClearBtn.addEventListener('click', () => {
    clearModal.style.display = 'flex';
    clearAlert.innerHTML = '';
    clearPwdInput.value = '';
    clearPwdInput.focus();
  });
  cancelClearBtn.addEventListener('click', () => {
    clearModal.style.display = 'none';
  });
  clearModal.addEventListener('click', (e) => {
    if (e.target === clearModal) clearModal.style.display = 'none';
  });

  confirmClearBtn.addEventListener('click', async () => {
    const pwd = clearPwdInput.value.trim();
    if (!pwd) {
      clearAlert.innerHTML = '<div class="alert alert-danger">Password is required.</div>';
      return;
    }
    confirmClearBtn.disabled = true;
    confirmClearBtn.textContent = 'Clearing...';
    clearAlert.innerHTML = '';
    try {
      const fd = new FormData();
      fd.append('password', pwd);
      const res = await fetch('/maq/api/clear-audit-logs.php', { method: 'POST', body: fd, credentials: 'same-origin' });
      const json = await res.json();
      if (res.ok && json.success) {
        clearAlert.innerHTML = '<div class="alert alert-success">Security logs cleared. Reloading...</div>';
        setTimeout(() => { window.location.href = '/maq/pages/admin/audit-logs.php'; }, 700);
      } else {
        clearAlert.innerHTML = `<div class="alert alert-danger">${json.message || 'Failed to clear logs.'}</div>`;
      }
    } catch {
      clearAlert.innerHTML = '<div class="alert alert-danger">Network error.</div>';
    }
    confirmClearBtn.disabled = false;
    confirmClearBtn.textContent = 'Verify & Clear';
  });
</script>

<?php
renderMainContentEnd();
renderLayoutEnd();
?>
